@extends('layouts.public')

@php
    $navItems = [
        'about' => 'Giới thiệu',
        'catalogue' => 'Sản phẩm',
        'areas' => 'Lĩnh vực',
        'projects' => 'Dự án',
        'posts' => 'Tin tức',
        'contact' => 'Liên hệ',
    ];
    $navUrls['about'] ??= route('home').'#gioi-thieu';
@endphp

@if($siteBrand['logoUrl'])
    @section('header-brand')
        <img class="home-logo" src="{{ $siteBrand['logoUrl'] }}" width="90" height="56" alt="">
    @endsection
@endif

@section('menu-toggle')
    <span class="sr-only">Mở menu điều hướng</span>
    <span class="home-icon home-menu-icon" aria-hidden="true">menu</span>
@endsection

@section('footer')
<footer class="site-footer home-footer">
    <div class="container site-footer__inner">
        <a class="home-footer__brand" href="{{ $navUrls['home'] }}">
            @if($siteBrand['logoUrl'])
                <img class="home-logo" src="{{ $siteBrand['logoUrl'] }}" width="90" height="56" alt="">
            @endif
            <span>
                <strong><span>{{ $siteBrand['name'] }}</span> · banigroup.vn</strong>
                <small>Kiến tạo không gian, nâng tầm giá trị</small>
            </span>
        </a>
        @hasSection('branded-footer-nav')
            <nav class="home-footer__links" aria-label="Điều hướng chân trang">
                @include('partials.public-nav', ['mobile' => false, 'navLinkClass' => 'home-footer__link'])
            </nav>
        @endif
    </div>
</footer>
@endsection
