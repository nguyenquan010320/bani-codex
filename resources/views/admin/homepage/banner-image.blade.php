@php
    $field = 'slides.'.$slot.'.'.$device;
    $id = 'banner-'.$slot.'-'.$device;
    $file = $variant['file'];
    $ratio = $device === 'desktop' ? '3,2:1' : '16:9';
@endphp
<div class="admin-banner-image admin-banner-image--{{ $device }}">
    <div class="admin-banner-image__preview">
        <img src="{{ $file ? route('staff.website.home.image', ['block' => 'banner', 'file' => $file->id]) : $variant['url'] }}"
            alt="Ảnh đang dùng cho {{ $label }}" loading="lazy">
    </div>
    <p class="form-hint">{{ $label }} · {{ $ratio }} · {{ $file?->original_name ?? 'Đang dùng ảnh mặc định' }}</p>
    @include('admin.homepage.upload', [
        'field' => "slides[$slot][$device]", 'inputId' => $id, 'errorKey' => $field, 'label' => "Tải ảnh $label",
    ])
    @if($file)
        <label class="editor-check">
            <input type="checkbox" name="slides[{{ $slot }}][remove_{{ $device }}]" value="1"
                @checked(old('slides.'.$slot.'.remove_'.$device))>
            Dùng lại ảnh mặc định cho {{ $label }}
        </label>
    @endif
</div>
