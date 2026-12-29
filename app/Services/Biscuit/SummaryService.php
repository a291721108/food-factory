<?php
namespace App\Services\Biscuit;

use App\Models\Biscuit\StockBatch;
use Illuminate\Support\Facades\DB;

/** Read-only reporting. All dates and quantities come from the existing business records. */
final class SummaryService
{
    private function identity($query,array $filters,string $prefix='')
    {
        foreach (['sku'=>'sku_code','recipe'=>'recipe_code','batch'=>'batch_no'] as $key=>$column) {
            if (($filters[$key]??'')!=='') $query->where($prefix.$column,$filters[$key]);
        }
        return $query;
    }

    private function production(array $f)
    {
        return $this->identity(DB::table('production_batch as p')
            ->where('p.status',1)->where('p.snapshot_version',1),$f,'p.');
    }
    private function shipments(array $f)
    {
        // Use actual shipment detail identity; never assign a customer to an individual QR code.
        return $this->identity(DB::table('shipment_item as i')->join('shipment as h','h.id','=','i.shipment_id')
            ->join('production_batch as p','p.id','=','i.production_id')
            ->join('stock_batch as s','s.id','=','i.stock_id')
            ->join('sales_order_item as oi','oi.id','=','i.order_item_id')
            ->join('sales_order as o','o.id','=','h.order_id')
            ->where('o.snapshot_version',1)->whereIn('o.status',[1,2,3])
            ->whereColumn('oi.order_id','h.order_id')->whereColumn('oi.product_id','i.product_id')
            ->whereColumn('s.source_id','p.id')->where('s.source_type',2)->where('s.type',3)
            ->whereColumn('s.product_id','i.product_id')->whereColumn('p.product_id','i.product_id')
            ->whereColumn('p.batch_no','i.batch_no')->whereColumn('s.lot_no','i.lot_no')
            ->whereColumn('p.sku_code','i.sku_code')->whereColumn('p.recipe_code','i.recipe_code')
            ->where('p.snapshot_version',1)->where('p.status',1)
            ->where('h.shipment_kind',1)->where('h.status',1)->where('h.snapshot_version',1)
            ->where('i.piece_count','>',0),$f,'i.');
    }
    private function inputs(array $f)
    {
        return DB::table('production_input as i')->joinSub(
            $this->production($f)->select('p.id','p.sugar_material_id'),'p','p.id','=','i.production_id')
            ->where('i.qty','>',0)
            ->where(fn($q)=>$q->where(fn($x)=>$x->whereIn('i.stage',[1,2])->where('i.base_unit','g'))
                ->orWhere(fn($x)=>$x->where('i.stage',3)->where('i.base_unit','pcs')));
    }

    private function stock(string $today,array $filters=[],bool $available=false)
    {
        $query=StockBatch::query()->where('snapshot_version',1)->where('status',1)
            ->where('stocked_date','<=',$today)->where('remain_qty','>',0);
        if($available) $query=StockService::usableQuery($query,$today);
        return $query->where(function($q)use($filters){
            $q->where(fn($x)=>$x->where('source_type',1)
                ->where(fn($y)=>$y->where(fn($z)=>$z->where('type',1)->where('base_unit','g'))
                    ->orWhere(fn($z)=>$z->where('type',4)->where('base_unit','pcs')))
                ->whereHas('inbound',fn($i)=>$i->where('snapshot_version',1)->where('status',1)
                    ->whereColumn('material_inbound.material_id','stock_batch.material_id')))
                ->orWhere(fn($x)=>$x->where('source_type',2)->where('type',3)->where('base_unit','pcs')
                    ->whereHas('production',fn($p)=>$this->identity($p->where('snapshot_version',1)->where('status',1)
                        ->whereColumn('production_batch.product_id','stock_batch.product_id'),$filters)));
        });
    }

    private function balanceTotals(string $today,array $f=[],bool $available=false): object
    {
        return $this->stock($today,$f,$available)->toBase()->selectRaw(
            'COALESCE(SUM(CASE WHEN type = 1 THEN remain_qty ELSE 0 END),0) as raw_g,
             COALESCE(SUM(CASE WHEN type = 4 THEN remain_qty ELSE 0 END),0) as packaging,
             COALESCE(SUM(CASE WHEN type = 3 THEN remain_piece_count ELSE 0 END),0) as finished'
        )->first();
    }

    private function arrivals(string $from,string $to)
    {
        return DB::table('material_inbound')->where('snapshot_version',1)->where('status',1)
            ->whereBetween('inbound_date',[$from,$to])
            ->where(fn($q)=>$q->where(fn($x)=>$x->where('material_type',1)->where('base_unit','g'))
                ->orWhere(fn($x)=>$x->where('material_type',2)->where('base_unit','pcs')))
            ->where('actual_qty','>',0);
    }

