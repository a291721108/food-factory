<div class="ledger-repeat" data-repeat-row>
    <div class="ledger-section-head"><h3>读数项</h3>@unless($locked)<button type="button" class="btn" data-remove>移除</button>@endunless</div>
    <div class="form-grid">
        <label class="field">读数项名称 <span class="required">*</span><input name="meters[{{ $i }}][meter_no]" required placeholder="电表编号或读数1、读数2" value="{{ is_scalar($m['meter_no']??null)?$m['meter_no']:'' }}"></label>
        <label class="field">表显单位<input name="meters[{{ $i }}][reading_unit]" placeholder="原表单位，未知留空" value="{{ is_scalar($m['reading_unit']??null)?$m['reading_unit']:'' }}"></label>
        <label class="field">开始抄表时间<input name="meters[{{ $i }}][start_at]" type="datetime-local" value="{{ is_scalar($m['start_at']??null)?$m['start_at']:'' }}"></label>
        <label class="field">结束抄表时间<input name="meters[{{ $i }}][end_at]" type="datetime-local" value="{{ is_scalar($m['end_at']??null)?$m['end_at']:'' }}"></label>
        <label class="field">开始读数<input data-start name="meters[{{ $i }}][start_reading]" type="number" min="0" step=".001" value="{{ \App\Support\Biscuit\NumberDisplay::input($m['start_reading']??null) }}"></label>
        <label class="field">结束读数<input data-end name="meters[{{ $i }}][end_reading]" type="number" min="0" step=".001" value="{{ \App\Support\Biscuit\NumberDisplay::input($m['end_reading']??null) }}"></label>
        <label class="field">确认读数可比较<select name="meters[{{ $i }}][comparable]" data-comparable><option value="0" @selected((string)($m['comparable']??0)==='0')>否 / 暂不确认</option><option value="1" @selected((string)($m['comparable']??0)==='1')>是</option></select></label>
        <div class="field">表显差值（预览）<output class="field-display" data-difference>—</output></div>
    </div>
</div>
