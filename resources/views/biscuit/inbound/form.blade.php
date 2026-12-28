@extends('biscuit.layout')
@section('title','新增到货')
@section('content')
@php
    $safe=function($name,$default=null){$v=old($name,$default);return is_scalar($v)?$v:null;};
    $rows=old('lines',[[]]);$rows=is_array($rows)&&count($rows)?array_values($rows):[[]];
    $config=['materials'=>(object)$materials,'rows'=>$rows];
@endphp
<div class="page-head"><div><a class="back" href="{{ route('biscuit.inbound.index') }}">← 返回到货列表</a><h1>新增到货</h1><p class="muted">按实际收货录入；确认后自动增加批次库存。</p></div></div>
<noscript><div class="alert error">动态到货明细需要启用 JavaScript。</div></noscript>
<form method="post" action="{{ route('biscuit.inbound.store') }}" enctype="multipart/form-data" data-inbound-form data-config="{{ json_encode($config,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR) }}">
@csrf
<input type="hidden" name="entry_key" value="{{ $safe('entry_key',$entryKey) }}">
<section class="panel form-panel">
<h2>到货基本信息</h2>
<div class="form-grid">
<label class="field">实际到货日期 <span class="required">*</span><input type="date" name="inbound_date" required value="{{ $safe('inbound_date',now()->toDateString()) }}"></label>
<label class="field">来源类别 <span class="required">*</span><select name="source_type" required>@foreach(\App\Models\Biscuit\MaterialInbound::SOURCE as $v=>$label)<option value="{{ $v }}" @selected((string)$safe('source_type',1)===(string)$v)>{{ $label }}</option>@endforeach</select></label>
<label class="field">关联大客户订单（可选）<select name="order_id"><option value="">不关联</option>@foreach($orders as $o)<option value="{{ $o->id }}" @selected((string)$safe('order_id')===(string)$o->id)>{{ $o->customer_name }} · {{ $o->order_no }}</option>@endforeach</select><small class="muted">仅标注采购需求，不限制实际原料后续领用去向。</small></label>
<label class="field">整单采购金额（元，可留空）<input name="receipt_total_cost" inputmode="decimal" maxlength="17" value="{{ \App\Support\Biscuit\NumberDisplay::input($safe('receipt_total_cost')) }}"></label>
<label class="field span-all">整单备注<textarea name="receipt_remark" maxlength="500" rows="2">{{ $safe('receipt_remark') }}</textarea><small class="muted">期初库存请记录实际清点、来源核实依据。</small></label>
</div>
</section>
<section class="panel form-panel">
<div class="stock-section-head"><h2>实际到货明细</h2><button class="btn" type="button" data-add>添加明细</button></div>
@if(empty($materials))<div class="alert warning">请先 <a href="{{ route('biscuit.material.create') }}">新增并启用物料档案</a>。</div>@endif
<p class="muted">不同厂家批号或生产日期分别录入。填写实际数量和标签信息；不知道的不要猜测。食品原料缺少生产或到期日期时只能待核验/不可用。</p>
<div data-rows></div>
<template>
<div class="inbound-line" data-line>
<div class="stock-section-head"><h3 data-row-title>到货明细</h3><button class="btn" type="button" data-remove>移除</button></div>
<div class="inbound-grid">
<label class="field">物料 <span class="required">*</span><select data-field="material_id" required></select></label>
<label class="field">实收数量 <span class="required">*</span><input data-field="input_qty" inputmode="decimal" required maxlength="11" placeholder="实际采购数量"></label>
<label class="field">录入单位 <span class="required">*</span><select data-field="input_unit" required></select></label>
<label class="field" data-content-wrap hidden><span data-content-label>单位换算量</span><input data-field="unit_content" inputmode="decimal" maxlength="11"></label>
<div class="field inbound-actual">实际入库基础量<output class="field-display" data-actual>—</output></div>
<label class="field">供应商<input data-field="supplier_name" maxlength="150"></label>
<label class="field">生产厂家<input data-field="manufacturer_name" maxlength="150"></label>
<label class="field">厂家/供应商原始批号<input data-field="supplier_batch_no" maxlength="100"></label>
<label class="field">生产日期<input type="date" data-field="manufactured_on"></label>
<label class="field">核实到期日期<input type="date" data-field="expires_on"></label>
<label class="field">标签保质期<input data-field="shelf_life_text" maxlength="50" placeholder="例如6个月（按实填写）"></label>
<label class="field">批号或标签原文<input data-field="batch_raw" maxlength="250"></label>
<label class="field">质量状态 <span class="required">*</span><select data-field="quality_status" required><option value="0">待核验/隔离</option><option value="1">已确认可用</option><option value="2">不可用</option></select></label>
<label class="field">检验报告编号<input data-field="report_no" maxlength="250"></label>
<label class="field">质量备注<input data-field="quality_note" maxlength="500"></label>
<label class="field">检验报告（PDF或照片）<input type="file" data-field="report" accept=".pdf,.jpg,.jpeg,.png,.webp"></label>
<label class="field">原料/包材及日期标签照片（最多5张）<input type="file" data-field="photos" accept=".jpg,.jpeg,.png,.webp" multiple></label>
<label class="field span-all">明细备注<textarea data-field="remark" rows="2" maxlength="500"></textarea></label>
</div>
<p data-error class="inbound-error" role="status"></p>
</div>
</template>
<div class="stock-totals">
<div><small>食品原料入库重量</small><strong data-food-total>—</strong></div>
<div><small>包材入库数量</small><strong data-pack-total>—</strong></div>
<div><small>已选附件</small><strong data-file-count>0 / 15 个文件</strong></div>
</div>
<p class="muted">最多30行、总附件15个；照片单张5MB、报告10MB。若校验失败，请重新选择附件。确认后不直接覆盖到货数量或原始批号。</p>
</section>
<div class="form-actions"><a class="btn" href="{{ route('biscuit.inbound.index') }}">取消</a><button class="btn primary" type="submit" data-submit disabled>确认到货并入库</button></div>
</form>
@endsection
