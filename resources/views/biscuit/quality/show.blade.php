@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>质检抽查详情</h1><p>{{ $record->inspection_no }} · {{ $record->status===2?'已作废':($results[$record->result]??'未判定') }}</p></div><a class="btn secondary" href="{{ route('biscuit.quality.index') }}">返回列表</a></div>
<div class="card"><div class="card-body ledger-details">
@foreach(['日期'=>$record->inspection_date->format('Y-m-d'),'生产批次'=>$batch??($record->production_id?'#'.$record->production_id:'未关联'),'库存批次'=>$record->stock?->lot_no??($record->stock_id?'#'.$record->stock_id:'未关联'),'批次原文'=>$record->batch_reference,
'菌落总数'=>$record->samplesText('bacteria_samples'),'菌落总数单位'=>$record->bacteria_unit,'大肠菌群'=>$record->samplesText('coliform_samples'),'大肠菌群单位'=>$record->coliform_unit,
'菌落总数/大肠菌群原文'=>$record->microbiology_raw,'水分（原值）'=>$record->moisture_pct,'水分单位'=>$record->moisture_unit,'净含量（克）'=>$record->net_weight_g,'净含量口径'=>$bases[$record->net_weight_basis]??'原表未注明','质检判定'=>$results[$record->result]??'未判定','检验人'=>$record->inspector_name,'报告编号'=>$record->report_no,'报告路径'=>$record->report_url,'备注'=>$record->remark,'作废原因'=>$record->void_reason] as $label=>$value)
<div><span>{{ $label }}</span><strong class="ledger-text">{{ $value??'—' }}</strong></div>
@endforeach
</div></div>
<div class="card"><div class="card-head"><h2>样本明细</h2></div><div class="table-scroll"><table class="table"><thead><tr><th>检验项目</th><th>样本序号</th><th>比较符</th><th>数值</th><th>原文</th></tr></thead><tbody>
@foreach(['bacteria_samples'=>'菌落总数','coliform_samples'=>'大肠菌群'] as $field=>$label)
@forelse(($record->{$field}??[]) as $sample)<tr><td>{{ $label }}</td><td>{{ $sample['sample_no']??'—' }}</td><td>{{ $sample['operator']??'—' }}</td><td>{{ $sample['value']??'—' }}</td><td>{{ $sample['raw']??'—' }}</td></tr>@empty<tr><td>{{ $label }}</td><td colspan="4">未记录</td></tr>@endforelse
@endforeach
</tbody></table></div></div>
@if($record->status===1)<div class="card"><div class="card-body"><form method="post" action="{{ route('biscuit.quality.void',$record->id) }}" data-business-confirm="确认作废该质检记录？保留原始数据，不调整库存。">@csrf
<label class="field"><span>作废原因 *</span><textarea required name="reason" maxlength="500">{{ old('reason') }}</textarea></label><div class="actions" style="margin-top:12px"><button class="btn danger">作废记录</button></div></form></div></div>@endif
@endsection
