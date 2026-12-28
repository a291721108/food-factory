@extends('biscuit.layout')
@section('title','大客户发货')
@section('content')
<div class="page-head"><div><h1>大客户发货</h1><p class="muted">录入实际发货记录，按真实成品批次扣减库存。</p></div><a class="btn primary" href="{{ route('biscuit.shipment.create',isset($filters['order_id'])?['order_id'=>$filters['order_id']]:[]) }}">新增发货</a></div>
<section class="panel">
<form class="filter stock-filter" method="get">
@if(isset($filters['order_id']))<input type="hidden" name="order_id" value="{{ $filters['order_id'] }}">@endif
<label>关键词<input name="q" value="{{ $filters['q']??'' }}" placeholder="订单、客户、商品、批次或运单"></label>
<label>开始日期<input name="from" type="date" value="{{ $filters['from']??'' }}"></label>
<label>结束日期<input name="to" type="date" value="{{ $filters['to']??'' }}"></label>
<label>状态<select name="status"><option value="">全部</option>@foreach(\App\Models\Biscuit\Shipment::STATUS as $k=>$v)<option value="{{ $k }}" @selected((string)($filters['status']??'')===(string)$k)>{{ $v }}</option>@endforeach</select></label>
<button class="btn primary">查询</button><a class="btn" href="{{ route('biscuit.shipment.index') }}">重置</a>
</form>
@if(isset($filters['order_id']))<p class="muted" style="padding:0 16px">当前筛选：<a href="{{ route('biscuit.order.show',$filters['order_id']) }}">订单 #{{ $filters['order_id'] }}</a></p>@endif
<div class="table-wrap"><table><thead><tr><th>发货单号</th><th>发货日期</th><th>客户 / 订单</th><th>商品</th><th>发货块数</th><th>物流 / 运单</th><th>状态</th><th>操作</th></tr></thead><tbody>
@forelse($shipments as $s)
<tr><td><a class="mono" href="{{ route('biscuit.shipment.show',$s->id) }}">{{ $s->shipment_no }}</a></td><td>{{ $s->shipped_on }}</td><td>{{ $s->customer_name }}<small>{{ $s->order_no??'—' }}</small></td><td class="stock-wrap">{{ $s->items->pluck('product_name')->unique()->implode('、')?:'—' }}</td><td>{{ $s->total_pieces }}</td><td>{{ $s->logistics_company??'未录入' }}<small>{{ $s->tracking_no??'—' }}</small></td><td>{{ $s->snapshot_version!==1?'历史待核验':(\App\Models\Biscuit\Shipment::STATUS[$s->status]??'未知') }}</td><td><a href="{{ route('biscuit.shipment.show',$s->id) }}">详情</a></td></tr>
@empty<tr><td class="empty" colspan="8">暂无发货记录</td></tr>@endforelse
</tbody></table></div>
<div class="pagination"><span>共 {{ $shipments->total() }} 条</span><div>@if($shipments->previousPageUrl())<a class="btn" href="{{ $shipments->previousPageUrl() }}">上一页</a>@endif @if($shipments->nextPageUrl())<a class="btn" href="{{ $shipments->nextPageUrl() }}">下一页</a>@endif</div></div>
</section>
@endsection
