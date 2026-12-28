@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>新增{{ $types[$type] }}记录</h1><p>按实际发生情况填写，不知道的日期、数量或时间留空。</p></div><a class="btn secondary" href="{{ route('biscuit.daily.index',['type'=>$type]) }}">返回列表</a></div>
<form method="post" action="{{ route('biscuit.daily.store') }}">
@csrf
<input type="hidden" name="record_type" value="{{ $type }}"><input type="hidden" name="record_no" value="{{ old('record_no',$number) }}">
<section class="section"><div class="section-h"><div><h2>{{ $types[$type] }}</h2><p>{{ old('record_no',$number) }}</p></div></div>
<div class="section-content"><div class="fields">
<label class="field"><span>日期 *</span><input required type="date" name="record_date" value="{{ old('record_date',now()->toDateString()) }}">@error('record_date')<small class="field-error">{{ $message }}</small>@enderror</label>
</div>
@foreach($columns as $field=>$label)
@if(isset($stages[$field]))
<div class="fields ledger-stage">
<label class="field"><span>{{ $label }}（日期）</span><input type="date" name="{{ $field }}_on" value="{{ old($field.'_on') }}">@error($field.'_on')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>时分（已知才填）</span><input type="time" name="{{ $field }}_time" value="{{ old($field.'_time') }}">@error($field.'_time')<small class="field-error">{{ $message }}</small>@enderror</label>
</div>
@elseif($field==='batch_reference')
<label class="field ledger-field"><span>{{ $label }}</span><input name="{{ $field }}" maxlength="120" value="{{ old($field) }}" placeholder="真实生产批号，或Excel原记录的批次日期"><small class="hint">历史只有日期时照录，不自动生成生产批号。</small>@error($field)<small class="field-error">{{ $message }}</small>@enderror</label>
@else
<label class="field ledger-field"><span>{{ $label }}</span><textarea name="{{ $field }}" maxlength="{{ $field==='inventory_record'?500:10000 }}" rows="{{ in_array($field,['production_record','weighing_record','loss_record'])?5:3 }}" placeholder="{{ ['purchase_record'=>'实际原料、水、采购数量及费用等','production_record'=>'分次投料、配比、生产情况及异常','finished_record'=>'成品合格/不合格数量及说明','weighing_record'=>'各原料实际称重，例如白砂糖37斤','loss_record'=>'各项损耗与发生范围，例如白糖100斤磨粉损耗1.5斤','finished_inbound_record'=>'原始成品入库数量','inventory_record'=>'例如无、35盒、1110（单位未知按原文）'][$field]??'' }}">{{ old($field) }}</textarea>@error($field)<small class="field-error">{{ $message }}</small>@enderror</label>
@endif
@endforeach
@if($type===2)
<div class="notice">称重及损耗原文可以直接照录 Excel。能够确认的原料重量可增加数值明细，系统统一换算为克；范围或单位不明确的记录只保留原文。</div>
@foreach(['weighing_items'=>'可核实配料称重明细','loss_items'=>'可核实损耗明细'] as $key=>$heading)
<div class="ledger-field" data-daily-weights="{{ $key }}">
<div class="business-line-head"><h3>{{ $heading }}</h3><button class="btn ghost sm" type="button" data-weight-add>＋ 添加原料</button></div>
<div data-weight-rows>
@foreach(old($key,[])??[] as $i=>$row) @include('biscuit.daily.weight-row',['key'=>$key,'i'=>$i,'row'=>$row]) @endforeach
</div>
<template data-weight-template>@include('biscuit.daily.weight-row',['key'=>$key,'i'=>'__INDEX__','row'=>[]])</template>
</div>
@endforeach
@endif
@if(in_array($type,[3,4],true))
<div class="fields ledger-stage">
<label class="field"><span>合格块数（已知才填）</span><input type="number" min="0" step="1" max="4294967295" name="good_pieces" value="{{ old('good_pieces') }}">@error('good_pieces')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>不合格块数（已知才填）</span><input type="number" min="0" step="1" max="4294967295" name="bad_pieces" value="{{ old('bad_pieces') }}">@error('bad_pieces')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>单块标称净重（克）</span><input type="number" min="0.001" step="0.001" name="piece_weight_g" value="{{ old('piece_weight_g') }}">@error('piece_weight_g')<small class="field-error">{{ $message }}</small>@enderror</label>
</div>
@endif
<label class="field ledger-field"><span>备注</span><textarea name="remark" maxlength="1000">{{ old('remark') }}</textarea></label>
</div></section>
<div class="form-footer"><span class="muted small">此台账不自动投料、生成生产批次或修改实时库存。</span><button class="btn primary" type="submit">保存记录</button></div>
</form>
@endsection
