<div class="prod-evidence" data-static-evidence>
<div class="prod-inline">
<label class="field">{{ $label }}时间（可空）<input name="evidence[{{ $key }}][measured_time]" type="time" value="{{ old('evidence.'.$key.'.measured_time') }}"></label>
<label class="field">{{ $label }}照片<input name="evidence[{{ $key }}][photos][]" type="file" multiple accept=".jpg,.jpeg,.png,.webp"></label>
</div>
<input type="hidden" name="evidence[{{ $key }}][photo_count]" value="0" data-photo-count>
<div class="prod-photo-preview" data-preview></div>
<label class="field">未拍摄原因（有照片可不填）<input maxlength="500" name="evidence[{{ $key }}][photo_reason]" value="{{ old('evidence.'.$key.'.photo_reason') }}" placeholder="如现场未拍摄，按实际说明"></label>
</div>
