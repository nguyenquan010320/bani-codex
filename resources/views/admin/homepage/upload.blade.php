@php
    $inputId ??= $field;
    $errorKey ??= $field;
@endphp
<div>
    <label class="form-label" for="{{ $inputId }}">{{ $label }}</label>
    <input id="{{ $inputId }}" class="form-input" type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp"
        aria-describedby="{{ $inputId }}-hint @error($errorKey) {{ $inputId }}-error @enderror" @error($errorKey) aria-invalid="true" @enderror>
    @error($errorKey) <p class="form-error" id="{{ $inputId }}-error">{{ $message }}</p> @enderror
    <p class="form-hint" id="{{ $inputId }}-hint">JPG, PNG hoặc WebP, tối đa 5 MB.</p>
</div>
