@php
    $inputType = $type ?? 'text';
    $inputValue = old($field, $value ?? ($values[$field] ?? null));
    $inputValue = is_scalar($inputValue) ? $inputValue : null;
    $id = 'settings-'.$field;
    $description = trim(($errors->has($field) ? $id.'-error ' : '').(!empty($hint) ? $id.'-hint' : ''));
@endphp
<div class="settings-form__field">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    @if($inputType === 'textarea')
        <textarea id="{{ $id }}" class="form-textarea" name="{{ $inputName ?? $field }}" rows="{{ $rows ?? 2 }}" maxlength="{{ $max }}" @required($required ?? false)
            @isset($placeholder) placeholder="{{ $placeholder }}" @endisset
            @if($description) aria-describedby="{{ $description }}" @endif @error($field) aria-invalid="true" @enderror>{{ $inputValue }}</textarea>
    @else
        <input id="{{ $id }}" class="form-input" type="{{ $inputType }}" name="{{ $inputName ?? $field }}" value="{{ $inputValue }}"
            maxlength="{{ $max }}" @required($required ?? false)
            @isset($placeholder) placeholder="{{ $placeholder }}" @endisset
            @if($description) aria-describedby="{{ $description }}" @endif @error($field) aria-invalid="true" @enderror>
    @endif
    @error($field) <p class="form-error" id="{{ $id }}-error">{{ $message }}</p> @enderror
    @if(!empty($hint)) <p class="form-hint" id="{{ $id }}-hint">{{ $hint }}</p> @endif
    @if($inputValue === null && in_array($field, $clearedFields, true))
        <p class="form-hint">Đã gỡ giá trị khi lưu.</p>
    @endif
</div>