    public function business(string $from,string $to): array
    {
        $order=DB::table('sales_order')->where('snapshot_version',1)->whereIn('status',[1,2,3])
            ->whereBetween('ordered_at',[$from.' 00:00:00',$to.' 23:59:59'])
            ->selectRaw('COUNT(*) as orders, COALESCE(SUM(total_amount),0) as order_amount')->first();
        // The receipt total is stored on exactly one detail. Group by receipt before counting/summing.
        $receipts=DB::table('material_inbound')->where('snapshot_version',1)->where('status',1)
            ->whereNotNull('receipt_no')->where('receipt_no','<>','')->whereBetween('inbound_date',[$from,$to])
            ->groupBy('receipt_no')->selectRaw('receipt_no, MAX(source_type) as source_type,
                COUNT(receipt_total_cost) as cost_count, MAX(receipt_total_cost) as receipt_cost');
        $inbound=DB::query()->fromSub($receipts,'r')->selectRaw(
            'COUNT(*) as receipts,
             COALESCE(SUM(CASE WHEN source_type = 1 THEN 1 ELSE 0 END),0) as purchase_receipts,
             COALESCE(SUM(CASE WHEN source_type = 1 AND cost_count = 1 THEN 1 ELSE 0 END),0) as priced_receipts,
             SUM(CASE WHEN source_type = 1 AND cost_count = 1 THEN receipt_cost ELSE NULL END) as purchase_amount'
        )->first();
        $packed=$this->production([])->whereBetween('p.stocked_on',[$from,$to])
            ->where('p.packed_pieces','>',0)->sum('p.packed_pieces');
        $out=$this->shipments([])->whereBetween('h.shipped_on',[$from,$to])
            ->selectRaw('COUNT(DISTINCT h.id) as shipments, COALESCE(SUM(i.piece_count),0) as shipped')->first();
        $incoming=$this->arrivals($from,$to)->selectRaw(
            'COALESCE(SUM(CASE WHEN material_type = 1 THEN actual_qty ELSE 0 END),0) as raw_g,
             COALESCE(SUM(CASE WHEN material_type = 2 THEN actual_qty ELSE 0 END),0) as packaging')->first();
        return ['order'=>$order,'inbound'=>$inbound,'packed'=>$packed,'out'=>$out,'incoming'=>$incoming];
    }

    public function dashboard(string $today): array
    {
        return [
            'business'=>$this->business($today,$today),
            'pending'=>DB::table('sales_order')->where('snapshot_version',1)->whereIn('status',[1,2])->count(),
            'available'=>$this->balanceTotals($today,[],true),
        ];
    }

    private function loss(array $filters,string $from,string $to): object
    {
        // Denominator is the SAME batch's actual external food allocations, not crushed intermediate
        // weight, packaging, theoretical recipe or the range's partial consumption.
        $food=$this->inputs($filters)->whereIn('i.stage',[1,2])
            ->groupBy('i.production_id')->selectRaw(
                'i.production_id, SUM(i.qty) as food_g,
                 SUM(CASE WHEN i.stage = 1 THEN 1 ELSE 0 END) as initial_rows,
                 SUM(CASE WHEN i.stage = 2 AND i.material_id = p.sugar_material_id THEN 1 ELSE 0 END) as added_sugar_rows');
        $valid=$this->production($filters)->whereBetween('p.produced_on',[$from,$to])
            ->joinSub($food,'f','f.production_id','=','p.id')
            ->whereNotNull('p.loss_g')->where('p.loss_g','>=',0)
            ->where('f.food_g','>',0)->where('f.initial_rows','>',0)->where('f.added_sugar_rows','>',0)->whereColumn('p.loss_g','<=','f.food_g')
            ->where(fn($q)=>$q->where('p.loss_g',0)->orWhere(fn($x)=>$x->whereNotNull('p.loss_reason')->whereRaw("TRIM(p.loss_reason) <> ''")));
        return $valid->selectRaw('COUNT(*) as measured_batches, SUM(p.loss_g) as loss_g, SUM(f.food_g) as food_g,
            CASE WHEN SUM(f.food_g)>0 THEN 100.0 * SUM(p.loss_g) / SUM(f.food_g) ELSE NULL END as rate')->first();
    }

    public function report(array $f,string $today): array
    {
        $from=$f['from'];$to=$f['to'];
        $prod=$this->production($f)->whereBetween('p.produced_on',[$from,$to]);
        $production=(clone $prod)->selectRaw('COUNT(*) as batches, COALESCE(SUM(p.output_weight_g),0) as output_g,
            COALESCE(SUM(p.good_pieces),0) as good, COALESCE(SUM(p.bad_pieces),0) as bad,
            COALESCE(SUM(p.packed_pieces),0) as packed')->first();
        $batches=(clone $prod)->select('p.id','p.batch_no','p.produced_on','p.sku_code','p.recipe_code','p.product_name',
            'p.output_weight_g','p.good_pieces','p.bad_pieces','p.packed_pieces','p.loss_g')
            ->orderByDesc('p.produced_on')->orderByDesc('p.id')->paginate(15,['*'],'prod_page')->withQueryString();
        $consumption=$this->inputs($f)->whereBetween('i.used_on',[$from,$to]);
        $used=(clone $consumption)->selectRaw(
            'COALESCE(SUM(CASE WHEN i.stage IN (1,2) THEN i.qty ELSE 0 END),0) as food_g,
             COALESCE(SUM(CASE WHEN i.stage = 1 AND i.material_id = p.sugar_material_id THEN i.qty ELSE 0 END),0) as sugar_first,
             COALESCE(SUM(CASE WHEN i.stage = 2 AND i.material_id = p.sugar_material_id THEN i.qty ELSE 0 END),0) as sugar_second,
             COALESCE(SUM(CASE WHEN i.stage IN (1,2) AND i.material_id = p.sugar_material_id THEN i.qty ELSE 0 END),0) as sugar_total,
             COALESCE(SUM(CASE WHEN i.stage = 3 THEN i.qty ELSE 0 END),0) as packaging'
        )->first();
        $materials=(clone $consumption)->groupBy('i.material_id','i.material_code','i.material_name','i.base_unit')
            ->selectRaw('i.material_id, i.material_code, i.material_name, i.base_unit,
                SUM(CASE WHEN i.stage = 1 THEN i.qty ELSE 0 END) as first_qty,
                SUM(CASE WHEN i.stage = 2 THEN i.qty ELSE 0 END) as second_qty,
                SUM(CASE WHEN i.stage = 3 THEN i.qty ELSE 0 END) as pack_qty, SUM(i.qty) as total_qty')
            ->orderBy('i.base_unit')->orderBy('i.material_code')->orderBy('i.material_name')->orderBy('i.material_id')
            ->paginate(15,['*'],'material_page')->withQueryString();
        $ship=$this->shipments($f)->whereBetween('h.shipped_on',[$from,$to]);
        $shipped=(clone $ship)->selectRaw('COUNT(DISTINCT h.id) as shipments, COALESCE(SUM(i.piece_count),0) as pieces,
            COALESCE(SUM(i.weight_g),0) as weight_g')->first();
        $dispatches=(clone $ship)->groupBy('i.production_id','i.batch_no','i.sku_code','i.recipe_code','i.product_name')
            ->selectRaw('i.production_id, i.batch_no, i.sku_code, i.recipe_code, i.product_name,
                COUNT(DISTINCT h.id) as shipments, SUM(i.piece_count) as pieces, SUM(i.weight_g) as weight_g')
            ->orderBy('i.batch_no')->orderBy('i.production_id')->orderBy('i.sku_code')->orderBy('i.recipe_code')->orderBy('i.product_name')
            ->paginate(15,['*'],'shipment_page')->withQueryString();

        // Point-in-time inventory today, not the historical range's end balance.
        $all=$this->stock($today,$f);
        $usable=$this->stock($today,$f,true)->select('stock_batch.id')->toBase();
        $finished=(clone $all)->where('type',3)->with('production:id,batch_no,sku_code,recipe_code,product_name')
            ->select('stock_batch.*')->selectRaw('CASE WHEN stock_batch.id IN ('.$usable->toSql().') THEN 1 ELSE 0 END as available_now',$usable->getBindings())
            ->orderBy('expires_on')->orderBy('id')->paginate(15,['*'],'finished_page')->withQueryString();
        $raw=(clone $all)->whereIn('type',[1,4])->toBase()
            ->groupBy('type','material_id','item_code','item_name','base_unit')
            ->selectRaw('type, material_id, item_code, item_name, base_unit, SUM(remain_qty) as on_hand,
                SUM(CASE WHEN stock_batch.id IN ('.$usable->toSql().') THEN remain_qty ELSE 0 END) as available_now',$usable->getBindings())
            ->orderBy('type')->orderBy('item_code')->orderBy('item_name')->orderBy('material_id')->orderBy('base_unit')
            ->paginate(15,['*'],'stock_page')->withQueryString();

        $arrivals=$this->arrivals($from,$to)->groupBy('material_id','material_code','material_name','base_unit')
            ->selectRaw('material_id, material_code, material_name, base_unit, SUM(actual_qty) as total_qty')
            ->orderBy('base_unit')->orderBy('material_code')->orderBy('material_name')->orderBy('material_id')
            ->paginate(15,['*'],'arrival_page')->withQueryString();

        return [
            'arrivals'=>$arrivals,'business'=>$this->business($from,$to),'production'=>$production,'batches'=>$batches,
            'loss'=>$this->loss($f,$from,$to),'used'=>$used,'materials'=>$materials,
            'shipped'=>$shipped,'dispatches'=>$dispatches,
            'onHand'=>$this->balanceTotals($today,$f),'available'=>$this->balanceTotals($today,$f,true),
            'finished'=>$finished,'raw'=>$raw,
        ];
    }
}
