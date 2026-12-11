@php
    $profile ??= app(\App\Support\SiteProfile::class);
    $siteBrand ??= $profile->brand();
    $contactInfo ??= $profile->contact();
    $footerCopy ??= $profile->footerCopy();
    $activeNav ??= '';
    $navUrls ??= $profile->navigation();
    $publicMenu = $profile->publicMenu($defaultMenuAreaLinks ?? null);
    $loadingLogo = $siteBrand['logoUrl'] ?? asset(\App\Support\SiteProfile::BUNDLED_LOGO);
@endphp
<!DOCTYPE html>
<html lang="vi" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $siteBrand['name'])</title>
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('brand/favicon.png') }}">
    <link rel="preload" as="image" href="{{ $loadingLogo }}" fetchpriority="high">
    @include('partials.assets')
</head>
<body class="public-layout @yield('body-class')">
    @include('public.partials.page-loader')
    <a class="skip-link" href="#main-content">Bỏ qua đến nội dung chính</a>
    @include('public.partials.contact-bar')
    <header class="site-header">
        <div class="container site-header__inner">
            <a href="{{ $navUrls['home'] }}" class="brand-mark" aria-label="{{ $siteBrand['name'] }} · Trang chủ" aria-describedby="header-slogan">
                @if($siteBrand['logoUrl'])
                    <img class="home-logo" src="{{ $siteBrand['logoUrl'] }}" width="90" height="56" alt="">
                @endif
                <span class="brand-mark__text">
                    @unless($siteBrand['logoUrl'])
                        <span class="brand-mark__name">{{ $siteBrand['name'] }}</span>
                    @endunless
                    @include('public.partials.brand-slogan', ['sloganId' => 'header-slogan'])
                </span>
            </a>
            <nav class="site-nav" aria-label="Điều hướng chính">
                @include('partials.public-nav', ['mobile' => false])
            </nav>
            <div class="site-header__actions">
                <button type="button" class="site-header-icon" data-header-search-toggle hidden aria-label="Tìm kiếm trên website" aria-expanded="false" aria-controls="header-search">
                    <span class="site-search-icon" aria-hidden="true"></span>
                </button>
                <noscript>
                    <a href="{{ route('website.search') }}" class="site-header-icon" aria-label="Tìm kiếm trên website">
                        <span class="site-search-icon" aria-hidden="true"></span>
                    </a>
                </noscript>
                @hasSection('header-quote')
                    @yield('header-quote')
                @else
                    <a href="{{ $headerQuoteUrl ?? $navUrls['contact'] }}" class="btn btn--gold btn--sm">Nhận báo giá</a>
                @endif
                <button type="button" class="nav-toggle site-header-icon" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav-drawer">
                    <span class="sr-only">Mở menu điều hướng</span>
                    <span class="home-icon home-menu-icon" aria-hidden="true">menu</span>
                </button>
            </div>
            @include('public.partials.header-search')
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

    @include('public.partials.company-footer')
    @include('public.partials.contact-dock')
</body>
</html>
