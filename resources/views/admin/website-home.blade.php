@extends('layouts.admin')
@section('title', 'Trang chủ · Quản trị Bani Group')

@section('content')
@php
    $website = $staffNavigation['Nội dung website'];
    $settings = isset($website['contact']);
    $blocks = [
        [
            'title' => 'Banner đầu trang',
            'key' => 'banner',
            'publicUrl' => route('home'),
            'source' => 'Quản lý ảnh desktop, ảnh mobile, mô tả ảnh và thứ tự của ba slide.',
            'form' => 'banner',
            'links' => [],
        ],
        [
            'title' => 'Về chúng tôi',
            'anchor' => 'gioi-thieu',
            'source' => 'Đoạn tóm tắt lấy từ bài Giới thiệu đã xuất bản. Chọn logo, ảnh hoặc video cho cột bên phải.',
            'form' => 'about',
            'links' => ['Giới thiệu' => $website['about']['url']] + ($settings
                ? ['Logo' => \App\Support\StaffNavigation::settingsUrl('doanh-nghiep')] : []),
        ],
        [
            'title' => 'Lĩnh vực kinh doanh',
            'anchor' => 'linh-vuc',
            'source' => 'Lấy tên và thứ tự từ danh sách lĩnh vực dùng cho menu. Ảnh ưu tiên lấy từ ảnh đại diện của lĩnh vực.',
            'copyKey' => 'linh-vuc',
            'links' => ['Lĩnh vực' => $website['areas']['url']],
        ],
        [
            'title' => 'Ba lợi ích',
            'anchor' => 'loi-ich',
            'source' => 'Chỉnh phần giới thiệu, ảnh, nội dung và thứ tự của ba thẻ lợi ích.',
            'form' => 'benefits',
            'links' => [],
        ],
        [
            'title' => 'Dự án tiêu biểu',
            'anchor' => 'du-an',
            'source' => 'Trang chủ hiển thị tối đa tám dự án đã công bố. Dự án được chọn nổi bật xuất hiện trước theo thứ tự đã lưu.',
            'featuredKey' => 'du-an',
            'copyKey' => 'du-an',
            'links' => ['Dự án' => $website['projects']['url']],
        ],
        [
            'title' => 'Sản phẩm nổi bật',
            'anchor' => 'san-pham',
            'source' => 'Chọn tối đa ba sản phẩm đã công bố thuộc nhóm đang hiển thị.',
            'featuredKey' => 'san-pham',
            'copyKey' => 'san-pham',
            'links' => ['Sản phẩm' => $website['products']['url']],
        ],
        [
            'title' => 'Khách hàng nói về chúng tôi',
            'anchor' => 'khach-hang',
            'source' => 'Trang chủ hiển thị tối đa ba phản hồi đã công bố theo thứ tự đã lưu.',
            'form' => 'testimonials',
            'links' => [],
        ],
        [
            'title' => 'Tin tức nổi bật',
            'publicUrl' => $website['posts']['public'],
            'source' => 'Chọn tối đa bốn bài đã công bố cho khối Tin tức trên trang chủ.',
            'featuredKey' => 'tin-tuc',
            'copyKey' => 'tin-tuc',
            'homeAnchor' => 'tin-tuc',
            'links' => ['Tin tức' => $website['posts']['url']],
        ],
        [
            'title' => 'Tuyển dụng',
            'anchor' => 'tuyen-dung',
            'source' => 'Viết, cập nhật và xuất bản các bài tuyển dụng hiển thị cạnh Tin tức.',
            'links' => ['Tuyển dụng' => $website['recruitment']['url']],
        ],
        [
            'title' => 'Liên hệ tư vấn báo giá',
            'anchor' => 'lien-he',
            'source' => 'Email lấy từ Liên hệ công khai. Nút Nhận báo giá mở trang Liên hệ.',
            'copyKey' => 'lien-he',
            'links' => $settings ? ['Email công khai' => $website['contact']['url']] : [],
        ],
        [
            'title' => 'Công ty thành viên',
            'source' => 'Chỉ lấy công ty thành viên đang bật hiển thị theo thứ tự đã lưu.',
            'links' => $settings ? ['Công ty thành viên' => $website['companies']['url']] : [],
            'directory' => \App\Support\CompanyDirectory::Members,
        ],
        [
            'title' => 'Đối tác chiến lược',
            'source' => 'Chỉ lấy đơn vị đang bật hiển thị theo thứ tự đã lưu.',
            'links' => $settings ? ['Đối tác chiến lược' => $website['members']['url']] : [],
            'directory' => \App\Support\CompanyDirectory::Partners,
            'copyKey' => 'cong-ty-thanh-vien',
        ],
        [
            'title' => 'Chân trang',
            'anchor' => 'chan-trang',
            'source' => 'Tên công ty, logo, địa chỉ, hotline, email, Maps và fanpage dùng chung Cấu hình website.',
            'pending' => 'Bố cục và tiêu đề các nhóm ở chân trang được quản lý trong mã nguồn.',
            'links' => $settings ? [
                'slogan và nhãn liên kết' => \App\Support\StaffNavigation::settingsUrl('chan-trang'),
                'Thông tin doanh nghiệp' => \App\Support\StaffNavigation::settingsUrl('doanh-nghiep'),
                'Hotline và email công khai' => $website['contact']['url'],
                'Maps và mạng xã hội' => \App\Support\StaffNavigation::settingsUrl('ban-do'),
            ] : [],
        ],
    ];
@endphp
<section class="page-section">
    <div class="container">
        <div class="admin-page-head">
            <div>
                <h1 class="admin-page-head__title">Trang chủ</h1>
                <p class="admin-page-head__sub">Chọn một khối để mở phần chỉnh sửa.</p>
            </div>
            <a class="btn btn--outline" href="{{ route('home') }}" target="_blank" rel="noopener">Xem trên website</a>
        </div>
        @include('partials.staff-feedback')
        @unless($homeSettings)
            <p class="alert" role="status">Đang dùng nội dung mặc định. Cần cập nhật cơ sở dữ liệu để mở chức năng lưu hai khối đầu trang.</p>
        @endunless
        @if($homeSettings && $copy === [])
            <p class="alert" role="status">Cần cập nhật cơ sở dữ liệu để chỉnh tiêu đề khối và nhãn nút trên trang chủ.</p>
        @endif
        <ul class="admin-home-blocks" aria-label="Các khối trên trang chủ" data-home-blocks>
            @foreach($blocks as $block)
                @php
                    $key = $block['key'] ?? $block['anchor'] ?? $block['homeAnchor'] ?? $block['directory']->value;
                    $sectionId = 'khoi-'.$key;
                    $headingId = $sectionId.'-title';
                    $panelId = $sectionId.'-noi-dung';
                @endphp
                <li id="{{ $sectionId }}" class="admin-home-block" data-home-block>
                    <div class="admin-home-block__head">
                        <h2>
                            <button class="admin-home-block__toggle" type="button" aria-expanded="true"
                                aria-controls="{{ $panelId }}" aria-describedby="{{ $sectionId }}-mo-ta" data-home-block-toggle disabled>
                                <span id="{{ $headingId }}">{{ $block['title'] }}</span>
                                <span class="admin-home-block__chevron" aria-hidden="true"></span>
                            </button>
                        </h2>
                        <p id="{{ $sectionId }}-mo-ta">{{ $block['source'] }}</p>
                    </div>
                    <div id="{{ $panelId }}" class="admin-home-block__panel" data-home-block-panel>
                        <div class="admin-home-block__clip">
                            @include('admin.homepage.block', ['block' => $block, 'headingId' => $headingId])
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endsection
