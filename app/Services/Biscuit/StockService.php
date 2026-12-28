<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\{StockBatch,StockLog,MaterialInbound};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class StockService
{
    public static function reject(string $message,string $field='stock'): never
    {
        throw ValidationException::withMessages([$field=>$message]);
    }

    public static function usable(StockBatch $s,string $date): bool
    {
        if ($s->snapshot_version!==1 || $s->source_type!==1 || $s->status!==1 || $s->quality_status!==1 ||
            $s->stocked_date>$date || StockMath::scaled((string)$s->remain_qty,true)<=0) return false;
        if ($s->type===1 && ($s->base_unit!=='g'||!$s->produced_on||!$s->expires_on)) return false;
        if ($s->type===4 && $s->base_unit!=='pcs') return false;
        if (!in_array($s->type,[1,4],true)) return false;
        if (($s->produced_on&&$s->produced_on>$date)||($s->expires_on&&$s->expires_on<$date)) return false;
        return true;
    }

    // Same predicate as usable(), for inventory summaries and FEFO choices.
    public static function usableQuery($query,string $date)
    {
        return $query->where('snapshot_version',1)->where('source_type',1)->where('status',1)->where('quality_status',1)
            ->where('remain_qty','>',0)->where('stocked_date','<=',$date)
            ->where(fn($q)=>$q->whereNull('produced_on')->orWhere('produced_on','<=',$date))
            ->where(fn($q)=>$q->whereNull('expires_on')->orWhere('expires_on','>=',$date))
            ->where(function($q) {
                $q->where(fn($x)=>$x->where('type',1)->where('base_unit','g')->whereNotNull('produced_on')->whereNotNull('expires_on'))
                    ->orWhere(fn($x)=>$x->where('type',4)->where('base_unit','pcs'));
            });
    }

    public function recommendMaterial(int $materialId,string $date)
    {
        // No automatic reservation or FIFO deduction. Caller must verify actual selection and lock.
        return self::usableQuery(StockBatch::where('material_id',$materialId),$date)
            ->orderByRaw('CASE WHEN expires_on IS NULL THEN 1 ELSE 0 END')->orderBy('expires_on')
            ->orderBy('stocked_date')->orderBy('id');
    }

    public static function state(StockBatch $s,string $today): string
    {
        if ($s->status===2) return '已冲销';
        if ($s->snapshot_version!==1||$s->source_type!==1||!in_array($s->type,[1,4],true)) return '历史待核验';
        if (StockMath::scaled((string)$s->remain_qty,true)<=0) return '已用尽';
        if ($s->expires_on&&$s->expires_on<$today) return '已过期';
        if (self::usable($s,$today)) return '可用';
        return $s->quality_status===2?'不可用':'待核验/隔离';
    }

    public static function canApprove(StockBatch $s,string $date): bool
    {
        if ($s->type===1 && (!$s->produced_on||!$s->expires_on)) return false;
        return $s->stocked_date<=$date && (!$s->produced_on||$s->produced_on<=$date) &&
            (!$s->expires_on||$s->expires_on>=$date) &&
            (!$s->produced_on||!$s->expires_on||$s->expires_on>=$s->produced_on);
    }

    public function createForInbound(MaterialInbound $line,string $actor): StockBatch
    {
        if (DB::transactionLevel()<1) throw new \LogicException('Inbound stock creation requires a transaction.');
        $s=StockBatch::create([
            'lot_no'=>'LOT-'.$line->inbound_no,'type'=>$line->material_type===1?1:4,'source_type'=>1,'source_id'=>$line->id,
            'material_id'=>$line->material_id,'produced_on'=>$line->manufactured_on,'expires_on'=>$line->expires_on,
            'base_unit'=>$line->base_unit,'in_qty'=>$line->actual_qty,'remain_qty'=>'0.000','in_piece_count'=>0,'remain_piece_count'=>0,
            'quality_status'=>$line->initial_quality_status,'status'=>1,'stocked_date'=>$line->inbound_date,
            'item_code'=>$line->material_code,'item_name'=>$line->material_name,'snapshot_version'=>1,'created_by'=>$actor,'updated_by'=>$actor,
        ]);
        // The new row is already exclusively held by the inserting transaction.
        $this->applyLocked($s,StockMath::scaled($line->actual_qty),'INBOUND:'.$line->id,'INBOUND',$line->id,$line->inbound_date,$actor,'实际到货/期初入库');
        return $s;
    }

    /**
     * Material stock primitive. Use only inside the same transaction after locking the batch row.
     * Phase 5 must group actual usage by stock batch and use INPUT with a stable operation key.
     * Finished-product operations are deliberately not implemented until phase 5.
     */
    public function applyLocked(StockBatch $s,int $delta,string $key,string $biz,?int $bizId,string $date,string $actor,?string $remark=null,?array $metadata=null): StockLog
    {
        if (DB::transactionLevel()<1) throw new \LogicException('Stock movement requires a transaction and locked row.');
        if ($existing=StockLog::where('op_key',$key)->first()) {
            if ((int)$existing->stock_id!==(int)$s->id || StockMath::scaled($existing->change_qty,true)!==$delta || $existing->biz_type!==$biz || (string)$existing->biz_id!==(string)$bizId || $existing->business_date!==$date)
                self::reject('此操作标识已用于其他库存业务，请刷新。');
            return $existing;
        }
        if ($s->snapshot_version!==1 || $s->status!==1 || $s->source_type!==1 || !in_array($s->type,[1,4],true) ||
            ($s->type===1&&$s->base_unit!=='g')||($s->type===4&&$s->base_unit!=='pcs')) self::reject('该批次未核验、已冲销或不是本阶段支持的原料/包材。');
        if (!in_array($biz,['INBOUND','INPUT','ADJUST','REVERSE','QUALITY'],true)||
            ($biz==='INPUT'&&$delta>=0)||($biz==='INBOUND'&&$delta<=0)||($biz==='REVERSE'&&$delta>=0)||($biz==='QUALITY'&&$delta!==0)||($biz==='ADJUST'&&$delta===0)) self::reject('库存操作类型或数量方向不合法。');
        if ($date<$s->stocked_date || $date>now()->toDateString()) self::reject('业务日期不能早于入库日或晚于今天。');
        if ($biz==='INPUT'&&!self::usable($s,$date)) self::reject('原料批次过期、隔离、未核验或无可用库存。');
        if ($s->base_unit==='pcs'&&$delta%1000!==0) self::reject('包材库存必须为整数个。');
        $before=StockMath::scaled((string)$s->remain_qty,true);
        $latest=$s->logs()->orderByDesc('id')->first();
        if ($latest && StockMath::scaled((string)$latest->after_qty,true)!==$before) self::reject('余额与最后流水不一致，请核验，禁止继续更改。');
        if (!$latest && ($biz!=='INBOUND'||$before!==0||$delta!==StockMath::scaled((string)$s->in_qty))) self::reject('缺少可信的入库流水。');
        if ($latest && $biz==='INBOUND') self::reject('该批次已入库，禁止重复增加初始库存。');
        if (!MaterialInbound::whereKey($s->source_id)->where('snapshot_version',1)->where('status',1)->where('material_id',$s->material_id)->where('base_unit',$s->base_unit)->where('material_type',$s->type===1?1:2)->exists()) self::reject('原始到货记录缺失、已冲销或物料/单位不一致。');
        if ($before<0 || $delta>StockMath::MAX_MILLI || $delta<-StockMath::MAX_MILLI || ($delta>0 && $before>StockMath::MAX_MILLI-$delta) || ($delta<0 && $before<-$delta)) self::reject('库存不足或数量超出允许范围。');
        $after=$before+$delta;
        $s->fill(['remain_qty'=>StockMath::format($after),'updated_by'=>$actor])->save();
        return StockLog::create([
            'stock_id'=>$s->id,'op_key'=>$key,'biz_type'=>$biz,'biz_id'=>$bizId,'change_qty'=>StockMath::format($delta),
            'before_qty'=>StockMath::format($before),'after_qty'=>StockMath::format($after),
            'change_piece_count'=>0,'before_piece_count'=>0,'after_piece_count'=>0,
            'business_date'=>$date,'remark'=>$remark,'operator_id'=>ctype_digit($actor)?$actor:null,
            'actor_key'=>$actor,'metadata'=>$metadata,'created_at'=>now(),
        ]);
    }

    public function adjust(int $id,array $v,string $actor): StockBatch
    {
        return DB::transaction(function()use($id,$v,$actor){
            $s=StockBatch::whereKey($id)->lockForUpdate()->firstOrFail();
            $delta=StockMath::scaled((string)$v['quantity']);
            if ($delta<=0) self::reject('调整数量必须大于0。','quantity');
            if ($v['direction']==='add' && empty($v['same_source'])) self::reject('增加库存必须确认是原批次同一真实来源；其他来源请新增到货。','same_source');
            if ($v['direction']==='subtract') $delta=-$delta;
            $this->applyLocked($s,$delta,'ADJ:'.$id.':'.$v['entry_key'],'ADJUST',null,$v['business_date'],$actor,$v['reason'],['confirmed_same_source'=>$v['direction']==='add']);
            return $s;
        },3);
    }

    public function quality(int $id,array $v,string $actor): StockBatch
    {
        return DB::transaction(function()use($id,$v,$actor){
            $s=StockBatch::whereKey($id)->lockForUpdate()->firstOrFail();
            $status=(int)$v['quality_status'];$key='QUAL:'.$id.':'.$v['entry_key'];
            if ($log=StockLog::where('op_key',$key)->first()) {
                if ($log->stock_id!=$id||($log->metadata['to']??null)!==$status) self::reject('质量操作标识已使用，请刷新。');
                return $s;
            }
            if ($status===1&&!self::canApprove($s,now()->toDateString())) self::reject('日期缺失或已过期，不能确认为可用。请核对标签；未使用的错误到货可冲销后重录。','quality_status');
            if ($s->quality_status===$status) self::reject('质量状态未改变。','quality_status');
            $this->applyLocked($s,0,$key,'QUALITY',null,now()->toDateString(),$actor,$v['reason'],['from'=>$s->quality_status,'to'=>$status]);
            $s->fill(['quality_status'=>$status,'updated_by'=>$actor])->save();
            return $s;
        },3);
    }

    public function reconcile(StockBatch $s): ?bool
    {
        if ($s->snapshot_version!==1) return null;
        $balance=0;$seen=false;
        foreach ($s->logs()->orderBy('id')->cursor() as $log) {
            $seen=true;
            $before=StockMath::scaled($log->before_qty,true);$change=StockMath::scaled($log->change_qty,true);$after=StockMath::scaled($log->after_qty,true);
            if ($balance!==$before||$before+$change!==$after||$after<0) return false;
            $balance=$after;
        }
        return $seen&&$balance===StockMath::scaled((string)$s->remain_qty,true);
    }
}
