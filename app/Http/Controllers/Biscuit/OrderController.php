<?php

namespace App\Http\Controllers\Biscuit;

use App\Http\Controllers\Controller;
use App\Models\Biscuit\{Customer,Product,SalesOrder,Shipment};
use App\Services\Biscuit\{OrderService,OrderFulfillment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function __construct(private OrderService $service,private OrderFulfillment $fulfillment) {}

    public function index(Request $r)
    {
        $validator=Validator::make($r->query(),[
            'q'=>'nullable|string|max:100','status'=>'nullable|in:1,2,3,4','from'=>'nullable|date_format:Y-m-d',
            'to'=>'nullable|date_format:Y-m-d'.($r->filled('from')?'|after_or_equal:from':'')
        ],['date_format'=>'请输入正确的查询日期。','after_or_equal'=>'结束日期不得早于开始日期。','in'=>'状态筛选值无效。','max'=>'查询关键字过长。']);
        if ($validator->fails()) return redirect()->route('biscuit.order.index')->withErrors($validator);
        $filters=$validator->validated();
        $query=SalesOrder::query()->with('items');
        if (($filters['q']??'')!=='') $query->where(function ($q) use ($filters) {
            $term='%'.$filters['q'].'%';
            $q->where('order_no','like',$term)->orWhere('customer_name','like',$term)->orWhere('customer_phone','like',$term)
                ->orWhereHas('items',fn($sub)=>$sub->where(fn($item)=>$item->where('sku_code','like',$term)->orWhere('product_name','like',$term)));
        });
        if (isset($filters['status'])) $query->where('status',$filters['status']);
        if (isset($filters['from'])) $query->where('ordered_at','>=',$filters['from'].' 00:00:00');
        if (isset($filters['to'])) $query->where('ordered_at','<=',$filters['to'].' 23:59:59');
        $orders=$query->orderByDesc('ordered_at')->orderByDesc('id')->paginate(15)->withQueryString();
        $progress=[];
        foreach ($orders as $order) $progress[$order->id]=$this->fulfillment->inspect($order);
        return view('biscuit.orders.index',compact('orders','filters','progress'));
    }

    private function form(?SalesOrder $order=null)
    {
        $customers=[];
        foreach (Customer::where('status',1)->orderBy('name')->get() as $c) {
            $customers[(string)$c->id]=['id'=>(string)$c->id,'label'=>$c->name.' · '.$c->code,'contact'=>$c->contact,'phone'=>$c->phone,'address'=>$c->address];
        }
        if ($order && $order->customer_id) {
            // Preserve the exact original customer snapshot, even if master data is renamed or disabled.
            $customers[(string)$order->customer_id]=['id'=>(string)$order->customer_id,'label'=>$order->customer_name.'（本单客户快照）','contact'=>$order->customer_contact,'phone'=>$order->customer_phone,'address'=>$order->customer_address];
        }
        $catalog=[];
        foreach (Product::where('status',1)->orderBy('name')->orderBy('id')->get() as $p) {
            try { $catalog[(string)$p->id]=OrderService::snapshot($p)+['id'=>(string)$p->id]; }
            catch (InvalidArgumentException $e) { /* Old/invalid SKU: intentionally not selectable. */ }
        }
        $initialRows=[]; $snapshots=[];
        if ($order) foreach ($order->items as $item) {
            $initialRows[]=['id'=>(string)$item->id,'product_id'=>(string)$item->product_id,'sale_unit'=>$item->sale_unit,'quantity'=>$item->quantity,'unit_price'=>$item->unit_price];
            $snapshots[(string)$item->id]=OrderService::snapshot($item)+['id'=>(string)$item->product_id];
        }
        if (!$initialRows) $initialRows=[['id'=>'','product_id'=>'','sale_unit'=>'块','quantity'=>'','unit_price'=>'']];
        $entryKey=strtoupper((string)Str::ulid());
        return view('biscuit.orders.form',compact('order','customers','catalog','initialRows','snapshots','entryKey'));
    }

    public function create() { return $this->form(); }
    public function show(int $id)
    {
        $order=SalesOrder::with('items')->findOrFail($id);
        $progress=$this->fulfillment->inspect($order);
        $lockReason=$this->fulfillment->lockReason($order,$progress);
        $shipments=Shipment::where('order_id',$order->id)->where('shipment_kind',1)->orderByDesc('shipped_on')->orderByDesc('id')->get();
        return view('biscuit.orders.show',compact('order','progress','lockReason','shipments'));
    }
    public function edit(int $id)
    {
        $order=SalesOrder::with('items')->findOrFail($id);
        if ($reason=$this->fulfillment->lockReason($order)) return redirect()->route('biscuit.order.show',$id)->with('warning',$reason);
        try { return $this->form($order); }
        catch (InvalidArgumentException $e) { return redirect()->route('biscuit.order.show',$id)->with('warning','商品历史快照未通过校验：'.$e->getMessage()); }
    }
    public function store(Request $r)
    {
        [$order,$duplicate]=$this->service->save($r);
        return redirect()->route('biscuit.order.show',$order->id)->with('success',$duplicate?'订单已保存，无需重复提交。':'订单保存成功，未产生库存变化。');
    }
    public function update(Request $r,int $id)
    {
        [$order]=$this->service->save($r,$id);
        return redirect()->route('biscuit.order.show',$order->id)->with('success','订单修改成功。');
    }
    public function cancel(Request $r,int $id)
    {
        $order=$this->service->cancel($r,$id);
        return redirect()->route('biscuit.order.show',$order->id)->with('success','订单已取消，历史明细保留。');
    }
}
