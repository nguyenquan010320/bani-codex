@extends('layouts.admin')
@section('title', 'Cấu hình website · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head"><h1 class="admin-page-head__title">Cấu hình website</h1></div>
        <nav class="admin-settings-links" aria-label="Các nhóm cấu hình">
            <a href="#thong-tin-doanh-nghiep">Thông tin doanh nghiệp</a>
            <a href="#lien-he-cong-khai">Liên hệ công khai</a>
            <a href="#ban-do-va-mang-xa-hoi">Bản đồ và mạng xã hội</a>
            <a href="#chu-chan-trang">Slogan và nhãn chân trang</a>
            <a href="#thong-bao-noi-bo">Thông báo nội bộ</a>
            <a href="{{ route('inquiries.contact') }}" target="_blank" rel="noopener">Xem Liên hệ trên website</a>
        </nav>
        @include('partials.staff-feedback')
        @unless($canSave)
            <p class="alert" role="status">Cần cập nhật cơ sở dữ liệu để lưu cấu hình trên bản cài này.</p>
        @endunless
        <form action="{{ route('staff.settings.update', $settingsGroup ? ['nhom' => $settingsGroup] : []) }}" method="POST" enctype="multipart/form-data" class="card editor-form settings-form" novalidate>
            @csrf
            <p>Xóa nội dung của một trường liên hệ tùy chọn rồi lưu để gỡ giá trị đang dùng, kể cả giá trị mặc định.</p>

            <fieldset id="thong-tin-doanh-nghiep" class="form-fieldset">
                <legend class="form-legend">Thông tin doanh nghiệp</legend>
                <div class="settings-form__grid">
                    @include('admin.settings-field', ['field' => 'brand_name', 'label' => 'Tên thương hiệu', 'value' => $siteBrand['name'], 'max' => 150, 'required' => true])
                    @include('admin.settings-field', ['field' => 'company_name', 'label' => 'Tên pháp lý', 'max' => 255])
                </div>
                <div class="settings-form__logo">
                    @if($siteBrand['logoUrl'])
                        <img class="brand-full" src="{{ $siteBrand['logoUrl'] }}" alt="Logo {{ $siteBrand['name'] }}" width="168" height="112">
                    @endif
                    <div>
                        <label class="form-label" for="settings-logo">Tệp logo</label>
                        <input id="settings-logo" class="form-input" name="logo" type="file" accept="image/jpeg,image/png,image/webp"
                            @error('logo') aria-invalid="true" aria-describedby="settings-logo-error" @enderror>
                        @error('logo') <p class="form-error" id="settings-logo-error">{{ $message }}</p> @enderror
                        @if($siteBrand['logoUrl'])
                            <label class="editor-check"><input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))> Gỡ logo đang dùng</label>
                        @endif
                    </div>
                </div>
                @include('admin.settings-field', ['field' => 'address', 'label' => 'Địa chỉ', 'type' => 'textarea', 'max' => 2000])
            </fieldset>

            <fieldset id="ban-do-va-mang-xa-hoi" class="form-fieldset">
                <legend class="form-legend">Bản đồ và mạng xã hội</legend>
                @include('admin.settings-field', ['field' => 'maps_url', 'label' => 'Link mở Google Maps', 'type' => 'url', 'max' => 4096])
                @php($mapLink = \App\Support\SiteProfile::contactUrl('maps_url', old('maps_url', $values['maps_url'])))
                <div>
                    <a class="btn btn--outline btn--sm" id="settings-maps-check" @if($mapLink) href="{{ $mapLink }}" @else hidden @endif
                        target="_blank" rel="noopener">Mở Google Maps để đối chiếu</a>
                </div>
                @include('admin.settings-field', ['field' => 'maps_embed_url', 'label' => 'URL bản đồ nhúng', 'type' => 'url', 'max' => 4096,
                    'hint' => 'Trong Google Maps, chọn Chia sẻ rồi Nhúng bản đồ. Chỉ dán URL trong thuộc tính src. Khung nhúng hiển thị cùng link mở Maps.'])
                <p class="form-hint">Hãy đối chiếu điểm ghim với địa chỉ doanh nghiệp ở trên. Kiểm tra định dạng URL chỉ xác nhận loại liên kết.</p>
                <label class="editor-check">
                    <input type="checkbox" name="maps_confirmed" value="1" @checked(old('maps_confirmed'))
                        @error('maps_confirmed') aria-invalid="true" aria-describedby="settings-maps-confirmed-error" @enderror>
                    Tôi đã đối chiếu vị trí trên Maps với địa chỉ.
                </label>
                @error('maps_confirmed') <p class="form-error" id="settings-maps-confirmed-error">{{ $message }}</p> @enderror
                <label class="editor-check"><input type="checkbox" name="remove_maps" value="1" @checked(old('remove_maps'))> Gỡ cả link mở và bản đồ nhúng khi lưu</label>

                <div class="settings-form__grid">
                    @include('admin.settings-field', ['field' => 'facebook_url', 'label' => 'URL fanpage Facebook', 'type' => 'url', 'max' => 4096])
                    @include('admin.settings-field', ['field' => 'facebook_name', 'label' => 'Tên fanpage', 'max' => 150])
                    @include('admin.settings-field', ['field' => 'zalo_url', 'label' => 'URL Zalo', 'type' => 'url', 'max' => 4096])
                    @include('admin.settings-field', ['field' => 'messenger_url', 'label' => 'URL Messenger', 'type' => 'url', 'max' => 4096])
                </div>
            </fieldset>

            <fieldset id="lien-he-cong-khai" class="form-fieldset">
                <legend class="form-legend">Liên hệ công khai</legend>
                <div class="settings-form__grid">
                    @include('admin.settings-field', ['field' => 'public_phone', 'label' => 'Hotline 1', 'type' => 'tel', 'max' => 32])
                    @include('admin.settings-field', ['field' => 'second_phone', 'label' => 'Hotline 2', 'type' => 'tel', 'max' => 32])
                </div>
                @include('admin.settings-field', ['field' => 'public_email', 'label' => 'Email công khai', 'type' => 'email', 'max' => 254])
            </fieldset>

            <fieldset id="chu-chan-trang" class="form-fieldset">
                <legend class="form-legend">Slogan và nhãn chân trang</legend>
                <p class="form-hint">Để trống ô muốn dùng mặc định rồi lưu. Số điện thoại, địa chỉ email và đích liên kết lấy từ cấu hình dùng chung.</p>
                <div class="settings-form__grid">
                    @include('admin.copy-fields', ['fields' => $footerCopy])
                </div>
            </fieldset>

            <fieldset id="thong-bao-noi-bo" class="form-fieldset">
                <legend class="form-legend">Thông báo nội bộ</legend>
                @include('admin.settings-field', ['field' => 'inquiry_mail_to', 'label' => 'Email nhận yêu cầu tư vấn và báo giá', 'type' => 'email', 'max' => 254,
                    'hint' => 'Chỉ hiển thị trong quản trị. Dùng cho thông báo yêu cầu mới và các lần nhân viên bấm gửi lại.'])
            </fieldset>

            <div><button class="btn btn--gold" @disabled(!$canSave)>Lưu cấu hình</button></div>
        </form>
    </div>
</section>
<script>
    (() => {
        const input = document.getElementById('settings-maps_url');
        const link = document.getElementById('settings-maps-check');
        const hosts = @json(\App\Support\SiteProfile::MAP_LINK_HOSTS);
        input.addEventListener('input', () => {
            let url;
            try {
                url = new URL(input.value.trim());
            } catch {
                // Incomplete input has no preview link.
            }
            const valid = url?.protocol === 'https:' && !url.username && !url.password && !url.port
                && hosts.includes(url.hostname) && url.pathname !== '/'
                && !/^\/maps\/embed(?:\/|$)/.test(url.pathname)
                && (!['www.google.com', 'goo.gl'].includes(url.hostname) || /^\/maps(?:\/|$)/.test(url.pathname));
            if (valid) link.href = url.href;
            else link.removeAttribute('href');
            link.hidden = !valid;
        });
    })();
</script>
@endsection
