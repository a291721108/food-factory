<div class="ledger-weight-row" data-weight-row>
<label class="field"><span>原料</span><select name="{{ $key }}[{{ $i }}][material_id]"><option value="">请选择</option>@foreach($materials as $m)<option value="{{ $m->id }}" @selected((string)($row['material_id']??'')===(string)$m->id)>{{ $m->name }}{{ $m->status===1?'':'（停用历史档案）' }}</option>@endforeach</select>@error("$key.$i.material_id")<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>原数量</span><input type="number" min="0" step="0.001" name="{{ $key }}[{{ $i }}][input_qty]" value="{{ $row['input_qty']??'' }}" data-weight-qty>@error("$key.$i.input_qty")<small class="field-error">{{ $message }}</small>@enderror</label>
<label class="field"><span>单位</span><select name="{{ $key }}[{{ $i }}][input_unit]" data-weight-unit>@foreach(['斤','kg','g'] as $unit)<option value="{{ $unit }}" @selected(($row['input_unit']??'斤')===$unit)>{{ ['kg'=>'千克','g'=>'克'][$unit]??$unit }}</option>@endforeach</select></label>
<label class="field"><span>范围说明（可选）</span><input name="{{ $key }}[{{ $i }}][note]" maxlength="250" value="{{ $row['note']??'' }}" placeholder="例如做5次、磨粉损耗"></label>
<div class="field"><span>换算克重</span><strong class="muted" data-weight-grams>—</strong></div>
<button class="btn danger sm" type="button" data-weight-remove>移除</button>
</div>
