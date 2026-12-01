<div class="form-grid form-grid--2">
    <div class="form-group">
        <label for="field-contact" class="form-label">
            Số điện thoại hoặc Email <span class="form-required" aria-hidden="true">*</span>
        </label>
        <input id="field-contact" name="contact" type="text" class="form-input" maxlength="254"
            autocapitalize="none" spellcheck="false" required
            value="{{ $old['contact'] ?? $old['phone'] ?? $old['email'] ?? '' }}"
            placeholder="Số điện thoại hoặc email công việc"
            @isset($fieldErrors['contact']) aria-invalid="true" aria-describedby="error-contact" @endisset>
        @isset($fieldErrors['contact'])
            <p id="error-contact" class="form-error">{{ $fieldErrors['contact'] }}</p>
        @endisset
    </div>
    <div class="form-group">
        <label for="field-quantity" class="form-label">Số lượng dự kiến (nếu có)</label>
        <input id="field-quantity" name="quantity" type="text" class="form-input" maxlength="120"
            value="{{ $old['quantity'] ?? '' }}" placeholder="Ví dụ: 120 m²"
            @isset($fieldErrors['quantity']) aria-invalid="true" aria-describedby="error-quantity" @endisset>
        @isset($fieldErrors['quantity'])
            <p id="error-quantity" class="form-error">{{ $fieldErrors['quantity'] }}</p>
        @endisset
    </div>
</div>
