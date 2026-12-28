@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>原料入库记录</h1><p>按物料明细展示 Excel 九列，实物库存与原始库存快照分开核对。</p></div><a class="btn primary" href="{{ route('biscuit.inbound.create') }}">＋ 新增入库记录</a></div>
<div class="card">
<form class="toolbar" method="get" action="{{ route('biscuit.inbound.index') }}">
<input name="q" class="filter search" value="{{ request('q') }}" placeholder="品类、供货商、批号、厂家">
<input class="filter" type="date" name="from" aria-label="开始日期" value="{{ request('from') }}">
<input class="filter" type="date" name="to" aria-label="结束日期" value="{{ request('to') }}">
<select class="filter" name="mode" aria-label="登记方式"><option value="">全部登记方式</option><option value="1" @selected(request('mode')==='1')>正式入库</option><option value="0" @selected(request('mode')==='0')>历史台账</option></select>
<button class="btn primary">查询</button><a class="btn secondary" href="{{ route('biscuit.inbound.index') }}">重置</a>
</form>
<div class="table-scroll"><table class="table excel-ledger-table"><thead><tr><th>进货日期</th><th>品类</th><th>批次/日期</th><th>数量</th><th>供应商</th><th>生产厂家</th><th>保质期</th><th>库存（原文）</th><th>检验报告</th><th>系统余额</th><th>状态 / 操作</th></tr></thead><tbody>
@forelse($lines as $line)
<tr>
<td>{{ $line->inbound_date?->format('Y-m-d') }}</td><td>{{ $line->material_name_raw ?? $line->material?->name ?? '#'.$line->material_id }} @if($line->material_name_raw && $line->material_name_raw!==$line->material?->name)<small class="muted">档案：{{ $line->material?->name }}</small>@endif</td>
<td class="ledger-text">{{ $line->batch_raw ?? $line->supplier_batch_no ?? $line->manufactured_on?->format('Y-m-d') ?? '—' }}@if($line->batch_raw && $line->supplier_batch_no)<small class="muted">核实批号：{{ $line->supplier_batch_no }}</small>@endif @if($line->manufactured_on && ($line->batch_raw || $line->supplier_batch_no))<small class="muted">生产日期：{{ $line->manufactured_on->format('Y-m-d') }}</small>@endif</td>
<td>{{ $line->quantity_raw ?? ($line->input_qty !== null ? $line->input_qty.' '.($line->input_unit??'') : '—') }}</td>
<td>{{ $line->supplier_name ?? '—' }}</td><td>{{ $line->manufacturer_name ?? '—' }}</td><td>{{ $line->shelf_life_text ?? '—' }}</td>
<td>{{ $line->stock_snapshot_text ?? '—' }}</td><td class="ledger-text">{{ $line->report_text ?? $line->report_no ?? $line->quality_note ?? '—' }}</td>
<td>{{ $line->stock ? $line->stock->remain_qty.' '.$line->stock->base_unit : '未生成库存' }}</td>
<td><span class="badge {{ $line->status===1 && $line->posted_stock===1?'green':'gray' }}">{{ $line->status!==1?'已作废/冲销':($line->posted_stock===1?'正式入库':'历史台账') }}</span><br><a class="text-link" href="{{ route('biscuit.inbound.show',$line->receipt_no) }}">详情</a></td>
</tr>
@empty<tr><td colspan="11" class="business-empty">暂无原料入库记录。</td></tr>@endforelse
</tbody></table></div>@include('biscuit.partials.pager',['paginator'=>$lines])
</div>
@endsection
