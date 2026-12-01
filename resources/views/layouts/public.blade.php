@php
    $profile ??= app(\App\Support\SiteProfile::class);
    $siteBrand ??= $profile->brand();
    $activeNav ??= '';
    $navUrls ??= $profile->navigation();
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
<body class="public-layout @yield('body-class')">
    <a class="skip-link" href="#main-content">Bỏ qua đến nội dung chính</a>
    <header class="site-header">
        <div class="container site-header__inner">
            <a href="{{ $navUrls['home'] }}" class="brand-mark" aria-label="{{ $siteBrand['name'] }} · Trang chủ">
                @if($siteBrand['logoUrl'])
                    <img class="home-logo" src="{{ $siteBrand['logoUrl'] }}" width="90" height="56" alt="">
                @else
                    <span class="brand-mark__name">{{ $siteBrand['name'] }}</span>
                @endif
            </a>
            <nav class="site-nav" aria-label="Điều hướng chính">
                @include('partials.public-nav', ['mobile' => false])
            </nav>
            <div class="site-header__actions">
                @hasSection('header-quote')
                    @yield('header-quote')
                @else
                    <a href="{{ $headerQuoteUrl ?? $navUrls['contact'] }}" class="btn btn--gold btn--sm">Nhận báo giá</a>
                @endif
                <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav-drawer">
                    <span class="sr-only">Mở menu điều hướng</span>
                    <span class="home-icon home-menu-icon" aria-hidden="true">menu</span>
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
            @if(request()->routeIs('home'))
                <nav class="home-footer__links" aria-label="Điều hướng chân trang">
                    @include('partials.public-nav', ['mobile' => false, 'navLinkClass' => 'home-footer__link'])
                </nav>
            @endif
        </div>
    </footer>
</body>
</html>
