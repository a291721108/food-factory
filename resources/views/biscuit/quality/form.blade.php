@extends('biscuit.layout')
@section('content')
<div class="page-head"><div><h1>新增质检抽查记录</h1><p>录入日期、微生物多样本、水分及净含量；未检测的项目留空。</p></div><a class="btn secondary" href="{{ route('biscuit.quality.index') }}">返回列表</a></div>
<form method="post" action="{{ route('biscuit.quality.store') }}">
@csrf
<input type="hidden" name="inspection_no" value="{{ old('inspection_no',$number) }}">
<section class="section"><div class="section-h"><div><h2>抽查信息</h2><p>{{ old('inspection_no',$number) }}</p></div></div>
<div class="section-content"><div class="fields">
<label class="field"><span>日期 *</span><input type="date" required name="inspection_date" value="{{ old('inspection_date',now()->toDateString()) }}"></label>
<label class="field"><span>批次原文（已知才填）</span><input name="batch_reference" maxlength="120" value="{{ old('batch_reference') }}"></label>
<label class="field"><span>实际生产批次（可选）</span><select name="production_id"><option value="">未确认 / 暂无批次</option>@foreach($batches as $batch)<option value="{{ $batch->id }}" @selected((string)old('production_id')===(string)$batch->id)>{{ $batch->batch_no }} · {{ $batch->production_date }}</option>@endforeach</select></label>
<label class="field"><span>实际库存批次（可选）</span><select name="stock_id"><option value="">未确认 / 暂无批次</option>@foreach($stocks as $stock)<option value="{{ $stock->id }}" @selected((string)old('stock_id')===(string)$stock->id)>{{ $stock->lot_no }}</option>@endforeach</select></label>
</div></div></section>
<section class="section"><div class="section-h"><div><h2>菌落总数 / 大肠菌群</h2><p>多个样本用 / 或换行分隔，支持原报告的 &lt;、≤、≥ 等比较符。</p></div></div>
<div class="section-content">
<div class="fields ledger-samples">
<label class="field"><span>菌落总数</span><textarea name="bacteria_text" rows="4" maxlength="3000" placeholder="例如 2200/3300/865/4150/1175">{{ old('bacteria_text') }}</textarea>@error('bacteria_text')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>菌落总数单位（按报告）</span><input name="bacteria_unit" maxlength="30" value="{{ old('bacteria_unit') }}" placeholder="未注明则留空"></label>
<label class="field"><span>大肠菌群</span><textarea name="coliform_text" rows="4" maxlength="3000" placeholder="例如 ＜10/＜10/＜10/＜10/＜10">{{ old('coliform_text') }}</textarea>@error('coliform_text')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>大肠菌群单位（按报告）</span><input name="coliform_unit" maxlength="30" value="{{ old('coliform_unit') }}" placeholder="未注明则留空"></label>
</div>
<label class="field ledger-field"><span>菌落总数/大肠菌群原文（可选）</span><textarea name="microbiology_raw" rows="3" maxlength="10000" placeholder="可以粘贴 Excel 的混写单元格原文；无法辨明的样本不强行拆分。">{{ old('microbiology_raw') }}</textarea></label>
</div></section>
<section class="section"><div class="section-h"><div><h2>水分及净含量</h2></div></div>
<div class="section-content"><div class="fields">
<label class="field"><span>水分（原始数值）</span><input type="number" min="0" step="0.001" name="moisture_pct" value="{{ old('moisture_pct') }}" placeholder="例如5.2">@error('moisture_pct')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>水分单位（按报告）</span><input name="moisture_unit" maxlength="20" value="{{ old('moisture_unit') }}" placeholder="原表未注明可留空"></label>
<label class="field"><span>净含量（克）</span><input type="number" min="0.001" step="0.001" name="net_weight_g" value="{{ old('net_weight_g') }}" placeholder="例如100">@error('net_weight_g')<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>净含量口径</span><select name="net_weight_basis">@foreach($bases as $k=>$label)<option value="{{ $k }}" @selected((string)old('net_weight_basis','0')===(string)$k)>{{ $label }}</option>@endforeach</select></label>
</div></div></section>
<section class="section"><div class="section-h"><div><h2>报告及判定</h2><p>仅录入检验人员确认的结果，不按样本值自动判定或放行库存。</p></div></div><div class="section-content"><div class="fields">
<label class="field"><span>质检判定 *</span><select name="result">@foreach($results as $k=>$label)<option value="{{ $k }}" @selected((string)old('result','0')===(string)$k)>{{ $label }}</option>@endforeach</select></label>
<label class="field"><span>检验人</span><input name="inspector_name" maxlength="80" value="{{ old('inspector_name') }}"></label>
<label class="field"><span>报告编号</span><input name="report_no" maxlength="120" value="{{ old('report_no') }}"></label>
<label class="field"><span>报告存储路径（选填）</span><input name="report_url" maxlength="500" value="{{ old('report_url') }}"></label>
<label class="field full"><span>备注</span><textarea name="remark" maxlength="500">{{ old('remark') }}</textarea></label>
</div></div></section>
<div class="form-footer"><span class="muted small">历史抽检没有真实关联批次时保持未关联。</span><button class="btn primary" type="submit">保存质检抽查记录</button></div></form>
@endsection
