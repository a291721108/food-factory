<?php
namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\{ProductionBatch,ProductionInput,MaterialInbound,ProductUnit,TraceEvent,ShipmentItem,StockBatch};
use App\Services\Biscuit\{TraceSources,TraceUnitService,StockMath};
use App\Support\Biscuit\TraceCode;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TraceController extends Controller
{
    public function __construct(private TraceSources $sources,private TraceUnitService $units){}
    private function token(): string {return strtoupper((string)Str::ulid());}
    private function actor(Request $r): string {return (string)$r->user('web')->getAuthIdentifier();}
    private function keyRule(): array {return ['required','string','regex:/^[0-9A-HJKMNP-TV-Z]{26}$/D'];}

    public function index(Request $r)
    {
        $v=$r->validate(['type'=>'nullable|in:production,raw,code','q'=>'nullable|string|max:300'],[],['q'=>'查询内容','type'=>'查询类型']);
        $type=$v['type']??'production';$q=trim($v['q']??'');$batches=null;$raw=null;$message=null;
        if($type==='code'){
            $code=TraceCode::normalize($q);
            $u=$code?ProductUnit::where('trace_code',$code)->first():null;
            if($u&&$u->production)return redirect()->route('biscuit.trace.detail',['id'=>$u->production_id,'unit'=>$u->id]);
            $message=$q?'未找到对应单品码，或其历史生产关系缺失。':'请输入单品码或完整扫码链接。';
        }elseif($type==='raw'){
            $query=MaterialInbound::query()->with('stocks');
            if($q!=='')$query->where(function($x)use($q){
                $term='%'.$q.'%';
                foreach(['material_name','material_code','receipt_no','inbound_no','supplier_batch_no','manufacturer_name','supplier_name'] as $c)$x->orWhere($c,'like',$term);
                if(preg_match('/^\d{4}-\d{2}-\d{2}$/D',$q))$x->orWhere('manufactured_on',$q);
                $x->orWhereHas('stocks',fn($s)=>$s->where('lot_no','like',$term));
            });
            $raw=$query->orderByDesc('inbound_date')->orderByDesc('id')->paginate(15)->withQueryString();
        }else{
            $query=ProductionBatch::with('stock')->withCount(['traceUnits as current_codes'=>fn($x)=>$x->whereNotNull('current_slot'),'traceUnits as active_codes'=>fn($x)=>$x->where('status',1)]);
            if($q!=='')$query->where(fn($x)=>$x->where('batch_no','like','%'.$q.'%')->orWhere('product_name','like','%'.$q.'%')->orWhere('sku_code','like','%'.$q.'%')->orWhere('recipe_code','like','%'.$q.'%'));
            $batches=$query->orderByDesc('id')->paginate(15)->withQueryString();
        }
        return view('biscuit.trace.index',compact('type','q','batches','raw','message'));
    }

    public function batch(Request $r,int $id)
    {
        $b=ProductionBatch::with('stock')->findOrFail($id);$stats=$this->units->stats($b);
        $ready=$this->sources->structural($b,$b->stock)&&$stats['valid'];
        $v=$r->validate(['status'=>'nullable|in:0,1,2','code'=>'nullable|string|max:300','size'=>'nullable|in:50,100,200']);
        $size=(int)($v['size']??100);
        $q=ProductUnit::where('production_id',$id);
        if(isset($v['status']))$q->where('status',$v['status']);
        if(!empty($v['code'])){
            $token=TraceCode::normalize($v['code']);
            if($token)$q->where('trace_code',$token);
            else $q->where('piece_no',ctype_digit($v['code'])&&strlen($v['code'])<=9?(int)$v['code']:0);
        }
        $items=$q->orderBy('piece_no')->orderByDesc('id')->paginate($size)->withQueryString();
        $events=TraceEvent::where('production_id',$id)->orderByDesc('id')->paginate(20,['*'],'events_page')->withQueryString();
        $entryKey=$this->token();$generateKey=$this->token();
        $base=(string)config('biscuit_trace.public_base_url');$urlError=null;
        try{TraceCode::url($base,str_repeat('a',32));}catch(\InvalidArgumentException $e){$urlError=$e->getMessage();}
        return view('biscuit.trace.batch',compact('b','stats','ready','items','events','entryKey','generateKey','base','urlError','v','size'));
    }
    public function generate(Request $r,int $id)
    {
        $v=$r->validate(['entry_key'=>$this->keyRule(),'confirmed'=>'required|in:1']);
        $e=$this->units->generate($id,$v['entry_key'],$this->actor($r));
        return redirect()->route('biscuit.trace.batch',$id)->with('success','本次生成记录已保存：'.($e->detail['count']??0).' 个，重复提交不会增加数量。');
    }
    public function action(Request $r,int $id)
    {
        $v=$r->validate(['entry_key'=>$this->keyRule(),'action'=>'required|in:print,activate,void,replace','unit_ids'=>'required|array|min:1|max:200',
            'unit_ids.*'=>'required|integer|min:1|distinct','reason'=>'nullable|string|max:500','confirmed'=>'required|in:1'],[],
            ['unit_ids'=>'所选单品','confirmed'=>'实际操作确认','reason'=>'原因']);
        $e=$this->units->perform($id,$v['entry_key'],$v['action'],$v['unit_ids'],$this->actor($r),$v['reason']??null,true);
        if($e->action==='print')return redirect()->route('biscuit.trace.print',['id'=>$id,'event'=>$e->id]);
        return redirect()->route('biscuit.trace.batch',$id)->with('success',(TraceEvent::ACTIONS[$e->action]??'操作').'已登记。单品记录及事件历史已保留。');
    }
    public function printPage(int $id,int $event)
    {
        $b=ProductionBatch::with('stock')->findOrFail($id);$e=TraceEvent::whereKey($event)->where('production_id',$id)->where('action','print')->firstOrFail();
        abort_unless($this->sources->structural($b,$b->stock),409);
        $items=ProductUnit::where('production_id',$id)->whereIn('id',$e->unit_ids??[])->orderBy('piece_no')->get();
        abort_unless($items->count()===count($e->unit_ids??[])&&$items->isNotEmpty()&&$items->count()<=TraceUnitService::SELECT_LIMIT,409);
        abort_if($items->contains(fn($u)=>$u->status===2||$u->current_slot!==$u->piece_no||(string)$u->stock_id!==(string)$b->stock->id),409,'这份打印页包含已作废或来源变化的单品，请重新选择可用码。');
        $labels=[];
        foreach($items as $u)$labels[]=['piece_no'=>$u->piece_no,'code'=>$u->trace_code,'url'=>TraceCode::url((string)($e->detail['print_base']??''),$u->trace_code)];
        return response()->view('biscuit.trace.print',compact('b','e','labels'))->header('Cache-Control','private, no-store');
    }
    public function detail(Request $r,int $id)
    {
        $b=ProductionBatch::with(['stock','inputs.stock','inputs.inbound','baking','energy','equipment'])->findOrFail($id);
        $inspections=$this->sources->inspections($b);$stats=$this->units->stats($b);
        $selected=$r->integer('unit')?ProductUnit::where('production_id',$id)->findOrFail($r->integer('unit')):null;
        $shipments=ShipmentItem::with('shipment')->where('production_id',$id)->orderByDesc('id')->get()->groupBy('shipment_id');
        $shipmentValidity=$shipments->map(fn($rows)=>$this->sources->validShipmentGroup($b,$rows))->all();
        $groups=$b->inputs->groupBy(fn($i)=>$i->stage.'|'.$i->material_id.'|'.$i->base_unit);
        $totals=$groups->map(function($items){
            try{$sum=0;foreach($items as $i)$sum+=StockMath::scaled($i->qty,true);return StockMath::format($sum);}
            catch(\Throwable $e){return null;}
        });
        $validity=$b->inputs->mapWithKeys(fn($i)=>[$i->id=>$this->sources->validInput($i)])->all();
        $assets=$this->sources->assets($b);
        $known=$this->sources->publicData($b);
        return view('biscuit.trace.detail',compact('b','selected','groups','totals','validity','assets','known','inspections','shipments','shipmentValidity','stats'));
    }
    public function raw(Request $r,int $id)
    {
        $raw=MaterialInbound::with('stocks')->findOrFail($id);
        $stockIds=$raw->stocks->pluck('id');
        $related=ProductionInput::where(fn($x)=>$x->where('inbound_id',$id)->orWhereIn('stock_id',$stockIds));
        $pids=(clone $related)->select('production_id')->distinct();
        $batches=ProductionBatch::whereIn('id',$pids)->with('stock')->orderByDesc('id')->paginate(15)->withQueryString();
        $rows=(clone $related)->whereIn('production_id',$batches->getCollection()->modelKeys())->with(['stock','inbound'])->get()->groupBy('production_id');
        $validity=$rows->flatten(1)->mapWithKeys(fn($i)=>[$i->id=>$this->sources->validInput($i)&&(string)$i->inbound_id===(string)$raw->id])->all();
        $shipments=ShipmentItem::with('shipment')->whereIn('production_id',$batches->getCollection()->modelKeys())->orderByDesc('id')->get()->groupBy('production_id');
        $shipmentValidity=[];foreach($batches as $batch)foreach($shipments->get($batch->id,collect())->groupBy('shipment_id') as $sid=>$items)$shipmentValidity[$batch->id][$sid]=$this->sources->validShipmentGroup($batch,$items);
        $orphans=(clone $related)->whereNotExists(fn($x)=>$x->selectRaw('1')->from('production_batch')->whereColumn('production_batch.id','production_input.production_id'))->count();
        return view('biscuit.trace.raw',compact('raw','batches','rows','validity','shipments','shipmentValidity','orphans'));
    }
    public function publication(int $id)
    {
        $b=ProductionBatch::with(['stock','inputs.inbound','inputs.stock'])->findOrFail($id);
        $pub=$b->trace_publication??[];$assets=$this->sources->assets($b);$inspections=$this->sources->inspections($b);
        $data=$this->sources->publicData($b,true,true);
        $reviewDataHash=TraceSources::fingerprint($data);
        $assetHashes=[];$qualityHashes=[];
        if(TraceSources::imageReady())foreach($assets as $key=>$asset)$assetHashes[$key]=TraceSources::assetHash($asset);
        foreach($inspections as $q)if($this->sources->qualityMatches($b,$q))$qualityHashes[$q->id]=TraceSources::fingerprint($this->sources->qualityData($q));
        $imageReady=TraceSources::imageReady();$entryKey=$this->token();$withdrawKey=$this->token();
        return view('biscuit.trace.publication',compact('b','pub','assets','inspections','data','imageReady','entryKey','withdrawKey','reviewDataHash','assetHashes','qualityHashes'));
    }
    public function publish(Request $r,int $id)
    {
        $v=$r->validate(['entry_key'=>$this->keyRule(),'action'=>'required|in:publish,unpublish','revision'=>'required|integer|min:0',
            'confirmed'=>'required|in:1','review_data_hash'=>['required_if:action,publish','nullable','regex:/^[a-f0-9]{64}$/D'],'recipe'=>'nullable|in:1','manufacturer'=>'nullable|in:1','photos'=>'nullable|array|max:120',
            'photos.*'=>['required','string','distinct','regex:/^[a-z0-9-]{1,80}:[a-f0-9]{64}$/D'],'quality'=>'nullable|array|max:100','quality.*'=>['required','string','distinct','regex:/^[1-9][0-9]{0,19}:[a-f0-9]{64}$/D']],[],
            ['confirmed'=>'公开内容人工核对','photos'=>'已审核照片','quality'=>'已审核质检摘要']);
        $key=$v['entry_key'];unset($v['entry_key']);
        $this->units->publish($id,$key,$this->actor($r),$v);
        return redirect()->route('biscuit.trace.publication',$id)->with('success',$v['action']==='publish'?'已更新消费者公开内容；单品码与库存均未改变。':'公开内容已撤回；单品及历史记录保留。');
    }
    private function publicHeaders($response)
    {
        return $response->header('Cache-Control','no-store, private')->header('X-Robots-Tag','noindex, nofollow, noarchive')
            ->header('Referrer-Policy','no-referrer')->header('X-Content-Type-Options','nosniff')
            ->header('Content-Security-Policy',"default-src 'none'; img-src 'self'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
    }
    public function scan(string $code)
    {
        $result=$this->sources->publicResult(strtolower($code));
        $status=match($result['state']){'missing'=>404,'void'=>410,default=>200};
        return $this->publicHeaders(response()->view('biscuit.trace.public',$result,$status));
    }
    public function publicPhoto(string $code,string $asset)
    {
        $code=strtolower($code);$result=$this->sources->publicResult($code);
        abort_unless($result['state']==='active'&&isset($result['photos'][$asset]),404);
        $u=ProductUnit::with('production')->where('trace_code',$code)->where('status',1)->firstOrFail();
        $b=$u->production;abort_unless($b&&($b->trace_publication['enabled']??false),404);
        $assets=$this->sources->assets($b);$hash=$b->trace_publication['photos'][$asset]??null;
        abort_unless(isset($assets[$asset])&&is_string($hash),404);
        $jpeg=TraceSources::jpeg($assets[$asset],$hash);abort_if($jpeg===null,404);
        return $this->publicHeaders(response($jpeg,200,['Content-Type'=>'image/jpeg','Content-Disposition'=>'inline; filename="trace-photo.jpg"']));
    }
}
