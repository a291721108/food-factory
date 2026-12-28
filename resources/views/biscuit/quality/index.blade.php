@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>质检抽查记录</h1><p>每次抽查一条记录，保留全部样本及实际检测口径。</p></div><a class="btn primary" href="{{ route('biscuit.quality.create') }}">＋ 新增质检抽查</a></div>
<div class="card"><form method="get" class="toolbar" action="{{ route('biscuit.quality.index') }}">
<input class="filter search" name="q" value="{{ request('q') }}" placeholder="抽查编号、报告或批次原文">
<input class="filter" type="date" name="from" aria-label="开始日期" value="{{ request('from') }}">
<input class="filter" type="date" name="to" aria-label="结束日期" value="{{ request('to') }}">
<select class="filter" name="result" aria-label="质检判定"><option value="">全部判定</option>@foreach($results as $k=>$label)<option value="{{ $k }}" @selected(request('result')===(string)$k)>{{ $label }}</option>@endforeach</select>
<button class="btn primary">查询</button><a class="btn secondary" href="{{ route('biscuit.quality.index') }}">重置</a></form>
<div class="table-scroll"><table class="table excel-ledger-table"><thead><tr><th>日期</th><th>菌落总数</th><th>大肠菌群</th><th>菌落总数/大肠菌群原文</th><th>水分</th><th>净含量</th><th>质检判定</th><th>操作</th></tr></thead><tbody>
@forelse($records as $record)<tr><td>{{ $record->inspection_date->format('Y-m-d') }}</td>
<td class="ledger-text">{{ $record->samplesText('bacteria_samples') }} @if($record->bacteria_unit)<small class="muted">{{ $record->bacteria_unit }}</small>@endif</td>
<td class="ledger-text">{{ $record->samplesText('coliform_samples') }} @if($record->coliform_unit)<small class="muted">{{ $record->coliform_unit }}</small>@endif</td>
<td class="ledger-text">{{ $record->microbiology_raw??'—' }}</td>
<td>{{ $record->moisture_pct===null?'—':$record->moisture_pct.' '.($record->moisture_unit??'（单位未注明）') }}</td><td>{{ $record->net_weight_g===null?'—':$record->net_weight_g.' g' }}</td>
<td><span class="badge {{ $record->status===1&&$record->result===1?'green':'gray' }}">{{ $record->status===2?'已作废':($results[$record->result]??'未判定') }}</span></td><td><a class="text-link" href="{{ route('biscuit.quality.show',$record->id) }}">详情</a></td></tr>
@empty<tr><td colspan="8" class="business-empty">暂无质检抽查记录。</td></tr>@endforelse
</tbody></table></div>@include('biscuit.partials.pager',['paginator'=>$records])</div>
@endsection
