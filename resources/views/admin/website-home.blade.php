@extends('layouts.admin')
@section('title', 'Trang chủ · Quản trị Bani Group')

@section('content')
@php
    $website = $staffNavigation['Nội dung website'];
    $settings = isset($website['contact']);
    $blocks = [
        [
            'title' => 'Banner đầu trang',
            'publicUrl' => route('home'),
            'source' => 'Cập nhật tiêu đề, mô tả và ảnh hiển thị ở đầu trang.',
            'form' => 'banner',
            'pending' => 'Bố cục của banner được quản lý trong mã nguồn.',
            'links' => ['Ảnh bìa sản phẩm' => $website['products']['url']],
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
            'title' => 'Sản phẩm bê tông khí chưng áp',
            'anchor' => 'san-pham',
            'source' => 'Chọn tối đa ba sản phẩm đã công bố thuộc nhóm đang hiển thị.',
            'featuredKey' => 'san-pham',
            'copyKey' => 'san-pham',
            'links' => ['Sản phẩm' => $website['products']['url']],
        ],
        [
            'title' => 'Hệ sinh thái Bani Group',
            'anchor' => 'linh-vuc',
            'source' => 'Tự lấy các lĩnh vực đã công bố. Bê tông khí chưng áp được đặt ở vị trí chủ đạo.',
            'pending' => 'Biểu tượng các lĩnh vực được quản lý trong mã nguồn.',
            'copyKey' => 'linh-vuc',
            'links' => ['Lĩnh vực' => $website['areas']['url']],
        ],
        [
            'title' => 'Dự án tiêu biểu',
            'anchor' => 'du-an',
            'source' => 'Trang chủ hiển thị một thẻ cho mỗi mục trong menu Lĩnh vực, kể cả khi chưa có dự án công bố.',
            'featuredKey' => 'du-an',
            'copyKey' => 'du-an',
            'links' => ['Dự án' => $website['projects']['url']],
        ],
        [
            'title' => 'Tin tức & Tài liệu kỹ thuật',
            'publicUrl' => $website['posts']['public'],
            'source' => 'Chọn tối đa ba bài đã công bố cho khối Tin tức trên trang chủ desktop.',
            'featuredKey' => 'tin-tuc',
            'copyKey' => 'tin-tuc',
            'desktopAnchor' => 'tin-tuc',
            'links' => ['Tin tức' => $website['posts']['url']],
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
            'source' => 'Chỉ lấy đơn vị đang bật hiển thị theo thứ tự đã lưu.',
            'links' => $settings ? ['Công ty thành viên' => $website['members']['url']] : [],
            'members' => true,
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
                <p class="admin-page-head__sub">Tìm khối bạn muốn cập nhật theo thứ tự trên website.</p>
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
        <ul class="card admin-home-blocks" aria-label="Các khối trên trang chủ">
            @foreach($blocks as $block)
                <li class="admin-home-block" aria-labelledby="home-block-{{ $loop->index }}">
                    <div>
                        <h2 id="home-block-{{ $loop->index }}">{{ $block['title'] }}</h2>
                        <p>{{ $block['source'] }}</p>
                        @isset($block['pending'])<p>{{ $block['pending'] }}</p>@endisset
                    </div>
                    <div class="admin-home-block__actions">
                        @foreach($block['links'] as $label => $url)
                            <a href="{{ $url }}">Chỉnh sửa {{ $label }}</a>
                        @endforeach
                        @if($block['links'] === [])
                            <span>Quản trị viên cập nhật mục này.</span>
                        @endif
                        @if($block['members'] ?? false)
                            @if($settings)
                                @include('admin.members.website-link')
                            @else
                                <a href="{{ rtrim(route('home'), '/') }}/#cong-ty-thanh-vien" target="_blank" rel="noopener">Xem trên website</a>
                            @endif
                        @else
                            <a href="{{ $block['publicUrl'] ?? rtrim(route('home'), '/').'/#'.$block['anchor'] }}" target="_blank" rel="noopener"
                                aria-label="Xem trên website: {{ $block['title'] }} (mở tab mới)">Xem trên website</a>
                        @endif
                        @isset($block['desktopAnchor'])
                            <a href="{{ rtrim(route('home'), '/') }}/#{{ $block['desktopAnchor'] }}" target="_blank" rel="noopener">Xem khối trên trang chủ desktop</a>
                        @endisset
                    </div>
                    @if($homeSettings && isset($block['form']))
                        @include('admin.homepage.'.$block['form'], ['clearedFields' => [], 'headingId' => 'home-block-'.$loop->index])
                    @endif
                    @isset($block['featuredKey'])
                        @if(isset($featured[$block['featuredKey']]))
                            @include('admin.homepage.featured', $featured[$block['featuredKey']] + ['headingId' => 'home-block-'.$loop->index])
                        @else
                            <p>Cần cập nhật cơ sở dữ liệu để lưu thứ tự. Trang chủ đang chọn mục tự động.</p>
                        @endif
                    @endisset
                    @if(isset($block['copyKey'], $copy[$block['copyKey']]))
                        @include('admin.homepage.copy', ['blockKey' => $block['copyKey'], 'blockTitle' => $block['title'], 'fields' => $copy[$block['copyKey']]])
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endsection
