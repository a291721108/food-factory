@extends('biscuit.layout')
@section('title','大客户订单')
@section('content')
<div class="page-head"><div><h1>大客户订单</h1><p class="muted">登记大客户采购需求，查询交付进度；下单不扣库存。</p></div><a class="btn primary" href="{{ route('biscuit.order.create') }}">新增订单</a></div>
<section class="panel">
    <form method="get" class="filter order-filter">
        <label>关键词<input name="q" value="{{ $filters['q']??'' }}" placeholder="订单号、客户、商品或电话"></label>
        <label>下单开始日期<input type="date" name="from" value="{{ $filters['from']??'' }}"></label>
        <label>下单结束日期<input type="date" name="to" value="{{ $filters['to']??'' }}"></label>
        <label>单据状态<select name="status"><option value="">全部</option>@foreach(\App\Models\Biscuit\SalesOrder::STATUS as $v=>$label)<option value="{{ $v }}" @selected((string)($filters['status']??'')===(string)$v)>{{ $label }}</option>@endforeach</select></label>
        <button class="btn primary" type="submit">查询</button><a class="btn" href="{{ route('biscuit.order.index') }}">重置</a>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>订单号 / 日期</th><th>客户</th><th>商品</th><th>订单金额（元）</th><th>订购 / 已发 / 待发（块）</th><th>预计交货</th><th>单据状态</th><th>操作</th></tr></thead>
        <tbody>
        @forelse($orders as $order)
            @php
                $p=$progress[$order->id];
                $first=$order->items->first();
            @endphp
            <tr>
                <td><a class="mono" href="{{ route('biscuit.order.show',$order->id) }}">{{ $order->order_no }}</a><small>{{ substr((string)$order->ordered_at,0,10) }}</small></td>
                <td class="order-wrap">{{ $order->customer_name }}</td>
                <td class="order-wrap">{{ $first?->product_name??($first?'历史SKU #'.$first->product_id:'—') }} @if($order->items->count()>1)<small>共 {{ $order->items->count() }} 项</small>@endif</td>
                <td>{{ \App\Support\Biscuit\NumberDisplay::decimal($order->total_amount) }}</td>
                <td>@if($p['known']) {{ $p['ordered'] }} / {{ $p['shipped'] }} / {{ $order->status===4?'—':$p['remaining'] }} @else 待核验 @endif</td>
                <td>{{ $order->due_date??'—' }}</td>
                <td><span class="pill {{ $order->status===3?'good':($order->status===4?'neutral':'warn') }}">{{ \App\Models\Biscuit\SalesOrder::STATUS[$order->status]??'未知' }}</span>@if($p['mismatch']||$p['over'])<small class="order-error">履约数据待核验</small>@endif</td>
                <td><a href="{{ route('biscuit.order.show',$order->id) }}" >详情</a>
                    @if($order->snapshot_version===1 && in_array($order->status,[1,2],true) && $p['known'] && !$p['mismatch'] && !$p['over'] && $p['remaining']>0)
                    <a href="{{ route('biscuit.shipment.create',['order_id'=>$order->id]) }}">发货</a>
                    @endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="empty">暂无订单记录</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="pagination"><span>共 {{ $orders->total() }} 条 · 第 {{ $orders->currentPage() }} / {{ $orders->lastPage() }} 页</span><div>
        @if($orders->previousPageUrl())<a class="btn" href="{{ $orders->previousPageUrl() }}">上一页</a>@endif
        @if($orders->nextPageUrl())<a class="btn" href="{{ $orders->nextPageUrl() }}">下一页</a>@endif
    </div></div>
</section>
@endsection
