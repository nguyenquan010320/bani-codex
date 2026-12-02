<form id="sua-banner" class="editor-form admin-home-editor" method="POST" enctype="multipart/form-data"
    action="{{ route('staff.website.home.banner') }}" aria-labelledby="{{ $headingId }}">
    @csrf
    @if(session('homepage_saved') === 'banner')
        <p class="alert alert--success admin-home-editor__save" role="status">Đã lưu banner.</p>
    @endif
    <div class="admin-home-editor__fields">
        @include('admin.settings-field', [
            'field' => 'banner_title', 'label' => 'Tiêu đề banner', 'max' => 120,
            'value' => $homeSettings->banner_title ?? \App\Models\HomePageSetting::BANNER_TITLE,
            'hint' => $homeSettings->banner_title === null ? 'Đang dùng tiêu đề mặc định.' : 'Để trống để dùng tiêu đề mặc định.',
        ])
        @include('admin.settings-field', [
            'field' => 'banner_description', 'label' => 'Mô tả banner', 'type' => 'textarea', 'max' => 500, 'rows' => 4,
            'value' => $homeSettings->banner_description ?? \App\Models\HomePageSetting::BANNER_DEFAULT_DESCRIPTION,
            'hint' => $homeSettings->banner_description === null ? 'Đang dùng mô tả mặc định.' : 'Để trống để dùng mô tả mặc định.',
        ])
        @isset($copy['banner'])
            <p class="form-hint">Để trống nhãn muốn dùng mặc định rồi lưu.</p>
            @include('admin.copy-fields', ['fields' => $copy['banner']])
        @endisset
    </div>
    <fieldset class="form-fieldset admin-home-editor__fields">
        <legend class="form-legend">Ảnh banner</legend>
        @if($homeSettings->bannerImage)
            @include('admin.homepage.current-image', ['block' => 'banner', 'image' => $homeSettings->bannerImage])
        @else
            <p class="form-hint">Đang dùng ảnh mặc định từ sản phẩm đã công bố khi có ảnh phù hợp. Bản local dùng ảnh minh họa khi thiếu ảnh.</p>
        @endif
        @include('admin.homepage.upload', ['field' => 'banner_image', 'label' => $homeSettings->bannerImage ? 'Tải ảnh banner thay thế' : 'Tải ảnh banner'])
        @include('admin.settings-field', [
            'field' => 'banner_image_alt', 'label' => 'Mô tả ảnh banner', 'max' => 255, 'value' => $homeSettings->banner_image_alt,
            'hint' => 'Mô tả ảnh tải lên cho người dùng trình đọc màn hình.',
        ])
        @if($homeSettings->bannerImage)
            <label class="editor-check">
                <input type="checkbox" name="remove_banner_image" value="1" @checked(old('remove_banner_image'))>
                <span>Gỡ ảnh đã tải và trở về ảnh mặc định</span>
            </label>
        @endif
    </fieldset>
    <div class="admin-home-editor__save"><button class="btn btn--gold">Lưu banner</button></div>
</form>
