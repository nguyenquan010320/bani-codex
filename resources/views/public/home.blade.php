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
    $navUrls['about'] ??= '#gioi-thieu';
    $navUrls['quoteCta'] = route('inquiries.contact');

    $projectPreview = $stitchPreview && $projects->isEmpty();
    $newsPreview = $stitchPreview && $posts->isEmpty();
    $projectCards = $projectPreview ? config('bani-home-preview.projects') : $projects;
    $newsCards = $newsPreview ? config('bani-home-preview.posts') : $posts;
    $areaIcons = ['bat-dong-san' => 'apartment', 'noi-that' => 'chair', 'my-thuat' => 'palette'];
    $previewAreaSummaries = [
        'bat-dong-san' => 'Phát triển & triển khai dự án',
        'noi-that' => 'Thiết kế & thi công hoàn thiện',
        'my-thuat' => 'Chế tác mỹ thuật kiến trúc',
    ];

    $productWithPhoto = $products->first(fn ($product) => $product['cover'] && !$product['isDemo']);
    $materialPhoto = $productWithPhoto['cover'] ?? [
        'url' => asset('illustrations/stitch-aac-closeup.jpg'),
        'alt' => 'Cận cảnh bề mặt bê tông khí chưng áp',
    ];
@endphp

@section('title', 'Bani Group · Bê tông khí chưng áp')
@section('body-class', 'homepage')

@if($siteBrand['logoUrl'])
    @section('header-brand')
        <img class="home-logo" src="{{ $siteBrand['logoUrl'] }}" width="90" height="56" alt="">
    @endsection
@endif

@section('menu-toggle')
    <span class="sr-only">Mở menu điều hướng</span>
    <span class="home-icon home-menu-icon" aria-hidden="true">menu</span>
@endsection

@section('content')
<section class="home-hero" id="gioi-thieu" aria-labelledby="home-title">
    <div class="container home-hero__grid">
        <div class="home-hero__copy">
            <p class="home-badge home-hero__badge"><span class="home-desktop-text">Lĩnh vực chủ đạo</span><span class="home-mobile-text">Chủ đạo</span> · {{ $siteBrand['name'] }}</p>
            <h1 id="home-title">Bê tông khí chưng áp cho công trình</h1>
            <p class="home-hero__lead">Cung ứng tấm panel ALC và gạch bê tông khí chưng áp AA cho nhà thầu, kiến trúc sư và chủ đầu tư<span class="home-desktop-text"> trên toàn quốc</span>.</p>
            <div class="home-actions">
                <a class="btn btn--gold home-cta" href="{{ $navUrls['quoteCta'] }}">Nhận báo giá</a>
                <a class="home-arrow" href="#san-pham">Xem sản phẩm <span class="home-icon" aria-hidden="true">arrow_forward</span></a>
            </div>
        </div>
        <figure class="home-media home-hero__visual">
            <img src="{{ $materialPhoto['url'] }}" alt="{{ $materialPhoto['alt'] }}" width="512" height="382" fetchpriority="high">
            @unless($productWithPhoto)<figcaption>Ảnh minh họa</figcaption>@endunless
        </figure>
    </div>
</section>

