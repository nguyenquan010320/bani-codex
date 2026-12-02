@php($mode = old('about_mode', $homeSettings->about_mode))
<form id="sua-ve-chung-toi" class="editor-form admin-home-editor" method="POST" enctype="multipart/form-data"
    action="{{ route('staff.website.home.about') }}" aria-labelledby="{{ $headingId }}" data-home-about-form>
    @csrf
    @if(session('homepage_saved') === 've-chung-toi')
        <p class="alert alert--success admin-home-editor__save" role="status">Đã lưu khối Về chúng tôi.</p>
    @endif
    <div class="admin-home-editor__fields">
        @isset($copy['gioi-thieu'])
            <p class="form-hint">Để trống ô muốn dùng mặc định rồi lưu. Đoạn tóm tắt lấy từ bài Giới thiệu.</p>
            @include('admin.copy-fields', ['fields' => $copy['gioi-thieu']])
        @endisset
        <label class="form-label" for="home-about-mode">Hiển thị bên phải</label>
        <select id="home-about-mode" class="form-select" name="about_mode" data-home-about-mode
            @error('about_mode') aria-invalid="true" aria-describedby="home-about-mode-error" @enderror>
            <option value="logo" @selected($mode === 'logo')>Logo mặc định</option>
            <option value="image" @selected($mode === 'image')>Ảnh tải lên</option>
            <option value="youtube" @selected($mode === 'youtube')>Video YouTube</option>
        </select>
        @error('about_mode') <p class="form-error" id="home-about-mode-error">{{ $message }}</p> @enderror
        @if($homeSettings->about_mode === 'logo')
            <p class="form-hint">{{ $siteBrand['logoUrl'] ? 'Đang dùng logo mặc định từ Cấu hình website.' : 'Chưa có logo trong Cấu hình website.' }}</p>
        @endif
        <p class="form-hint">Ảnh và đường dẫn video đã lưu có thể dùng lại khi đổi cách hiển thị.</p>
    </div>
    <div class="admin-home-editor__fields">
        <fieldset class="form-fieldset admin-home-editor__fields" data-home-about-option="image">
            <legend class="form-legend">Ảnh giới thiệu</legend>
            @if($homeSettings->aboutImage)
                @include('admin.homepage.current-image', ['block' => 'about', 'image' => $homeSettings->aboutImage])
            @endif
            @include('admin.homepage.upload', ['field' => 'about_image', 'label' => $homeSettings->aboutImage ? 'Tải ảnh giới thiệu thay thế' : 'Tải ảnh giới thiệu'])
            @include('admin.settings-field', [
                'field' => 'about_image_alt', 'label' => 'Mô tả ảnh giới thiệu', 'max' => 255,
                'value' => $homeSettings->about_image_alt,
            ])
        </fieldset>
        <fieldset class="form-fieldset admin-home-editor__fields" data-home-about-option="youtube">
            <legend class="form-legend">Video giới thiệu</legend>
            @include('admin.settings-field', [
                'field' => 'about_video_url', 'label' => 'URL video YouTube', 'type' => 'url', 'max' => 2048,
                'value' => $homeSettings->about_video_id ? \App\Support\YouTubeVideo::watch($homeSettings->about_video_id) : null,
                'placeholder' => 'https://www.youtube.com/watch?v=…',
                'hint' => 'Dùng liên kết chia sẻ của video. Hệ thống tự tạo bản nhúng.',
            ])
        </fieldset>
    </div>
    <div class="admin-home-editor__save"><button class="btn btn--gold">Lưu khối Về chúng tôi</button></div>
</form>
