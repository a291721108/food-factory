@extends('biscuit.layout')
@section('title','库存流水')
@section('content')
<div class="page-head"><div><a class="back" href="{{ route('biscuit.stock.index') }}">← 返回库存</a><h1>库存流水</h1><p class="muted">查询每一次实际增减、前后余额或质量核验状态，流水不可直接更改。</p></div></div>
<section class="panel">
<form method="get" class="filter stock-filter">
<label>关键词<input name="q" value="{{ $filters['q']??'' }}" placeholder="物料、库存批号、操作标识"></label>
<label>开始日期<input type="date" name="from" value="{{ $filters['from']??'' }}"></label>
<label>结束日期<input type="date" name="to" value="{{ $filters['to']??'' }}"></label>
<label>业务类型<select name="biz"><option value="">全部</option>@foreach(['INBOUND','ADJUST','QUALITY','REVERSE','INPUT','OUTPUT','SHIPMENT','PROD_RESTORE','PROD_VOID'] as $v)<option value="{{ $v }}" @selected(($filters['biz']??'')===$v)>{{ \App\Models\Biscuit\StockLog::TYPES[$v] }}</option>@endforeach</select></label>
@if(isset($filters['stock_id']))<input type="hidden" name="stock_id" value="{{ $filters['stock_id'] }}">@endif
<button type="submit" class="btn primary">查询</button><a class="btn" href="{{ route('biscuit.stock.logs') }}">重置</a>
</form>
@include('biscuit.stock.logrows')
</section>
@endsection
