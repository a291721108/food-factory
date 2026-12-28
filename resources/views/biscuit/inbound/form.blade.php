@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>新增原料入库记录</h1><p>一次录入本次进货的各项原料；历史记录可只保留原文。</p></div><a class="btn secondary" href="{{ route('biscuit.inbound.index') }}">返回列表</a></div>
@if($materials->isEmpty())<div class="notice">尚无启用物料。请先<a class="text-link" href="{{ route('biscuit.material.create') }}">新增物料档案</a>，白砂糖须独立建档。</div>@endif
<form method="post" action="{{ route('biscuit.inbound.store') }}" data-business-inbound>
@csrf
<input type="hidden" name="receipt_no" value="{{ old('receipt_no',$number) }}">
<section class="section"><div class="section-h"><span class="section-index">1</span><div><h2>到货信息</h2><p>{{ old('receipt_no',$number) }}</p></div></div><div class="section-content"><div class="fields">
<label class="field"><span>登记方式 *</span><select name="posted_stock" data-posted-stock><option value="1" @selected((string)old('posted_stock','1')==='1')>正式入库（生成库存）</option><option value="0" @selected((string)old('posted_stock','1')==='0')>历史台账（仅保存，不生成库存）</option></select></label>
<label class="field"><span>关联订单（可选，正式入库）</span><select name="order_id" data-inbound-order><option value="">不关联订单</option>@foreach($orders as $order)<option value="{{ $order->id }}" @selected((string)old('order_id',$selectedOrder)===(string)$order->id)>{{ $order->order_no }} · {{ $order->customer_name }}</option>@endforeach</select></label>
<label class="field"><span>进货日期 *</span><input type="date" name="inbound_date" required value="{{ old('inbound_date',now()->toDateString()) }}"></label>
<label class="field"><span>到货时间（确知才填）</span><input type="datetime-local" name="inbound_at" value="{{ old('inbound_at') }}"></label>
<label class="field"><span>来源类型 *</span><select name="source_type">@foreach([1=>'采购到货',2=>'核实期初',3=>'内部来源'] as $key=>$label)<option value="{{ $key }}" @selected((string)old('source_type',1)===(string)$key)>{{ $label }}</option>@endforeach</select></label>
<label class="field"><span>默认供应商（选填）</span><input name="supplier_name" maxlength="150" value="{{ old('supplier_name') }}" placeholder="各明细可分别填写供应商"></label>
<label class="field"><span>整单采购金额（元）</span><input type="number" name="receipt_total_cost" min="0" step="0.01" value="{{ old('receipt_total_cost') }}"><small class="hint">与各行采购金额二选一，不重复统计。</small></label>
</div></div></section>
<section class="section"><div class="section-h"><span class="section-index">2</span><div><h2>实际到货明细</h2><p>对应原料入库 Excel，每种品类/厂家批次分别录入。</p></div></div><div class="section-content">
<div class="notice">正式入库须核实基础数量，食品按克、包材按件；历史台账用于原 Excel 数量单位不明或已发生领用的历史记录，不重复生成库存。</div>
<div data-business-rows>@foreach(old('materials',[[]]) as $i=>$row) @include('biscuit.inbound.item',['i'=>$i,'row'=>$row]) @endforeach</div>
<template data-business-template>@include('biscuit.inbound.item',['i'=>'__INDEX__','row'=>[]])</template>
<button type="button" class="btn ghost" data-business-add>＋ 新增到货批次</button>
</div></section>
<div class="form-footer"><span class="muted small">历史台账不改变库存；正式入库后错误记录需冲销。</span><button class="btn primary" type="submit" @disabled($materials->isEmpty())>保存入库记录</button></div>
</form>
<script id="business-material-catalog" type="application/json">@json($materialCatalog)</script>
@endsection