<section class="home-section" id="san-pham" aria-labelledby="home-products-title">
    <div class="container">
        <header class="home-heading">
            <p class="home-kicker">Danh mục vật liệu<span class="home-desktop-text"> chủ đạo</span></p>
            <h2 id="home-products-title">
                Sản phẩm bê tông khí<span class="home-desktop-text"> chưng áp</span>
            </h2>
        </header>
        <div class="home-grid home-grid--products">
            @forelse($products as $product)
                <article class="home-card home-item">
                    @if($product['cover'] || $product['isDemo'])
                        <figure class="home-media home-item__media">
                            <img src="{{ $product['previewImage'] ? asset($product['previewImage']) : ($product['cover']['url'] ?? asset('illustrations/stitch-alc-panels.jpg')) }}"
                                alt="{{ $product['cover']['alt'] ?? 'Tấm bê tông khí chưng áp minh họa' }}"
                                width="720" height="315" loading="lazy">
                            @if($product['isDemo'])<figcaption>Ảnh minh họa</figcaption>@endif
                        </figure>
                    @else
                        <div class="home-item__media home-item__placeholder">Chưa có ảnh sản phẩm</div>
                    @endif
                    <div class="home-item__body">
                        @if($product['isDemo'])<p class="home-kicker home-desktop-text">Dữ liệu minh họa</p>@endif
                        <h3>{{ $product['name'] }}</h3>
                        @if($product['summary'])<p>{{ $product['summary'] }}</p>@endif
                    </div>
                    <div class="home-item__links">
                        <a class="home-arrow" href="{{ $product['url'] }}">Xem chi tiết <span class="home-icon" aria-hidden="true">arrow_forward</span><span class="sr-only"> {{ $product['name'] }}</span></a>
                        <a class="home-item__quote" href="{{ $product['quoteUrl'] }}">Nhận báo giá<span class="sr-only"> {{ $product['name'] }}</span></a>
                    </div>
                </article>
            @empty
                <p class="home-card home-empty">Chưa có sản phẩm được công bố.</p>
            @endforelse
        </div>
    </div>
</section>

