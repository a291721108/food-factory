<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\{ProductionBatch,ProductUnit,TraceEvent,StockBatch};
use App\Support\Biscuit\TraceCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TraceUnitService
{
    public const GENERATE_LIMIT=1000;
    public const SELECT_LIMIT=200;
    public function __construct(private TraceSources $sources){}
    private function fail(string $message,string $field='trace'): never {throw ValidationException::withMessages([$field=>$message]);}
    public function stats(ProductionBatch $b): array
    {
        $q=ProductUnit::where('production_id',$b->id);
        $counts=(clone $q)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n','status');
        $max=(int)(clone $q)->max('piece_no');
        $current=(int)(clone $q)->whereNotNull('current_slot')->count();
        $bad=(clone $q)->where(fn($x)=>$x->whereNotIn('status',[0,1,2])->orWhere('piece_no','<',1)->orWhere('piece_no','>',$b->packed_pieces)
            ->orWhere(fn($y)=>$y->whereIn('status',[0,1])->where(fn($z)=>$z->whereNull('current_slot')->orWhereColumn('current_slot','<>','piece_no')))
            ->orWhere(fn($y)=>$y->where('status',2)->whereNotNull('current_slot')))->exists();
        $pending=(int)($counts[0]??0);$active=(int)($counts[1]??0);$void=(int)($counts[2]??0);
        $distinct=(int)(clone $q)->distinct()->count('piece_no');
        return ['pending'=>$pending,'active'=>$active,'void'=>$void,'current'=>$current,'max'=>$max,'unissued'=>max(0,$b->packed_pieces-$max),
            'unfilled'=>max(0,$max-$current),'valid'=>!$bad&&$max<=$b->packed_pieces&&$distinct===$max&&$current===$active+$pending&&$current<=$max];
    }
    private function lockedBatch(int $id): array
    {
        $b=ProductionBatch::whereKey($id)->lockForUpdate()->firstOrFail();
        $lots=$b->stock()->lockForUpdate()->get();
        $s=$lots->first();
        if($lots->count()!==1||!$this->sources->structural($b,$s)||StockMath::scaled($s->in_qty)!==$b->packed_pieces*1000||
            !app(StockService::class)->reconcile($s)||
            $s->logs()->where('biz_type','OUTPUT')->where('biz_id',$b->id)->where('change_piece_count',$b->packed_pieces)->count()!==1)$this->fail('没有可核实的实际合格包装入库批次，禁止赋码或操作。');
        $b->setRelation('stock',$s);
        if(!$this->stats($b)['valid'])$this->fail('单品记录与包装数量不一致，停止操作并核验。');
        return [$b,$s];
    }
    private function event(int $id,string $key,string $action,array $payload,string $actor,callable $fn): TraceEvent
    {
        $hash=TraceSources::fingerprint(['action'=>$action,'payload'=>$payload]);
        return DB::transaction(function()use($id,$key,$action,$payload,$actor,$fn,$hash){
            $b=ProductionBatch::whereKey($id)->lockForUpdate()->firstOrFail();
            if($old=TraceEvent::where('entry_key',$key)->lockForUpdate()->first()){
                if((string)$old->production_id!==(string)$b->id||$old->action!==$action||!hash_equals($old->request_hash,$hash))$this->fail('提交标识已使用，请刷新后重试。');
                return $old;
            }
            [$ids,$detail]=$fn($b);
            return TraceEvent::create(['production_id'=>$b->id,'entry_key'=>$key,'request_hash'=>$hash,'action'=>$action,
                'unit_ids'=>$ids,'detail'=>$detail,'reason'=>$payload['reason']??null,'actor'=>$actor,'created_at'=>now()]);
        },3);
    }
    public function generate(int $id,string $key,string $actor): TraceEvent
    {
        return $this->event($id,$key,'generate',[],$actor,function($b)use($actor){
            [$b,$s]=$this->lockedBatch($b->id);$stats=$this->stats($b);
            $n=min(self::GENERATE_LIMIT,$stats['unissued']);
            if(!$n)$this->fail('本批初始单品已全部生成。作废缺码需对原码补发，不能重新生成整批。');
            $start=$stats['max']+1;$end=$start+$n-1;
            $rows=[];$at=now();
            for($i=$start;$i<=$end;$i++){
                $rows[]=['production_id'=>$b->id,'stock_id'=>$s->id,'product_id'=>$b->product_id,'piece_no'=>$i,
                    'current_slot'=>$i,'trace_code'=>TraceCode::create(),'status'=>0,'print_count'=>0,'created_by'=>$actor,'created_at'=>$at,'updated_at'=>$at];
                if(count($rows)===250){ProductUnit::insert($rows);$rows=[];}
            }
            if($rows)ProductUnit::insert($rows);
            $ids=ProductUnit::where('production_id',$b->id)->whereBetween('piece_no',[$start,$end])->orderBy('piece_no')->pluck('id')->all();
            return [$ids,['start'=>$start,'end'=>$end,'count'=>$n]];
        });
    }
    public function perform(int $id,string $key,string $action,array $ids,string $actor,?string $reason=null,bool $confirmed=false): TraceEvent
    {
        $ids=array_values(array_unique(array_map('intval',$ids)));sort($ids,SORT_NUMERIC);
        if(!$confirmed||!$ids||count($ids)>self::SELECT_LIMIT||!in_array($action,['print','activate','void','replace'],true))$this->fail('请选择有效单品，并确认实际操作。');
        $payload=['ids'=>$ids,'reason'=>$reason,'confirmed'=>$confirmed];
        return $this->event($id,$key,$action,$payload,$actor,function($b)use($ids,$action,$reason,$actor){
            [$b,$s]=$this->lockedBatch($b->id);
            $units=ProductUnit::where('production_id',$b->id)->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
            if($units->count()!==count($ids)||$units->contains(fn($u)=>(string)$u->stock_id!==(string)$s->id||(string)$u->product_id!==(string)$b->product_id))$this->fail('包含非本批次单品或来源不一致。');
            $at=now();$replacements=[];$printBase=null;
            if($action==='print'){
                $printBase=(string)config('biscuit_trace.public_base_url');
                try{TraceCode::url($printBase,str_repeat('a',32));}
                catch(\InvalidArgumentException $e){$this->fail($e->getMessage());}
                if($units->contains(fn($u)=>$u->status===2||$u->current_slot!==$u->piece_no))$this->fail('已作废码不能打印，需补发新码。');
                if($units->contains(fn($u)=>$u->print_count>0)&&!trim((string)$reason))$this->fail('重印必须填写原因，并确认只用于原实物且旧标签已妥善处理。','reason');
                foreach($units as $u){$u->print_count++;$u->last_printed_at=$at;$u->save();}
            }elseif($action==='activate'){
                if(!($b->trace_publication['enabled']??false))$this->fail('请先核对并发布本批公开溯源资料。');
                $pub=$b->trace_publication;$data=$this->sources->publicData($b,(bool)($pub['recipe']??false),(bool)($pub['manufacturer']??false));
                if(!hash_equals((string)($pub['data_hash']??''),TraceSources::fingerprint($data)))$this->fail('公开资料已变化，请重新审核发布。');
                if($units->contains(fn($u)=>$u->status!==0||$u->print_count<1||$u->current_slot!==$u->piece_no))$this->fail('只能确认已发出打印页且实际贴码的待贴码单品。');
                foreach($units as $u){$u->status=1;$u->activated_at=$at;$u->activated_by=$actor;$u->save();}
            }elseif($action==='void'){
                if(!trim((string)$reason))$this->fail('请填写作废原因。','reason');
                if($units->contains(fn($u)=>$u->status===2||$u->current_slot!==$u->piece_no))$this->fail('只能作废当前有效或待贴码记录。');
                foreach($units as $u){$u->status=2;$u->current_slot=null;$u->voided_at=$at;$u->voided_by=$actor;$u->void_reason=$reason;$u->save();}
            }else{
                if(!trim((string)$reason))$this->fail('请填写补码原因。','reason');
                if($units->contains(fn($u)=>$u->status!==2||$u->current_slot!==null))$this->fail('只有原码已作废且对应实物仍可核对时才能补码。');
                foreach($units as $u){
                    if(ProductUnit::where('replaces_id',$u->id)->exists()||ProductUnit::where('production_id',$b->id)->where('current_slot',$u->piece_no)->exists())
                        $this->fail('该原码已补码或该实物序号已有当前码。');
                    $new=ProductUnit::create(['production_id'=>$b->id,'stock_id'=>$s->id,'product_id'=>$b->product_id,'piece_no'=>$u->piece_no,
                        'current_slot'=>$u->piece_no,'trace_code'=>TraceCode::create(),'status'=>0,'print_count'=>0,'replaces_id'=>$u->id,'created_by'=>$actor]);
                    $replacements[]=$new->id;
                }
            }
            return [$ids,['count'=>count($ids),'replacement_ids'=>$replacements,'print_base'=>$printBase]];
        });
    }
    public function publish(int $id,string $key,string $actor,array $v): TraceEvent
    {
        $action=$v['action'];$payload=$v;
        return $this->event($id,$key,$action,$payload,$actor,function($b)use($v,$actor){
            $old=$b->trace_publication??[];
            if((int)($old['revision']??0)!==(int)$v['revision'])$this->fail('公开资料已被其他操作更新，请刷新。');
            if(empty($v['confirmed']))$this->fail('请确认实际公开范围。');
            if($v['action']==='unpublish'){
                $b->trace_publication=['enabled'=>false,'revision'=>(int)($old['revision']??0)+1,'actor'=>$actor,'at'=>now()->toDateTimeString()];
                $b->save();return [[],['previous'=>$old,'current'=>$b->trace_publication]];
            }
            [$b,$s]=$this->lockedBatch($b->id);$b->loadMissing(['inputs.inbound','inputs.stock']);
            $review=$this->sources->publicData($b,true,true);
            if(!hash_equals((string)($v['review_data_hash']??''),TraceSources::fingerprint($review)))$this->fail('来源资料已变化，请刷新并重新核对。');
            $data=$this->sources->publicData($b,!empty($v['recipe']),!empty($v['manufacturer']));
            $assets=$this->sources->assets($b);$photos=[];
            foreach($v['photos']??[] as $reviewed){
                [$key,$reviewHash]=explode(':',$reviewed,2);
                if(!isset($assets[$key])||!TraceSources::imageReady())$this->fail('照片来源不明确，或服务器未启用 PHP GD；不能发布照片。','photos');
                $hash=TraceSources::assetHash($assets[$key]);
                if(!$hash||!hash_equals($reviewHash,$hash)||TraceSources::jpeg($assets[$key],$hash)===null)$this->fail('所选照片缺失、过大或无法安全转换，请取消选择并核验。','photos');
                $photos[$key]=$hash;
            }
            $inspections=$this->sources->inspections($b)->keyBy('id');$quality=[];
            foreach($v['quality']??[] as $reviewed){
                [$qid,$reviewHash]=explode(':',$reviewed,2);
                if(!$inspections->has($qid)||!$this->sources->qualityMatches($b,$inspections->get($qid)))$this->fail('质检记录与批次实际关联不一致。','quality');
                $actual=TraceSources::fingerprint($this->sources->qualityData($inspections->get($qid)));
                if(!hash_equals($reviewHash,$actual))$this->fail('质检摘要已变化，请刷新核对。','quality');
                $quality[$qid]=$actual;
            }
            $b->trace_publication=['enabled'=>true,'revision'=>(int)($old['revision']??0)+1,'recipe'=>!empty($v['recipe']),
                'manufacturer'=>!empty($v['manufacturer']),'data_hash'=>TraceSources::fingerprint($data),'photos'=>$photos,'quality'=>$quality,'actor'=>$actor,'at'=>now()->toDateTimeString()];
            $b->save();return [[],['previous'=>$old,'current'=>$b->trace_publication]];
        });
    }
}
