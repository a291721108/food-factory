@extends('biscuit.layout')
@section('title','库存批次详情')
@section('content')
<div class="page-head"><div><a class="back" href="{{ route('biscuit.stock.index') }}">← 返回库存列表</a><h1>{{ $batch->item_name??'历史库存批次' }}</h1><p class="muted mono">{{ $batch->lot_no }}</p></div><a class="btn" href="{{ route('biscuit.stock.logs',['stock_id'=>$batch->id]) }}">查询流水</a></div>
<section class="stock-totals"><div><small>初始入库量</small><strong>{{ \App\Support\Biscuit\NumberDisplay::quantity($batch->type===3&&$batch->snapshot_version===1?$batch->in_piece_count:$batch->in_qty,$batch->base_unit) }} {{ $batch->type===3&&$batch->base_unit==='pcs'?'块':$batch->base_unit }}</strong></div><div><small>当前账面余额</small><strong>{{ \App\Support\Biscuit\NumberDisplay::quantity($batch->type===3&&$batch->snapshot_version===1?$batch->remain_piece_count:$batch->remain_qty,$batch->base_unit) }} {{ $batch->type===3&&$batch->base_unit==='pcs'?'块':$batch->base_unit }}</strong></div><div><small>库存状态</small><strong>{{ \App\Services\Biscuit\StockService::state($batch,$today) }}</strong></div></section>
<section class="panel form-panel">
<h2>来源及批次详情</h2>
<dl class="details">
<div><dt>库存类型</dt><dd>{{ \App\Models\Biscuit\StockBatch::TYPES[$batch->type]??'历史其他' }}</dd></div><div><dt>物料编码</dt><dd>{{ $batch->item_code??'历史待核验' }}</dd></div>
<div><dt>生产日期</dt><dd>{{ $batch->produced_on??'未核验/不适用' }}</dd></div><div><dt>到期日期</dt><dd>{{ $batch->expires_on??'未核验/不适用' }}</dd></div>
<div><dt>实际入库日期</dt><dd>{{ $batch->stocked_date }}</dd></div><div><dt>当前质量状态</dt><dd>{{ \App\Models\Biscuit\StockBatch::QUALITY[$batch->quality_status]??'未知' }}</dd></div>
<div><dt>余额与流水核对</dt><dd>{{ $reconciled===null?'历史待核验':($reconciled?'一致':'不一致，禁止调整') }}</dd></div><div><dt>实际来源</dt><dd>@if($batch->source_type===1&&$batch->inbound)<a href="{{ route('biscuit.inbound.show',$batch->inbound->id) }}">{{ $batch->inbound->inbound_no }}（查看原料标签、照片、报告）</a>@elseif($batch->type===3&&$batch->source_type===2&&$batch->production)<a href="{{ route('biscuit.production.show',$batch->production->id) }}">{{ $batch->production->batch_no }}（查看生产、实际原料和称重照片）</a>@else 历史来源待核验 @endif</dd></div>
@if($batch->source_type===1&&$batch->inbound)<div><dt>厂家原始批号</dt><dd>{{ $batch->inbound->supplier_batch_no??'未记录' }}</dd></div><div><dt>供应商/厂家</dt><dd>{{ $batch->inbound->supplier_name??'未知' }} / {{ $batch->inbound->manufacturer_name??'未知' }}</dd></div>@endif
</dl>
</section>
@if($canQuality)
<section class="panel form-panel">
<h2>质量状态核验</h2><p class="muted">由人员根据实际检验结果确认。食品原料或成品日期缺失、过期不能放行；关联成品质检未判定/不合格也会排除可用量。状态变更记录零数量流水。</p>
<form method="post" action="{{ route('biscuit.stock.quality',$batch->id) }}" data-confirm="确认更改当前质量状态？">@csrf @method('PATCH')
<input type="hidden" name="entry_key" value="{{ $qualityKey }}">
<div class="form-grid"><label class="field">质量状态<select name="quality_status" required>@foreach(\App\Models\Biscuit\StockBatch::QUALITY as $v=>$label)<option value="{{ $v }}" @selected($batch->quality_status===$v)>{{ $label }}</option>@endforeach</select></label><label class="field">实际核验说明 <span class="required">*</span><textarea name="reason" required maxlength="500" rows="2"></textarea></label></div>
<div class="form-actions"><button type="submit" class="btn primary">保存质量状态</button></div>
</form></section>
@endif
@if($canAdjust)
<section class="panel form-panel">
<h2>批次库存更正</h2><p class="muted">仅用于核实后的盘点差异、报损更正；不是生产领用。增加只能是同一已核实来源，不同批号或来源请新增到货，不允许负库存。</p>
<form method="post" action="{{ route('biscuit.stock.adjust',$batch->id) }}" data-confirm="确认更正此批次库存？系统将记录不可直接修改的流水。">@csrf
<input type="hidden" name="entry_key" value="{{ $adjustKey }}">
<div class="form-grid">
<label class="field">调整方向<select name="direction" required><option value="subtract">减少（报损、盘点差异）</option><option value="add">增加（同一来源实盘更正）</option></select></label>
<label class="field">实际调整数量（{{ $batch->type===3&&$batch->base_unit==='pcs'?'块':$batch->base_unit }}）<input name="quantity" inputmode="decimal" maxlength="19" required></label>
<label class="field">实际业务日期<input name="business_date" type="date" required value="{{ $today }}"></label>
<label class="field stock-check"><input type="checkbox" name="same_source" value="1"> 若增加，已核实为该批次同一来源（非其他新批次）</label>
<label class="field span-all">更正原因 <span class="required">*</span><textarea name="reason" required maxlength="500" rows="2"></textarea></label>
</div><div class="form-actions"><button class="btn" type="submit">确认库存更正</button></div>
</form></section>
@else
<div class="alert warning">成品按真实生产及后续发货过账，不直接调整块数；误录生产请从生产详情核验冲销。历史、已冲销及流水异常记录同样不得直接调整。</div>
@endif
<section class="panel"><div class="stock-list-head"><h2>该批次库存流水</h2></div>@include('biscuit.stock.logrows')</section>
@endsection
