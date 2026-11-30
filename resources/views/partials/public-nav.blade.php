@php
    $items = $navItems ?? [
        'home' => 'Trang chủ',
        'about' => 'Giới thiệu',
        'areas' => 'Lĩnh vực',
        'catalogue' => 'Sản phẩm',
        'projects' => 'Dự án',
        'posts' => 'Tin tức',
        'contact' => 'Liên hệ',
    ];
    $navLinkClass ??= $mobile ? 'mobile-nav__link' : 'site-nav__link';
@endphp
@foreach($items as $key => $name)
    @if(!empty($navUrls[$key]))
        @if($mobile)<li>@endif
        <a href="{{ $navUrls[$key] }}" class="{{ $navLinkClass }}" @if($activeNav === $key) aria-current="page" @endif>{{ $name }}</a>
        @if($mobile)</li>@endif
    @endif
@endforeach
