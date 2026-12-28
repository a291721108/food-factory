<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\{StockBatch,StockLog,MaterialInbound,ProductionBatch,Shipment,ShipmentItem,QualityInspection};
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
        if ($s->snapshot_version!==1 || $s->status!==1 || $s->quality_status!==1 ||
            $s->stocked_date>$date || StockMath::scaled((string)$s->remain_qty,true)<=0) return false;
        if (($s->produced_on&&$s->produced_on>$date)||($s->expires_on&&$s->expires_on<$date)) return false;
        if ($s->type===3) {
            return $s->source_type===2&&$s->base_unit==='pcs'&&$s->produced_on&&$s->expires_on&&
                StockMath::scaled($s->remain_qty)===$s->remain_piece_count*1000&&
                self::finishedQualityClear($s);
        }
        if ($s->source_type!==1) return false;
        if ($s->type===1) return $s->base_unit==='g'&&$s->produced_on&&$s->expires_on;
        return $s->type===4&&$s->base_unit==='pcs';
    }

    public static function finishedQualityClear(StockBatch $s): bool
    {
        return !QualityInspection::where('stock_id',$s->id)->where(fn($q)=>$q->whereNull('result')->orWhere('result','<>',1))->exists() && $s->production()->where('snapshot_version',1)->where('status',1)->where('product_id',$s->product_id)->where('packed_pieces',$s->in_piece_count)
            ->whereDoesntHave('inspections',fn($q)=>$q->where(fn($x)=>$x->whereNull('result')->orWhere('result','<>',1)))->exists();
    }

    public static function usableQuery($query,string $date)
    {
        return $query->where('snapshot_version',1)->where('status',1)->where('quality_status',1)
            ->where('remain_qty','>',0)->where('stocked_date','<=',$date)
            ->where(fn($q)=>$q->whereNull('produced_on')->orWhere('produced_on','<=',$date))
            ->where(fn($q)=>$q->whereNull('expires_on')->orWhere('expires_on','>=',$date))
            ->where(function($q) {
                $q->where(fn($x)=>$x->where('source_type',1)->where('type',1)->where('base_unit','g')->whereNotNull('produced_on')->whereNotNull('expires_on'))
                    ->orWhere(fn($x)=>$x->where('source_type',1)->where('type',4)->where('base_unit','pcs'))
                    ->orWhere(fn($x)=>$x->where('source_type',2)->where('type',3)->where('base_unit','pcs')->whereNotNull('produced_on')->whereNotNull('expires_on')
                        ->whereColumn('remain_qty','remain_piece_count')->whereNotExists(fn($i)=>$i->selectRaw('1')->from('quality_inspection')->whereColumn('quality_inspection.stock_id','stock_batch.id')->where(fn($j)=>$j->whereNull('result')->orWhere('result','<>',1)))->whereHas('production',fn($p)=>$p->where('production_batch.snapshot_version',1)->where('production_batch.status',1)->whereColumn('production_batch.product_id','stock_batch.product_id')->whereColumn('production_batch.packed_pieces','stock_batch.in_piece_count')
                            ->whereDoesntHave('inspections',fn($i)=>$i->where(fn($j)=>$j->whereNull('result')->orWhere('result','<>',1)))));
            });
    }

    public function recommendMaterial(int $materialId,string $date)
    {
        // No automatic reservation or FIFO deduction. Caller must verify actual selection and lock.
        return self::usableQuery(StockBatch::where('material_id',$materialId)->where('source_type',1)->whereIn('type',[1,4]),$date)
            ->orderByRaw('CASE WHEN expires_on IS NULL THEN 1 ELSE 0 END')->orderBy('expires_on')
            ->orderBy('stocked_date')->orderBy('id');
    }

    public static function state(StockBatch $s,string $today): string
    {
        if ($s->status===2) return '已冲销';
        if ($s->snapshot_version!==1||!(($s->source_type===1&&in_array($s->type,[1,4],true))||($s->source_type===2&&$s->type===3))) return '历史待核验';
        if (StockMath::scaled((string)$s->remain_qty,true)<=0) return '已用尽';
        if ($s->expires_on&&$s->expires_on<$today) return '已过期';
        if (self::usable($s,$today)) return '可用';
        if ($s->type===3&&!self::finishedQualityClear($s)) return '成品质检待核验/隔离';
        return $s->quality_status===2?'不可用':'待核验/隔离';
    }

    public static function canApprove(StockBatch $s,string $date): bool
    {
        if (in_array($s->type,[1,3],true) && (!$s->produced_on||!$s->expires_on)) return false;
        if ($s->type===3&&!self::finishedQualityClear($s)) return false;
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
     * Finished-product operations use applyFinishedLocked, never this material path.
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
        if (!in_array($biz,['INBOUND','INPUT','ADJUST','REVERSE','QUALITY','PROD_RESTORE'],true)||
            ($biz==='PROD_RESTORE'&&$delta<=0)||($biz==='INPUT'&&$delta>=0)||($biz==='INBOUND'&&$delta<=0)||($biz==='REVERSE'&&$delta>=0)||($biz==='QUALITY'&&$delta!==0)||($biz==='ADJUST'&&$delta===0)) self::reject('库存操作类型或数量方向不合法。');
        if ($date<$s->stocked_date || $date>now()->toDateString()) self::reject('业务日期不能早于入库日或晚于今天。');
        if ($biz==='PROD_RESTORE') {
            $original=StockLog::where('op_key','PROD:'.$bizId.':INPUT:'.$s->id)->first();
            if (!$original||$original->biz_type!=='INPUT'||(int)$original->stock_id!==(int)$s->id||
                (int)$original->biz_id!==(int)$bizId||StockMath::scaled($original->change_qty,true)!==-$delta||
                !ProductionBatch::whereKey($bizId)->where('snapshot_version',1)->where('status',1)->exists())
                self::reject('仅可按已确认的原生产领用流水恢复真实同源库存。');
        }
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

    /** A posted, physically packaged batch creates exactly one finished lot. */
    public function createForProduction(ProductionBatch $p,string $actor): StockBatch
    {
        if (DB::transactionLevel()<1) throw new \LogicException('Production stock requires a transaction.');
        if ($p->status!==1||$p->snapshot_version!==1||$p->packed_pieces<1||empty($p->expires_on)||!($p->process_data['released']??false)) self::reject('成品未完成放行或包装，不能入库。');
        $s=StockBatch::create([
            'lot_no'=>'FG-'.$p->batch_no,'type'=>3,'source_type'=>2,'source_id'=>$p->id,'product_id'=>$p->product_id,
            'produced_on'=>$p->produced_on,'expires_on'=>$p->expires_on,'base_unit'=>'pcs','in_qty'=>StockMath::format($p->packed_pieces*1000),'remain_qty'=>'0.000',
            'in_piece_count'=>$p->packed_pieces,'remain_piece_count'=>0,'packed_box_count'=>$p->loose_boxes,'packed_carton_count'=>$p->carton_count,
            'quality_status'=>1,'status'=>1,'stocked_date'=>$p->stocked_on,'item_code'=>$p->sku_code,'item_name'=>$p->product_name,
            'snapshot_version'=>1,'created_by'=>$actor,'updated_by'=>$actor,
        ]);
        $this->applyFinishedLocked($s,$p->packed_pieces,'PROD:'.$p->id.':OUTPUT','OUTPUT',$p->id,$p->stocked_on,$actor,'实际合格包装成品入库');
        return $s;
    }

    /** Finished-stock movements inside the same transaction with the lot locked. */
    public function applyFinishedLocked(StockBatch $s,int $pieces,string $key,string $biz,?int $bizId,string $date,string $actor,?string $remark=null,?array $metadata=null): StockLog
    {
        if (DB::transactionLevel()<1) throw new \LogicException('Finished stock requires a transaction and locked row.');
        if ($existing=StockLog::where('op_key',$key)->lockForUpdate()->first()) {
            if ((int)$existing->stock_id!==(int)$s->id||(int)$existing->change_piece_count!==$pieces||$existing->biz_type!==$biz||(string)$existing->biz_id!==(string)$bizId||$existing->business_date!==$date) self::reject('此操作标识已用于不同业务。');
            return $existing;
        }
        if ($s->snapshot_version!==1||$s->type!==3||$s->source_type!==2||$s->base_unit!=='pcs'||$s->status!==1) self::reject('不是可操作的本系统成品库存。');
        $shipMovement=in_array($biz,['SHIPMENT','SHIPMENT_RESTORE'],true);
        $pQuery=ProductionBatch::whereKey($s->source_id)->where('snapshot_version',1)->where('status',1);
        if($shipMovement) $pQuery->lockForUpdate(); // ShipmentService already holds production locks before lot locks.
        $p=$pQuery->first();
        if (!$p||(int)$p->product_id!==(int)$s->product_id||$p->packed_pieces!==$s->in_piece_count||StockMath::scaled($s->in_qty)!==$s->in_piece_count*1000) self::reject('成品生产来源或初始块数不一致。');
        if ($date<$s->stocked_date||$date>now()->toDateString()||!in_array($biz,['OUTPUT','PROD_VOID','QUALITY','SHIPMENT','SHIPMENT_RESTORE'],true)||
            ($biz==='OUTPUT'&&($pieces!==$p->packed_pieces||$bizId!==(int)$p->id))||($biz==='PROD_VOID'&&($pieces!==-$p->packed_pieces||$bizId!==(int)$p->id))||
            ($biz==='QUALITY'&&$pieces!==0)||($biz==='SHIPMENT'&&$pieces>=0)||($biz==='SHIPMENT_RESTORE'&&$pieces<=0)) self::reject('成品操作类型、日期或块数不合法。');
        if($shipMovement){
            $shipment=Shipment::whereKey($bizId)->lockForUpdate()->first();
            $lines=ShipmentItem::where('shipment_id',$bizId)->where('stock_id',$s->id)->lockForUpdate()->get();
            if(!$shipment||$shipment->snapshot_version!==1||$shipment->shipment_kind!==1||$shipment->status!==1||$lines->isEmpty()||
                $lines->contains(fn($l)=>(int)$l->production_id!==(int)$p->id||(int)$l->product_id!==(int)$p->product_id||$l->piece_count<1)||
                (int)$lines->sum('piece_count')!==abs($pieces)) self::reject('发货单或真实来源数量不一致。');
            if($biz==='SHIPMENT'){
                if($date!==$shipment->shipped_on||$s->quality_status!==1||!$s->produced_on||!$s->expires_on||$s->produced_on>$date||$s->expires_on<$date||
                    !($p->process_data['released']??false)||$s->produced_on!==$p->produced_on||$s->expires_on!==$p->expires_on)
                    self::reject('批次未放行、发货日期无效、过期或标签日期不一致。');
                // Current locked read: no stale snapshot if a quality inspection is edited concurrently.
                $inspections=QualityInspection::where(fn($q)=>$q->where('production_id',$p->id)->orWhere('stock_id',$s->id))->orderBy('id')->lockForUpdate()->get(['id','result']);
                if($inspections->contains(fn($i)=>(int)$i->result!==1)) self::reject('该成品存在未判定或不合格质检，不能发货。');
                if($key!=='SHIP:'.$shipment->id.':OUT:'.$s->id) self::reject('发货操作标识不合法。');
            }else{
                $original=StockLog::where('op_key','SHIP:'.$shipment->id.':OUT:'.$s->id)->lockForUpdate()->first();
                if($key!=='SHIP:'.$shipment->id.':RESTORE:'.$s->id||!$original||$original->biz_type!=='SHIPMENT'||(int)$original->biz_id!==(int)$shipment->id||
                    (int)$original->stock_id!==(int)$s->id||(int)$original->change_piece_count!==-$pieces||
                    StockMath::scaled($original->change_qty,true)!==-$pieces*1000||$original->business_date!==$shipment->shipped_on)
                    self::reject('原始出库流水不匹配，不能撤销。');
            }
        }
        $before=$s->remain_piece_count;
        if ($before<0||StockMath::scaled($s->remain_qty,true)!==$before*1000||$before+$pieces<0||$before+$pieces>ProductionMath::MAX_PIECES||$before+$pieces>$s->in_piece_count) self::reject('成品余额不一致、不足或超过初始入库量。');
        $last=$s->logs()->orderByDesc('id')->lockForUpdate()->first();
        if ($last&&((int)$last->after_piece_count!==$before||StockMath::scaled($last->after_qty,true)!==$before*1000)) self::reject('成品余额与最后流水不一致。');
        if (!$last&&($biz!=='OUTPUT'||$before!==0)) self::reject('缺少可信的成品初始流水。');
        if ($last&&$biz==='OUTPUT') self::reject('该成品批次已初始入库。');
        if ($biz==='PROD_VOID'&&($before!==$p->packed_pieces||$s->logs()->count()!==1)) self::reject('成品存在其他库存变更，禁止冲销。');
        $after=$before+$pieces;
        $s->fill(['remain_qty'=>StockMath::format($after*1000),'remain_piece_count'=>$after,'updated_by'=>$actor])->save();
        return StockLog::create([
            'stock_id'=>$s->id,'op_key'=>$key,'biz_type'=>$biz,'biz_id'=>$bizId,
            'change_qty'=>StockMath::format($pieces*1000),'before_qty'=>StockMath::format($before*1000),'after_qty'=>StockMath::format($after*1000),
            'change_piece_count'=>$pieces,'before_piece_count'=>$before,'after_piece_count'=>$after,'business_date'=>$date,
            'remark'=>$remark,'operator_id'=>ctype_digit($actor)?$actor:null,'actor_key'=>$actor,'metadata'=>$metadata,'created_at'=>now(),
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
            $method=$s->type===3?'applyFinishedLocked':'applyLocked';
            $this->$method($s,0,$key,'QUALITY',null,now()->toDateString(),$actor,$v['reason'],['from'=>$s->quality_status,'to'=>$status]);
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
            if ($s->type===3&&($before!==(int)$log->before_piece_count*1000||$change!==(int)$log->change_piece_count*1000||$after!==(int)$log->after_piece_count*1000)) return false;
            $balance=$after;
        }
        return $seen&&$balance===StockMath::scaled((string)$s->remain_qty,true)&&($s->type!==3||$balance===$s->remain_piece_count*1000);
    }
}
