@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>{{ $types[$type] }}详情</h1><p>{{ $record->record_no }} · {{ $record->status===1?'有效':'已作废' }}</p></div><a class="btn secondary" href="{{ route('biscuit.daily.index',['type'=>$type]) }}">返回列表</a></div>
<div class="card"><div class="card-body ledger-details">
<div><span>日期</span><strong>{{ $record->record_date->format('Y-m-d') }}</strong></div>
@foreach($columns as $field=>$label)<div><span>{{ $label }}</span><strong class="ledger-text">{{ $record->columnValue($field) }}</strong></div>@endforeach
@if(in_array($type,[3,4],true))
@foreach(['good_pieces'=>'合格块数','bad_pieces'=>'不合格块数','piece_weight_g'=>'单块标称净重（克）'] as $field=>$label)<div><span>{{ $label }}</span><strong>{{ $record->{$field}??'—' }}</strong></div>@endforeach
@endif
<div><span>备注</span><strong class="ledger-text">{{ $record->remark??'—' }}</strong></div>
@if($record->status===2)<div><span>作废原因</span><strong class="ledger-text">{{ $record->void_reason }}</strong></div>@endif
</div></div>
@if($type===2)
@foreach(['weighing_items'=>'配料称重明细','loss_items'=>'损耗明细'] as $key=>$heading)
<div class="card"><div class="card-head"><h2>{{ $heading }}</h2></div><div class="table-scroll"><table class="table"><thead><tr><th>物料</th><th>原数量及单位</th><th>换算克重</th><th>范围说明</th></tr></thead><tbody>
@forelse(($record->{$key}??[]) as $item)<tr><td>{{ $item['material_name'] }}</td><td>{{ $item['input_qty'] }} {{ $item['input_unit'] }}</td><td>{{ $item['weight_g'] }} g</td><td>{{ $item['note']??'—' }}</td></tr>@empty<tr><td colspan="4">无核实数值明细；见原文。</td></tr>@endforelse
</tbody></table></div></div>
@endforeach
@endif
@if($record->status===1)<div class="card"><div class="card-body"><form method="post" action="{{ route('biscuit.daily.void',$record->id) }}" data-business-confirm="确认作废？原文保留，不删除记录。">@csrf
<label class="field"><span>作废原因 *</span><textarea required name="reason" maxlength="500">{{ old('reason') }}</textarea></label><div class="actions" style="margin-top:12px"><button class="btn danger">作废记录</button></div>
</form></div></div>@endif
@endsection
