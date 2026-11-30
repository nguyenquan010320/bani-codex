@php
    $items = [
        'home' => 'Trang chủ',
        'about' => 'Giới thiệu',
        'areas' => 'Lĩnh vực',
        'catalogue' => 'Sản phẩm',
        'projects' => 'Dự án',
        'posts' => 'Tin tức',
        'contact' => 'Liên hệ',
    ];
@endphp
@foreach($items as $key => $name)
    @if(!empty($navUrls[$key]))
        @if($mobile)<li>@endif
        <a href="{{ $navUrls[$key] }}" class="{{ $mobile ? 'mobile-nav__link' : 'site-nav__link' }}" @if($activeNav === $key) aria-current="page" @endif>{{ $name }}</a>
        @if($mobile)</li>@endif
    @endif
@endforeach
