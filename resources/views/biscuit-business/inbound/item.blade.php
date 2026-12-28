<div class="business-line" data-inbound-row>
<div class="business-line-head"><h3>物料及供应批次 <span data-row-number></span></h3><button type="button" class="btn danger sm" data-business-remove>删除明细</button></div>
<div class="fields">
<label class="field"><span>物料 *</span><select name="materials[{{ $i }}][material_id]" required data-material-id><option value="">请选择</option>@foreach($materials as $m)<option value="{{ $m->id }}" @selected((string)($row['material_id'] ?? '') === (string)$m->id)>{{ $m->name }} / {{ $m->spec ?? $m->base_unit }}</option>@endforeach</select></label>
<label class="field"><span>厂家原始批号</span><input name="materials[{{ $i }}][supplier_batch_no]" maxlength="100" value="{{ $row['supplier_batch_no'] ?? '' }}"></label>
<label class="field"><span>生产厂家</span><input name="materials[{{ $i }}][manufacturer_name]" maxlength="150" value="{{ $row['manufacturer_name'] ?? '' }}"></label>
<label class="field"><span>实收原始数量 *</span><input name="materials[{{ $i }}][input_qty]" type="number" step="0.001" min="0.001" required data-received-qty value="{{ $row['input_qty'] ?? '' }}"></label>
<label class="field"><span>原始单位 *</span><select name="materials[{{ $i }}][input_unit]" required data-received-unit>@foreach(['kg','斤','g','pcs','袋','箱','桶','L','其他'] as $unit)<option value="{{ $unit }}" @selected(($row['input_unit'] ?? 'kg')===$unit)>{{ $unit }}</option>@endforeach</select></label>
<label class="field"><span>核实实际基础量 <b data-base-unit></b></span><input name="materials[{{ $i }}][actual_qty]" data-actual-qty type="number" min="0.001" step="0.001" value="{{ $row['actual_qty'] ?? '' }}"><small class="hint" data-conversion-hint>重量单位自动换算；其他单位填写核实值。</small></label>
<label class="field"><span>计划基础数量 <b data-base-unit></b></span><input name="materials[{{ $i }}][required_qty]" type="number" min="0" step="0.001" value="{{ $row['required_qty'] ?? '' }}"></label>
<label class="field"><span>计划多备数量 <b data-base-unit></b></span><input name="materials[{{ $i }}][extra_qty]" type="number" min="0.001" step="0.001" value="{{ $row['extra_qty'] ?? '' }}"></label>
<label class="field"><span>分项采购金额 (元)</span><input name="materials[{{ $i }}][total_cost]" type="number" min="0" step="0.01" value="{{ $row['total_cost'] ?? '' }}"></label>
<label class="field"><span>生产日期</span><input name="materials[{{ $i }}][manufactured_on]" type="date" value="{{ $row['manufactured_on'] ?? '' }}"></label>
<label class="field"><span>核实到期日</span><input name="materials[{{ $i }}][expires_on]" type="date" value="{{ $row['expires_on'] ?? '' }}"></label>
<label class="field"><span>标签保质期原文</span><input name="materials[{{ $i }}][shelf_life_text]" maxlength="50" value="{{ $row['shelf_life_text'] ?? '' }}" placeholder="例如 18个月"></label>
<label class="field"><span>库存质量状态 *</span><select name="materials[{{ $i }}][quality_status]" required>@foreach([0=>'待核实/隔离',1=>'核实可用',2=>'不可用'] as $status=>$label)<option value="{{ $status }}" @selected((string)($row['quality_status'] ?? '0') === (string)$status)>{{ $label }}</option>@endforeach</select></label>
<label class="field"><span>检验报告编号</span><input name="materials[{{ $i }}][report_no]" maxlength="250" value="{{ $row['report_no'] ?? '' }}"></label>
<label class="field"><span>报告存储路径（选填）</span><input name="materials[{{ $i }}][report_url]" maxlength="500" value="{{ $row['report_url'] ?? '' }}" placeholder="已取得的文件路径"></label>
<label class="field full"><span>批次或日期原文/来源凭证</span><input name="materials[{{ $i }}][batch_raw]" maxlength="250" value="{{ $row['batch_raw'] ?? '' }}"></label>
<label class="field full"><span>检验结论</span><input name="materials[{{ $i }}][quality_note]" maxlength="500" value="{{ $row['quality_note'] ?? '' }}"></label>
<label class="field full"><span>备注</span><textarea name="materials[{{ $i }}][remark]" maxlength="500">{{ $row['remark'] ?? '' }}</textarea></label>
</div></div>
