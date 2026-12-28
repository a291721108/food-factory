@extends('biscuit-business.layout')
@section('content')
<div class="page-head"><div><h1>订单详情</h1><p>{{ $order->order_no }} · {{ $statuses[$order->status] ?? '未知' }}</p></div><div class="actions">
<a class="btn secondary" href="{{ route('biscuit.business.orders.index') }}">返回列表</a>
@if($editable)<a class="btn secondary" href="{{ route('biscuit.business.orders.edit',$order->id) }}">修改订单</a>@endif
@if(in_array($order->status,[1,2],true))<a class="btn primary" href="{{ route('biscuit.business.inbound.create',['order_id'=>$order->id]) }}">登记原料到货</a>@endif
</div></div>
<div class="card"><div class="card-head"><h2>订单信息</h2><span class="badge green">¥{{ $order->total_amount }}</span></div><div class="card-body"><div class="business-details">
@foreach(['客户'=>$order->customer_name,'联系电话'=>$order->customer_phone,'收货地址'=>$order->customer_address,'渠道'=>$order->channel,'外部订单号'=>$order->external_order_no,'下单时间'=>$order->ordered_at?->format('Y-m-d H:i'),'交期'=>$order->due_date?->format('Y-m-d'),'备注'=>$order->remark] as $label=>$value)<div><span>{{ $label }}</span><strong>{{ $value ?? '—' }}</strong></div>@endforeach
</div></div></div>
<div class="card"><div class="card-head"><h2>商品明细（历史快照）</h2></div><div class="table-scroll"><table class="table"><thead><tr><th>商品</th><th>销售单位</th><th>数量</th><th>单位标称克重</th><th>历史单价</th><th>小计</th></tr></thead><tbody>@foreach($order->items as $item)<tr><td>{{ $item->product?->name ?? ('#'.$item->product_id) }} / {{ $item->product?->pack_name }}</td><td>{{ $item->sale_unit }}</td><td>{{ $item->quantity }}</td><td>{{ $item->unit_weight_g }} g</td><td>¥{{ $item->unit_price }}</td><td>¥{{ $item->amount }}</td></tr>@endforeach</tbody></table></div></div>
<div class="card"><div class="card-head"><h2>关联到货记录</h2></div><div class="table-scroll"><table class="table"><thead><tr><th>到货单</th><th>物料</th><th>厂家原始批号</th><th>实际入库量</th><th>状态</th></tr></thead><tbody>
@forelse($order->inbounds as $line)<tr><td><a class="text-link" href="{{ route('biscuit.business.inbound.show',$line->receipt_no) }}">{{ $line->receipt_no }}</a></td><td>{{ $line->material?->name }}</td><td>{{ $line->supplier_batch_no ?? '—' }}</td><td>{{ $line->actual_qty }} {{ $line->material?->base_unit }}</td><td>{{ $line->status===1?'有效':'已冲销' }}</td></tr>@empty<tr><td colspan="5" class="business-empty">暂无关联到货。</td></tr>@endforelse</tbody></table></div></div>
@if($editable)<div class="card"><div class="card-body"><form method="post" action="{{ route('biscuit.business.orders.cancel',$order->id) }}" data-business-confirm="确认取消此订单？历史记录将保留。">@csrf<button class="btn danger" type="submit">取消订单</button></form></div></div>@else<div class="notice">订单已有后续单据或状态已结束，禁止直接修改或取消。</div>@endif
@endsection
