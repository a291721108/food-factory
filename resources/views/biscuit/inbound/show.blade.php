@extends('biscuit.layout')
@section('title','到货详情')
@section('content')
<div class="page-head"><div><a class="back" href="{{ route('biscuit.inbound.index') }}">← 返回列表</a><h1>到货详情</h1><p class="muted mono">{{ $first->receipt_no }}</p></div><div class="actions"><a class="btn" href="{{ route('biscuit.stock.index') }}">库存管理</a><a class="btn primary" href="{{ route('biscuit.inbound.create') }}">继续新增</a></div></div>
@if($lockReason)<div class="alert warning">{{ $lockReason }}</div>@endif
<section class="panel form-panel">
<h2>单据信息</h2><dl class="details">
<div><dt>到货日期</dt><dd>{{ $first->inbound_date }}</dd></div><div><dt>来源</dt><dd>{{ \App\Models\Biscuit\MaterialInbound::SOURCE[$first->source_type]??'未知' }}</dd></div>
<div><dt>关联订单</dt><dd>@if($first->order_id)<a href="{{ route('biscuit.order.show',$first->order_id) }}">订单 #{{ $first->order_id }}</a>@else 未关联 @endif</dd></div>
<div><dt>整单采购金额（元）</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::decimal($receiptCost,'未记录/历史待核验') }}</dd></div><div><dt>整单备注</dt><dd class="preserve">{{ $first->receipt_remark??'—' }}</dd></div><div><dt>录入人员 / 时间</dt><dd>{{ $first->created_by??$first->operator_id??'未知' }} · {{ $first->created_at }}</dd></div>
@if($first->status===2)<div><dt>冲销时间</dt><dd>{{ $first->reversed_at??'旧记录' }}</dd></div><div><dt>冲销原因</dt><dd>{{ $first->reverse_reason??'未记录' }}</dd></div>@endif
</dl>
</section>
@foreach($rows as $line)
<section class="panel form-panel">
<div class="stock-section-head"><div><h2>{{ $line->material_name??('历史物料 #'.$line->material_id) }}</h2><small class="muted mono">{{ $line->inbound_no }} · {{ $line->material_code??'历史编码待核验' }}</small></div><span class="pill {{ $line->status===2?'neutral':'on' }}">{{ $line->status===2?'已冲销':($line->snapshot_version===1?'已入库':'历史待核验') }}</span></div>
<dl class="details">
<div><dt>原始实收数量</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::quantity($line->input_qty,$line->input_unit,'未知') }} {{ $line->input_unit??'' }}</dd></div><div><dt>每录入单位基础量</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::quantity($line->unit_content,$line->base_unit,'无需换算/历史未知') }} {{ $line->unit_content!==null?($line->base_unit??''):'' }}</dd></div>
<div><dt>实际入库基础量</dt><dd>{{ \App\Support\Biscuit\NumberDisplay::quantity($line->actual_qty,$line->base_unit) }} {{ $line->base_unit??'历史单位待核验' }}</dd></div><div><dt>原始厂家批号</dt><dd>{{ $line->supplier_batch_no??'未记录' }}</dd></div>
<div><dt>生产日期</dt><dd>{{ $line->manufactured_on??'未核验' }}</dd></div><div><dt>到期日期</dt><dd>{{ $line->expires_on??'未核验/不适用' }}</dd></div>
<div><dt>供应商</dt><dd>{{ $line->supplier_name??'未记录' }}</dd></div><div><dt>生产厂家</dt><dd>{{ $line->manufacturer_name??'未记录' }}</dd></div>
<div><dt>标签保质期</dt><dd>{{ $line->shelf_life_text??'—' }}</dd></div><div><dt>批号或标签原文</dt><dd>{{ $line->batch_raw??'—' }}</dd></div>
<div><dt>到货时质量状态</dt><dd>{{ \App\Models\Biscuit\StockBatch::QUALITY[$line->initial_quality_status]??'历史待核验' }}</dd></div><div><dt>质量备注</dt><dd>{{ $line->quality_note??'—' }}</dd></div>
<div><dt>报告编号</dt><dd>{{ $line->report_no??'—' }}</dd></div><div><dt>报告文件</dt><dd>@if($line->report_path)<a href="{{ route('biscuit.inbound.report',$line->id) }}" target="_blank" rel="noopener">查看报告</a>@elseif($line->snapshot_version!==1 && $line->report_url) 历史报告地址待核验 @else 未上传 @endif</dd></div>
<div class="span-all"><dt>明细备注</dt><dd class="preserve">{{ $line->remark??'—' }}</dd></div>
<div class="span-all"><dt>原料照片</dt><dd class="inbound-photos">@forelse($line->photo_paths??[] as $i=>$path)<a href="{{ route('biscuit.inbound.photo',[$line->id,$i]) }}" target="_blank" rel="noopener"><img src="{{ route('biscuit.inbound.photo',[$line->id,$i]) }}" alt="原料照片 {{ $i+1 }}"></a>@empty 未上传 @endforelse</dd></div>
</dl>
<div class="prod-head"><h3>关联库存批次</h3><a class="btn" href="{{ route('biscuit.trace.raw',$line->id) }}">原料正向溯源</a></div>
@forelse($line->stocks as $s)
<p><a class="mono" href="{{ route('biscuit.stock.show',$s->id) }}">{{ $s->lot_no }}</a> · 当前余额 {{ \App\Support\Biscuit\NumberDisplay::quantity($s->remain_qty,$s->base_unit) }} {{ $s->base_unit }} · {{ \App\Services\Biscuit\StockService::state($s,now()->toDateString()) }}</p>
@empty
<p class="muted">无可靠关联库存，请人工核验。</p>
@endforelse
</section>
@endforeach
@unless($lockReason)
<section class="panel form-panel"><h2>冲销整张到货单</h2><p class="muted">仅限所有库存均未领用、未作任何其他变更的到货单。保留原始记录和负向冲销流水。</p>
<form method="post" action="{{ route('biscuit.inbound.reverse',$first->id) }}" data-confirm="确认冲销整张到货单？相关库存将变为零。">@csrf @method('PATCH')
<label class="field">冲销原因 <span class="required">*</span><textarea name="reason" required maxlength="500" rows="2">{{ is_string(old('reason'))?old('reason'):'' }}</textarea></label><div class="form-actions"><button type="submit" class="btn danger">确认冲销</button></div></form>
</section>
@endunless
@endsection
