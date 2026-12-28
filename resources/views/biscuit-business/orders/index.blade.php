@extends('biscuit-business.layout')
@section('content')
<div class="page-head"><div><h1>客户订单</h1><p>真实订单记录 · 按商品统一售价及销售单位管理。</p></div><a class="btn primary" href="{{ route('biscuit.business.orders.create') }}">＋ 新增订单</a></div>
<div class="card">
<form class="toolbar" method="get">
    <input class="filter search" name="q" value="{{ request('q') }}" placeholder="订单号、客户、平台订单号">
    <select class="filter" name="status"><option value="">全部状态</option>@foreach($statuses as $key=>$label)<option value="{{ $key }}" @selected((string)request('status') === (string)$key)>{{ $label }}</option>@endforeach</select>
    <button class="btn primary">查询</button><a class="btn secondary" href="{{ route('biscuit.business.orders.index') }}">重置</a>
</form>
<div class="table-scroll"><table class="table"><thead><tr><th>订单编号</th><th>客户</th><th>订单商品</th><th>订单金额</th><th>交期</th><th>状态</th><th>操作</th></tr></thead><tbody>
@forelse($orders as $order)
<tr><td><a class="text-link" href="{{ route('biscuit.business.orders.show',$order->id) }}">{{ $order->order_no }}</a></td><td>{{ $order->customer_name }}<div class="row-sub">{{ $order->channel }}</div></td>
<td>@foreach($order->items as $item)<div>{{ $item->product?->name ?? ('商品#'.$item->product_id) }} · {{ $item->quantity }}{{ $item->sale_unit }}</div>@endforeach</td>
<td class="num">¥{{ $order->total_amount }}</td><td>{{ $order->due_date?->format('Y-m-d') ?? '—' }}</td>
<td><span class="badge {{ $order->status===3?'green':($order->status===4?'gray':'amber') }}">{{ $statuses[$order->status] ?? '未知' }}</span></td>
<td><a class="text-link" href="{{ route('biscuit.business.orders.show',$order->id) }}">详情</a></td></tr>
@empty<tr><td colspan="7" class="business-empty">暂无订单，请新增客户订单。</td></tr>@endforelse
</tbody></table></div>
@include('biscuit-business.partials.pager',['paginator'=>$orders])
</div>
@endsection
