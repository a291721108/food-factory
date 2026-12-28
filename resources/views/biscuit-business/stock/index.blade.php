@extends('biscuit-business.layout')
@section('content')
<div class="page-head"><div><h1>库存管理</h1><p>实际批次库存，由到货业务自动产生，不能手动编辑余额。</p></div><a class="btn secondary" href="{{ route('biscuit.business.stock.logs') }}">库存流水</a></div>
<div class="card"><form class="toolbar" method="get"><input name="q" class="filter search" value="{{ request('q') }}" placeholder="库存批号或商品/物料名称"><select name="type" class="filter"><option value="">全部类型</option>@foreach([1=>'原料',2=>'半成品',3=>'成品',4=>'包材'] as $key=>$label)<option value="{{ $key }}" @selected((string)request('type') === (string)$key)>{{ $label }}</option>@endforeach</select><button class="btn primary">查询</button></form><div class="table-scroll"><table class="table"><thead><tr><th>库存批次</th><th>物料 / 商品</th><th>初始入库</th><th>当前余额</th><th>到期日</th><th>状态</th><th>操作</th></tr></thead><tbody>
@forelse($stocks as $stock)
@php
$expired = $stock->expires_on && $stock->expires_on->format('Y-m-d') < now()->toDateString();
$exhausted = bccomp((string)$stock->remain_qty, '0', 3) <= 0;
@endphp
<tr><td>{{ $stock->lot_no }}</td><td>{{ $stock->material?->name ?? $stock->product?->name ?? '—' }}</td><td>{{ $stock->in_qty }} {{ $stock->base_unit }}</td><td>{{ $stock->remain_qty }} {{ $stock->base_unit }}</td><td>{{ $stock->expires_on?->format('Y-m-d') ?? '—' }}</td><td><span class="badge {{ $stock->status===2?'gray':($expired?'red':($exhausted?'gray':($stock->quality_status===1?'green':'amber'))) }}">{{ $stock->status===2?'已冲销':($expired?'已过期':($exhausted?'耗尽':(\App\Models\Biscuit\StockBatch::QUALITY_LABELS[$stock->quality_status]??'未知'))) }}</span></td><td><a class="text-link" href="{{ route('biscuit.business.stock.logs',['stock_id'=>$stock->id]) }}">流水</a></td></tr>
@empty<tr><td colspan="7" class="business-empty">暂无批次库存。</td></tr>@endforelse</tbody></table></div>@include('biscuit-business.partials.pager',['paginator'=>$stocks])</div>
@endsection
