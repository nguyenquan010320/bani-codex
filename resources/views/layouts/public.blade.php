@php
    $profile = app(\App\Support\SiteProfile::class);
    $siteBrand ??= $profile->brand();
    $activeNav ??= '';
    $navUrls ??= [
        'home' => route('home'),
        'about' => $profile->hasAbout ? route('website.about') : null,
        'areas' => route('website.areas'),
        'catalogue' => route('catalogue.index'),
        'projects' => route('website.projects'),
        'posts' => route('website.posts'),
        'contact' => route('inquiries.contact'),
    ];
@endphp
<!DOCTYPE html>
<html lang="vi" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteBrand['name'])</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('brand/bani-group.jpg') }}">
    @include('partials.assets')
</head>
<body class="@yield('body-class')">
    <a class="skip-link" href="#main-content">Bỏ qua đến nội dung chính</a>
    <header class="site-header">
        <div class="container site-header__inner">
            <a href="{{ $navUrls['home'] }}" class="brand-mark" aria-label="{{ $siteBrand['name'] }} · Trang chủ">
                @hasSection('header-brand')
                    @yield('header-brand')
                @else
                    @include('partials.brand')
                @endif
            </a>
            <nav class="site-nav" aria-label="Điều hướng chính">
                @include('partials.public-nav', ['mobile' => false])
            </nav>
            <div class="site-header__actions">
                @hasSection('header-quote')
                    @yield('header-quote')
                @else
                    <a href="{{ $navUrls['quoteCta'] ?? $navUrls['catalogue'] }}" class="btn btn--gold btn--sm">Nhận báo giá</a>
                @endif
                <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav-drawer">
                    @yield('menu-toggle', 'Menu')
                </button>
            </div>
        </div>
        <nav id="mobile-nav-drawer" class="mobile-nav" aria-label="Điều hướng di động" hidden>
            <ul class="mobile-nav__list">
                @include('partials.public-nav', ['mobile' => true])
            </ul>
        </nav>
    </header>

    <main id="main-content" class="site-main">
        @yield('content')
    </main>

    @section('footer')
    <footer class="site-footer">
        <div class="container site-footer__inner">
            <strong>{{ $siteBrand['name'] }}</strong>
            <div class="site-footer__links">
                <a href="{{ $navUrls['catalogue'] }}" class="site-footer__link">Danh mục sản phẩm</a>
                <a href="{{ $navUrls['contact'] }}" class="site-footer__link">Liên hệ tư vấn</a>
                <a href="{{ route('staff.home') }}" class="site-footer__link">Cổng nhân viên</a>
            </div>
        </div>
    </footer>
    @show
</body>
</html>
