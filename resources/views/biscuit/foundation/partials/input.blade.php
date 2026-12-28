<label class="field">
    <span>{{ $label }} @if($required ?? false)<span class="required">*</span>@endif</span>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $inputType ?? 'text' }}" value="{{ in_array($name,['piece_weight_g','unit_price'],true)?\App\Support\Biscuit\NumberDisplay::input(old($name,$value ?? '')):old($name,$value ?? '') }}" @if($required ?? false)required @endif @if($readonly ?? false)readonly @endif @if(isset($maxLength))maxlength="{{ $maxLength }}" @endif @if(isset($min))min="{{ $min }}" @endif @if(isset($max))max="{{ $max }}" @endif @if(isset($step))step="{{ $step }}" @endif @if(isset($placeholder))placeholder="{{ $placeholder }}" @endif>
    @error($name)<span class="field-error">{{ $message }}</span>@enderror
    @if(isset($hint))<small class="muted">{{ $hint }}</small>@endif
</label>
