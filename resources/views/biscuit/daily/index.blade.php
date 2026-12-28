@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>日常管理记录</h1><p>Excel 四段台账分别登记，保留实际过程、重量、损耗和库存原记录。</p></div><a class="btn primary" href="{{ route('biscuit.daily.create',['type'=>$type]) }}">＋ 新增{{ $types[$type] }}</a></div>
@include('biscuit.daily.tabs')
<div class="card"><form class="toolbar" method="get" action="{{ route('biscuit.daily.index') }}">
<input type="hidden" name="type" value="{{ $type }}"><input class="filter search" name="q" value="{{ request('q') }}" placeholder="搜索内容或编号">
<input class="filter" type="date" name="from" value="{{ request('from') }}" aria-label="开始日期">
<input class="filter" type="date" name="to" value="{{ request('to') }}" aria-label="结束日期">
<button class="btn primary">查询</button><a class="btn secondary" href="{{ route('biscuit.daily.index',['type'=>$type]) }}">重置</a></form>
<div class="table-scroll"><table class="table excel-ledger-table"><thead><tr><th>日期</th>@foreach($columns as $label)<th>{{ $label }}</th>@endforeach<th>状态 / 操作</th></tr></thead><tbody>
@forelse($records as $record)<tr><td>{{ $record->record_date->format('Y-m-d') }}</td>@foreach($columns as $field=>$label)<td class="ledger-text">{{ $record->columnValue($field) }}
@if($type===2)
@php($itemsField=$field==='weighing_record'?'weighing_items':'loss_items')
@foreach(($record->{$itemsField}??[]) as $item)<small class="muted">{{ $item['material_name'] }}：{{ $item['weight_g'] }} g @if(!empty($item['note']))（{{ $item['note'] }}）@endif</small>@endforeach
@endif
@if(in_array($type,[3,4],true)&&in_array($field,['finished_record','finished_inbound_record'],true))
@if($record->good_pieces!==null)<small class="muted">合格 {{ $record->good_pieces }} 块</small>@endif
@if($record->bad_pieces!==null)<small class="muted">不合格 {{ $record->bad_pieces }} 块</small>@endif
@if($record->piece_weight_g!==null)<small class="muted">单块标称 {{ $record->piece_weight_g }} g</small>@endif
@endif</td>@endforeach
<td><span class="badge {{ $record->status===1?'green':'gray' }}">{{ $record->status===1?'有效':'已作废' }}</span><br><a class="text-link" href="{{ route('biscuit.daily.show',$record->id) }}">详情</a></td></tr>
@empty<tr><td colspan="{{ count($columns)+2 }}" class="business-empty">暂无{{ $types[$type] }}记录。</td></tr>@endforelse
</tbody></table></div>@include('biscuit.partials.pager',['paginator'=>$records])</div>
@endsection
