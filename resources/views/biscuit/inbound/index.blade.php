@extends('biscuit.layout')
@section('title','原料及包材到货')
@section('content')
<div class="page-head"><div><h1>原料及包材到货</h1><p class="muted">按实际收货登记，多物料、多来源批次可在同一单录入。</p></div><a class="btn primary" href="{{ route('biscuit.inbound.create') }}">新增到货</a></div>
<section class="panel">
<form method="get" class="filter stock-filter">
<label>关键词<input name="q" value="{{ $filters['q']??'' }}" placeholder="到货单、物料、厂家、批号"></label>
<label>开始日期<input name="from" type="date" value="{{ $filters['from']??'' }}"></label>
<label>结束日期<input name="to" type="date" value="{{ $filters['to']??'' }}"></label>
<label>来源<select name="source"><option value="">全部</option>@foreach(\App\Models\Biscuit\MaterialInbound::SOURCE as $v=>$label)<option value="{{ $v }}" @selected((string)($filters['source']??'')===(string)$v)>{{ $label }}</option>@endforeach</select></label>
<button type="submit" class="btn primary">查询</button><a class="btn" href="{{ route('biscuit.inbound.index') }}">重置</a>
</form>
<div class="table-wrap"><table>
<thead><tr><th>到货单号</th><th>物料名称</th><th>到货日期</th><th>来源</th><th>明细行数</th><th>采购总金额（元）</th><th>订单关联</th><th>状态</th><th>操作</th></tr></thead>
<tbody>
@forelse($groups as $g)
<tr><td><a class="mono" href="{{ route('biscuit.inbound.show',$g->first_id) }}">{{ $g->receipt_no }}</a></td><td class="stock-wrap name-cell">{{ $materialNames[$g->receipt_no]??'名称未记录' }}</td><td>{{ $g->arrival }}</td><td>{{ \App\Models\Biscuit\MaterialInbound::SOURCE[$g->source_kind]??'未知' }}</td><td>{{ $g->line_count }}</td><td>{{ \App\Support\Biscuit\NumberDisplay::decimal($g->receipt_cost,'未记录') }}</td><td>@if($g->linked_order)<a href="{{ route('biscuit.order.show',$g->linked_order) }}">订单 #{{ $g->linked_order }}</a>@else — @endif</td><td>{{ $g->min_status!=$g->max_status?'历史状态混合':($g->min_status==1?'已入库':($g->min_status==2?'已冲销':'未知')) }}</td><td><a href="{{ route('biscuit.inbound.show',$g->first_id) }}">详情</a></td></tr>
@empty
<tr><td class="empty" colspan="9">暂无到货记录</td></tr>
@endforelse
</tbody></table></div>
<div class="pagination"><span>共 {{ $groups->total() }} 单 · 第 {{ $groups->currentPage() }} / {{ $groups->lastPage() }} 页</span><div>@if($groups->previousPageUrl())<a class="btn" href="{{ $groups->previousPageUrl() }}">上一页</a>@endif @if($groups->nextPageUrl())<a class="btn" href="{{ $groups->nextPageUrl() }}">下一页</a>@endif</div></div>
</section>
@endsection