<section class="home-section home-section--tint" id="linh-vuc" aria-labelledby="home-areas-title">
    <div class="container">
        <header class="home-heading">
            <p class="home-kicker">Lĩnh vực hoạt động</p>
            <h2 id="home-areas-title">Hệ sinh thái {{ $siteBrand['name'] }}</h2>
        </header>
        @if($primaryArea)
            <article class="home-card home-primary-area">
                <figure class="home-media">
                    <img src="{{ asset('illustrations/stitch-aac-installation.jpg') }}" alt="Lắp dựng tấm bê tông khí chưng áp" width="512" height="286" loading="lazy">
                    <figcaption>Ảnh minh họa</figcaption>
                </figure>
                <div class="home-primary-area__body">
                    <p class="home-badge"><span class="home-desktop-text">Lĩnh vực kinh doanh chủ đạo</span><span class="home-mobile-text">Chủ đạo</span></p>
                    <h3><a href="{{ $primaryArea['url'] }}">Cung cấp Bê tông khí<span class="home-desktop-text"> chưng áp</span> ALC &amp; AA</a></h3>
                    @if($primaryArea['summary'])<p>{{ $primaryArea['summary'] }}</p>@endif
                    <a class="home-arrow home-desktop-text" href="{{ $navUrls['catalogue'] }}">Khám phá danh mục vật liệu <span class="home-icon" aria-hidden="true">arrow_forward</span></a>
                </div>
            </article>
        @endif
        @if($areas->isNotEmpty())
            <div class="home-grid home-area-list">
                @foreach($areas as $slug => $area)
                    <article class="home-card home-area-card">
                        <div class="home-area-card__marker">
                            <span class="home-icon home-area-icon" aria-hidden="true">{{ $areaIcons[$slug] ?? 'apartment' }}</span>
                            <span class="home-area-card__number home-desktop-text">Lĩnh vực {{ sprintf('%02d', $loop->iteration + 1) }}</span>
                        </div>
                        <h3><a href="{{ $area['url'] }}">{{ $area['title'] }}</a></h3>
                        @if($stitchPreview && isset($previewAreaSummaries[$slug]))
                            <p><span class="home-desktop-text">{{ $area['summary'] }}</span><span class="home-mobile-text">{{ $previewAreaSummaries[$slug] }}</span></p>
                        @elseif($area['summary'])
                            <p>{{ $area['summary'] }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @elseif(!$primaryArea)
            <p class="home-card home-empty">Chưa có lĩnh vực được công bố.</p>
        @endif
    </div>
</section>

<section class="home-section" id="du-an" aria-labelledby="home-projects-title">
    <div class="container">
        <header class="home-heading">
            <p class="home-kicker">Hồ sơ công trình</p>
            <h2 id="home-projects-title">Dự án <span class="home-desktop-text">tiêu biểu </span>theo lĩnh vực</h2>
        </header>
        @if(count($projectCards))
            <div class="home-grid">
                @foreach($projectCards as $project)
                    <article class="home-card home-item home-item--project">
                        @if($projectPreview || $project['cover'])
                            <figure class="home-media home-item__media">
                                <img src="{{ $projectPreview ? asset($project['image']) : $project['cover']['url'] }}"
                                    alt="{{ $projectPreview ? 'Hình minh họa lĩnh vực '.$project['area'] : $project['cover']['alt'] }}" width="512" height="382" loading="lazy">
                                @if($projectPreview)<figcaption>Ảnh minh họa</figcaption>@endif
                            </figure>
                        @endif
                        <div class="home-item__body">
                            @if($project['area'])<p class="home-kicker">{{ $project['area'] }}</p>@endif
                            <h3>
                                @if($projectPreview){{ $project['title'] }}
                                @else<a href="{{ $project['url'] }}">{{ $project['title'] }}</a>
                                @endif
                            </h3>
                            @if(!empty($project['summary']))<p>{{ $project['summary'] }}</p>@endif
                        </div>
                        @if($project['scope'])
                            <div class="home-item__scope">
                                <span>{{ $projectPreview ? 'Hạng mục minh họa' : 'Hạng mục Bani đảm nhận' }}</span>
                                <p>{{ $project['scope'] }}</p>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="home-card home-empty">
                <p>Chưa có dự án được công bố.</p>
                <a class="home-arrow" href="{{ $navUrls['projects'] }}">Xem trang dự án <span aria-hidden="true">→</span></a>
            </div>
        @endif
    </div>
</section>

<section class="home-section home-section--tint home-desktop-text" id="tin-tuc" aria-labelledby="home-news-title">
    <div class="container">
        <header class="home-heading">
            <p class="home-kicker">Cập nhật chuyên ngành</p>
            <h2 id="home-news-title">Tin tức &amp; Tài liệu kỹ thuật</h2>
        </header>
        @if(count($newsCards))
            <div class="home-grid">
                @foreach($newsCards as $post)
                    <article class="home-card home-news-card">
                        @if($newsPreview)
                            <p class="home-news-card__label">{{ $post['category'] }}</p>
                            <h3>{{ $post['title'] }}</h3>
                            <span class="home-news-card__note">Bài viết minh họa</span>
                        @else
                            @if($post['date'])<p class="home-news-card__label">{{ $post['date'] }}</p>@endif
                            <h3><a href="{{ $post['url'] }}">{{ $post['title'] }}</a></h3>
                            @if($post['summary'])<p>{{ $post['summary'] }}</p>@endif
                            <a class="home-arrow" href="{{ $post['url'] }}">Đọc bài viết<span class="sr-only"> {{ $post['title'] }}</span></a>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="home-card home-empty">
                <p>Chưa có bài viết được công bố.</p>
                <a class="home-arrow" href="{{ $navUrls['posts'] }}">Xem trang tin tức <span aria-hidden="true">→</span></a>
            </div>
        @endif
    </div>
</section>

<section class="home-section" id="lien-he" aria-labelledby="home-contact-title">
    <div class="container home-contact">
        <div>
            <p class="home-kicker home-desktop-text">Liên hệ {{ $siteBrand['name'] }}</p>
            <h2 id="home-contact-title"><span class="home-desktop-text">Cần tư vấn quy cách ALC/AA cho công trình?</span><span class="home-mobile-text">Liên hệ tư vấn báo giá</span></h2>
            <p><span class="home-desktop-text">Gửi yêu cầu trực tuyến để bộ phận kinh doanh và kỹ thuật của {{ $siteBrand['name'] }} phản hồi thông tin sản phẩm phù hợp.</span><span class="home-mobile-text">Gửi yêu cầu trực tuyến để nhận thông tin sản phẩm ALC &amp; AA.</span></p>
        </div>
        <a class="btn btn--gold home-cta" href="{{ $navUrls['quoteCta'] }}">Nhận báo giá</a>
    </div>
</section>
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
        <nav class="home-footer__links" aria-label="Điều hướng chân trang">
            @include('partials.public-nav', ['mobile' => false, 'navLinkClass' => 'home-footer__link'])
        </nav>
    </div>
</footer>
@endsection
