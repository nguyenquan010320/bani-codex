<div>
    <label class="form-label" for="{{ $field }}">{{ $label }}</label>
    <input id="{{ $field }}" class="form-input" type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp"
        aria-describedby="{{ $field }}-hint @error($field) {{ $field }}-error @enderror" @error($field) aria-invalid="true" @enderror>
    @error($field) <p class="form-error" id="{{ $field }}-error">{{ $message }}</p> @enderror
    <p class="form-hint" id="{{ $field }}-hint">JPG, PNG hoặc WebP, tối đa 5 MB.</p>
</div>
