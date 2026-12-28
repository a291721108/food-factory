<div class="ledger-repeat" data-repeat-row>
    <div class="ledger-zone-grid">
        <label class="field">温区名称<input name="zones[{{ $i }}][name]" placeholder="例如温区1" value="{{ is_scalar($z['name']??null)?$z['name']:'' }}"></label>
        <label class="field">上火（℃）<input type="number" step=".01" name="zones[{{ $i }}][upper_c]" value="{{ \App\Support\Biscuit\NumberDisplay::input($z['upper_c']??null) }}"></label>
        <label class="field">下火（℃）<input type="number" step=".01" name="zones[{{ $i }}][lower_c]" value="{{ \App\Support\Biscuit\NumberDisplay::input($z['lower_c']??null) }}"></label>
        <button type="button" class="btn" data-remove>移除</button>
    </div>
</div>
