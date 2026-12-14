@php
    $key = $entry?->id ?? 'new';
    $errorPrefix = 'feedback.'.$key;
    $namePrefix = 'feedback['.$key.']';
@endphp
<details class="admin-testimonial-fields" @if($errors->has($errorPrefix.'.*') || old($errorPrefix.'.name') !== null) open @endif>
    <summary>{{ $entry ? 'Chỉnh sửa phản hồi' : 'Thêm phản hồi' }}</summary>
    <form class="editor-form admin-home-editor" method="POST" enctype="multipart/form-data"
        action="{{ route('staff.website.home.testimonial', ['testimonial' => $entry?->id]) }}"
        aria-label="{{ $entry ? 'Sửa phản hồi của '.$entry->name : 'Thêm phản hồi' }}">
        @csrf
        <div class="admin-home-editor__save">
            @include('admin.settings-field', [
                'field' => $errorPrefix.'.quote', 'inputName' => $namePrefix.'[quote]', 'type' => 'textarea',
                'label' => 'Trích dẫn', 'value' => $entry?->quote, 'max' => 1500, 'rows' => 4, 'required' => true,
            ])
        </div>
        @include('admin.settings-field', [
            'field' => $errorPrefix.'.name', 'inputName' => $namePrefix.'[name]',
            'label' => 'Tên người nhận xét', 'value' => $entry?->name, 'max' => 120, 'required' => true,
        ])
        @include('admin.settings-field', [
            'field' => $errorPrefix.'.role', 'inputName' => $namePrefix.'[role]',
            'label' => 'Chức danh hoặc đơn vị (tùy chọn)', 'value' => $entry?->role, 'max' => 160,
        ])
        @include('admin.homepage.upload', [
            'field' => $namePrefix.'[avatar]', 'inputId' => 'feedback-avatar-'.$key,
            'errorKey' => $errorPrefix.'.avatar', 'label' => 'Ảnh đại diện (tùy chọn)',
        ])
        @if($entry?->avatar_id)
            <div class="admin-home-editor__fields">
                <div class="admin-home-editor__image">
                    <img src="{{ route('staff.website.home.image', ['block' => 'testimonial', 'file' => $entry->avatar_id]) }}"
                        alt="" width="120" height="76" loading="lazy">
                    <span>Ảnh đại diện đang dùng</span>
                </div>
                <label class="editor-check">
                    <input type="checkbox" name="{{ $namePrefix }}[remove_avatar]" value="1"
                        @checked(old($errorPrefix.'.remove_avatar'))>
                    Gỡ ảnh đại diện
                </label>
            </div>
        @endif
        <div class="admin-home-editor__save"><button class="btn btn--gold">{{ $entry ? 'Lưu phản hồi' : 'Lưu phản hồi mới' }}</button></div>
    </form>
</details>
