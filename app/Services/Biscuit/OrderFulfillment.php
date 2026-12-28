<?php

namespace App\Services\Biscuit;

use App\Models\Biscuit\SalesOrder;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Validation\ValidationException;

/** Read actual effective shipment rows, never manufacture or mutate shipment data here. */
final class OrderFulfillment
{
    private function shipmentSchema(): string
    {
        $header=Schema::hasTable('shipment'); $line=Schema::hasTable('shipment_item');
        if (!$header && !$line) return 'absent';
        return $header && $line && Schema::hasColumns('shipment',['id','order_id','status','shipment_kind'])
            && Schema::hasColumns('shipment_item',['shipment_id','order_item_id','piece_count']) ? 'ready' : 'unknown';
    }

    public function inspect(SalesOrder $order,bool $current=false): array
    {
        $order->loadMissing('items');
        $lines=[]; $ordered=0; $shipped=0; $linked=false;
        // Never infer old quantities from the current product catalog.
        $known=$order->snapshot_version===1 && $order->items->isNotEmpty();
        foreach ($order->items as $item) {
            $count=$item->piece_count;
            if ($count===null || $count<1) $known=false;
            $lines[$item->id]=['ordered'=>$count,'shipped'=>0,'remaining'=>$count];
            $ordered+=(int)$count;
        }
        $mode=$this->shipmentSchema();
        if ($mode==='unknown') $known=false;
        if ($mode==='absent' && $order->status!==1 && $order->status!==4) $known=false;
        if ($mode==='ready') {
            $ids=$order->items->modelKeys();
            $versioned=Schema::hasColumns('shipment',['snapshot_version','total_pieces']);
            $headerQuery=DB::table('shipment')->where('order_id',$order->id);
            if($current) $headerQuery->lockForUpdate();
            $headers=$headerQuery->get($versioned?['id','order_id','status','shipment_kind','snapshot_version','total_pieces']:['id','order_id','status','shipment_kind']);
            $linked=$headers->isNotEmpty();
            $headerMap=$headers->keyBy('id');
            $rowQuery=DB::table('shipment_item')->where(function ($q) use ($headers,$ids) {
                $q->whereIn('shipment_id',$headers->pluck('id')->all())->orWhereIn('order_item_id',$ids);
            });
            if($current) $rowQuery->lockForUpdate();
            $rows=$rowQuery->get(['shipment_id','order_item_id','piece_count']);
            $linked=$linked || $rows->isNotEmpty();
            $seen=[];$headerTotals=[];
            foreach ($rows as $r) {
                $seen[$r->shipment_id]=true;
                $headerTotals[$r->shipment_id]=($headerTotals[$r->shipment_id]??0)+(int)$r->piece_count;
                $h=$headerMap->get($r->shipment_id);
                if (!$h || !isset($lines[$r->order_item_id]) || ($versioned&&(int)$h->snapshot_version!==1) || (int)$h->shipment_kind!==1 || !in_array((int)$h->status,[1,2],true) || $r->piece_count===null || (int)$r->piece_count<1) {
                    $known=false; continue;
                }
                if ((int)$h->status===2) continue;
                $lines[$r->order_item_id]['shipped']+=(int)$r->piece_count;
                $shipped+=(int)$r->piece_count;
            }
            foreach ($headers as $h) {
                if (($versioned&&((int)$h->snapshot_version!==1||(int)$h->total_pieces!==($headerTotals[$h->id]??0))) || !in_array((int)$h->status,[1,2],true) || (int)$h->shipment_kind!==1 || !isset($seen[$h->id])) $known=false;
            }
        }
        $over=false;
        foreach ($lines as &$line) {
            if ($line['ordered']!==null && $line['shipped']>$line['ordered']) $over=true;
            $line['remaining']=$known?max(0,$line['ordered']-$line['shipped']):null;
            if (!$known) $line['shipped']=null;
        }
        unset($line);
        $status=$known && $order->status!==4 ? ($shipped===0?1:($shipped===$ordered && !$over?3:2)) : $order->status;
        // A status inconsistent with actual effective quantities remains visible as a discrepancy and locks edits.
        $mismatch=$known && (($order->status!==4 && $status!==$order->status) || ($order->status===4 && $shipped>0));
        return ['known'=>$known,'lines'=>$lines,'ordered'=>$known?$ordered:null,'shipped'=>$known?$shipped:null,
            'remaining'=>$known?array_sum(array_column($lines,'remaining')):null,
            'linked'=>$linked,'over'=>$over,'mismatch'=>$mismatch,'status'=>$status,'source'=>$mode];
    }

    public function lockReason(SalesOrder $order, ?array $progress=null): ?string
    {
        if ($order->snapshot_version!==1 || !$order->revision) return '旧版订单缺少完整历史快照，保留为只读；需人工核验，不用当前商品档案补造。';
        if ($order->status!==1) return '订单已取消、发货或完成，不能直接修改或取消。';
        $progress=$progress??$this->inspect($order);
        if (!$progress['known'] || $progress['over'] || $progress['mismatch']) return '发货关联数据不完整或不一致，请先核验。';
        if ($progress['linked']) return '已有发货记录（含已冲销记录），不能直接修改或取消。';
        if (Schema::hasTable('production_batch')) {
            if (!Schema::hasColumn('production_batch','order_id')) return '已有生产表的关联结构未确认，请先核验。';
            if (DB::table('production_batch')->where('order_id',$order->id)->exists()) return '订单已关联生产记录，不能直接修改或取消。';
        }
        // Phase 4 may create material_inbound; do not silently rewrite its related order.
        foreach (['material_inbound','invoice_record'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table,'order_id') && DB::table($table)->where('order_id',$order->id)->exists()) return '订单已有到货或开票记录，需先核验后再更正。';
        }
        return null;
    }

    /**
     * F09 must invoke inside the SAME transaction after locking sales_order FOR UPDATE.
     * Caller must aggregate all proposed pieces per line and later write real shipment + stock rows.
     * This is a guard only; no inventory/shipments are written in phase 3.
     */
    public function assertAvailable(SalesOrder $lockedOrder,int $itemId,int $pieces): void
    {
        $p=$this->inspect($lockedOrder,true);
        $remaining=$p['lines'][$itemId]['remaining']??null;
        if ($lockedOrder->snapshot_version!==1 || !in_array($lockedOrder->status,[1,2],true) || !$p['known'] || $p['over'] || $p['mismatch'] || $remaining===null || $pieces<1 || $pieces>$remaining) {
            throw ValidationException::withMessages(['shipment'=>'订单明细不可发货，或数量超过待发货块数。请核对订单及有效发货明细。']);
        }
    }
}
