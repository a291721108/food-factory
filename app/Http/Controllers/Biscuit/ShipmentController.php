<?php
namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\{SalesOrder,Shipment,StockBatch};
use App\Services\Biscuit\{ShipmentService,ShipmentMath,OrderFulfillment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ShipmentController extends Controller
{
    public function __construct(private ShipmentService $service,private OrderFulfillment $fulfillment){}
    public function index(Request $r)
    {
        $v=Validator::make($r->query(),['q'=>'nullable|string|max:120','order_id'=>'nullable|integer|min:1','status'=>'nullable|in:1,2',
            'from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d'.($r->filled('from')?'|after_or_equal:from':'')]);
        if($v->fails()) return redirect()->route('biscuit.shipment.index')->withErrors($v);
        $filters=$v->validated();$q=Shipment::with('items')->where('shipment_kind',1);
        if(!empty($filters['q'])) $q->where(function($sub)use($filters){
            $term='%'.$filters['q'].'%';
            $sub->where('shipment_no','like',$term)->orWhere('order_no','like',$term)->orWhere('customer_name','like',$term)->orWhere('recipient','like',$term)->orWhere('tracking_no','like',$term)
                ->orWhereHas('items',fn($i)=>$i->where(fn($x)=>$x->where('product_name','like',$term)->orWhere('batch_no','like',$term)->orWhere('lot_no','like',$term)));
        });
        if(isset($filters['order_id'])) $q->where('order_id',$filters['order_id']);
        if(isset($filters['status'])) $q->where('status',$filters['status']);
        if(!empty($filters['from'])) $q->where('shipped_on','>=',$filters['from']);
        if(!empty($filters['to'])) $q->where('shipped_on','<=',$filters['to']);
        $shipments=$q->orderByDesc('shipped_on')->orderByDesc('id')->paginate(15)->withQueryString();
        return view('biscuit.shipments.index',compact('shipments','filters'));
    }
    public function create(Request $r)
    {
        $chosen=old('order_id',$r->query('order_id'));
        $selected=is_scalar($chosen)&&ctype_digit((string)$chosen)?(int)$chosen:null;
        $orders=SalesOrder::where('snapshot_version',1)->whereIn('status',[1,2])->orderByDesc('id')->get(['id','order_no','customer_name','status']);
        $order=$selected?SalesOrder::with('items')->find($selected):null;
        $today=now()->toDateString();$entryKey=strtoupper((string)Str::ulid());$reason=null;$progress=null;$lines=[];$lots=[];
        if($selected&&!$order) $reason='订单不存在，请重新选择。';
        if($order){
            $progress=$this->fulfillment->inspect($order);
            if($order->snapshot_version!==1||!$order->revision||!in_array($order->status,[1,2],true)||!$progress['known']||$progress['over']||$progress['mismatch']||$progress['remaining']<=0||$progress['source']!=='ready') $reason='该订单已结束、取消或实际发货记录不一致，请选择其他订单。';
            if(!$reason){
                $remainingLines=$order->items->filter(fn($l)=>($progress['lines'][$l->id]['remaining']??0)>0)->values();
                foreach($remainingLines as $l) $lines[]=$l->only(['product_id','sku_code','product_name','recipe_code','flavor','piece_weight_g','pieces_per_box','pieces_per_carton'])+
                    ['id'=>(string)$l->id,'remaining'=>$progress['lines'][$l->id]['remaining'],'ordered'=>$progress['lines'][$l->id]['ordered'],'shipped'=>$progress['lines'][$l->id]['shipped']];
                $batches=StockBatch::with('production')->where('type',3)->where('source_type',2)->where('snapshot_version',1)->where('status',1)->where('quality_status',1)->where('base_unit','pcs')
                    ->whereIn('product_id',$remainingLines->pluck('product_id'))->where('remain_piece_count','>',0)->whereColumn('remain_qty','remain_piece_count')
                    ->whereNotNull('produced_on')->whereNotNull('expires_on')->where('expires_on','>=',substr((string)$order->ordered_at,0,10))
                    ->whereHas('production',fn($p)=>$p->where('snapshot_version',1)->where('status',1)->whereColumn('production_batch.product_id','stock_batch.product_id')->whereColumn('production_batch.packed_pieces','stock_batch.in_piece_count')
                        ->whereDoesntHave('inspections',fn($i)=>$i->where(fn($z)=>$z->whereNull('result')->orWhere('result','<>',1))))
                    ->whereNotExists(fn($i)=>$i->selectRaw('1')->from('quality_inspection')->whereColumn('quality_inspection.stock_id','stock_batch.id')->where(fn($j)=>$j->whereNull('result')->orWhere('result','<>',1)))
                    ->orderBy('expires_on')->orderBy('stocked_date')->orderBy('id')->get();
                foreach($batches as $s){
                    $p=$s->production;
                    if(!$p||!($p->process_data['released']??false)||$p->produced_on!==$s->produced_on||$p->expires_on!==$s->expires_on)continue;
                    $matching=$remainingLines->filter(fn($l)=>ShipmentMath::matches($l,$p))->map(fn($l)=>(string)$l->id)->values()->all();
                    if($matching) $lots[]=['id'=>(string)$s->id,'lot_no'=>$s->lot_no,'batch_no'=>$p->batch_no,'remain'=>$s->remain_piece_count,
                        'produced_on'=>$s->produced_on,'expires_on'=>$s->expires_on,'stocked_date'=>$s->stocked_date,'lines'=>$matching];
                }
            }
        }
        return view('biscuit.shipments.form',compact('orders','order','selected','today','entryKey','reason','progress','lines','lots'));
    }
    public function store(Request $r)
    {
        [$s,$duplicate]=$this->service->save($r);
        return redirect()->route('biscuit.shipment.show',$s->id)->with('success',$duplicate?'该发货单已登记，未重复扣减库存。':'发货登记完成，成品库存与订单履约已更新。');
    }
    public function show(int $id)
    {
        $shipment=Shipment::with(['items','order'])->findOrFail($id);
        abort_unless($shipment->shipment_kind===1,404);
        return view('biscuit.shipments.show',compact('shipment'));
    }
    public function logistics(Request $r,int $id)
    {
        $s=$this->service->updateLogistics($r,$id);
        return redirect()->route('biscuit.shipment.show',$s->id)->with('success','物流信息已更新，未发生库存变动。');
    }
    public function reverse(Request $r,int $id)
    {
        $s=$this->service->reverse($r,$id);
        return redirect()->route('biscuit.shipment.show',$s->id)->with('success','错误发货记录已撤销，原库存批次和订单履约已恢复，原单保留。');
    }
}
