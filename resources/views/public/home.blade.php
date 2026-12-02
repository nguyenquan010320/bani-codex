@extends('layouts.public')

@php
    $areaIcons = ['bat-dong-san' => 'apartment', 'noi-that' => 'chair', 'my-thuat' => 'palette'];
    $productWithPhoto = $products->first(fn ($product) => $product['cover'] && !$product['isDemo']);
    $materialPhoto = $bannerImage ?? $productWithPhoto['cover'] ?? ($sampleHeroImage ? [
        'url' => $sampleHeroImage,
        'alt' => 'Cận cảnh bề mặt bê tông khí chưng áp',
    ] : null);
@endphp

@section('title', 'Bani Group · Bê tông khí chưng áp')
@section('body-class', 'bani-public homepage')

@section('content')
<section class="home-hero" aria-labelledby="home-title">
    <div class="container home-hero__grid">
        <div class="home-hero__copy">
            <p class="home-badge home-hero__badge"><span class="home-desktop-text">Lĩnh vực chủ đạo</span><span class="home-mobile-text">Chủ đạo</span> · {{ $siteBrand['name'] }}</p>
            <h1 id="home-title">{{ $homeSettings?->banner_title ?? \App\Models\HomePageSetting::BANNER_TITLE }}</h1>
            @if($homeSettings?->banner_description !== null)
                <p class="home-hero__lead">{{ $homeSettings->banner_description }}</p>
            @else
                <p class="home-hero__lead">{{ \App\Models\HomePageSetting::BANNER_DESCRIPTION }}<span class="home-desktop-text">{{ \App\Models\HomePageSetting::BANNER_DESKTOP_SUFFIX }}</span>.</p>
            @endif
            <div class="home-actions">
                <a class="btn btn--gold home-cta" href="{{ $navUrls['contact'] }}">Nhận báo giá</a>
                <a class="home-arrow" href="#san-pham">Xem sản phẩm <span class="home-icon" aria-hidden="true">arrow_forward</span></a>
            </div>
        </div>
        @if($materialPhoto)
            <figure class="home-media home-hero__visual">
                <img src="{{ $materialPhoto['url'] }}" alt="{{ $materialPhoto['alt'] }}" width="512" height="382" fetchpriority="high">
                @if(!$bannerImage && !$productWithPhoto)<figcaption>Ảnh minh họa</figcaption>@endif
            </figure>
        @endif
    </div>
</section>

<section class="home-section home-section--tint home-about" id="gioi-thieu" aria-labelledby="home-about-title"
    @if($aboutVideoId) data-contact-dock-avoid @endif>
    <div class="container home-about__grid">
        <div class="home-about__copy">
            <header class="home-heading">
                <p class="home-kicker">Về chúng tôi</p>
                <h2 id="home-about-title">Bani Group</h2>
            </header>
            <p class="home-about__summary">{{ $aboutSummary }}</p>
            <a class="btn btn--gold" href="{{ $navUrls['about'] }}">Xem thêm</a>
        </div>
        @if($aboutVideoId)
            <div class="home-card home-about__brand home-about__brand--video">
                <iframe src="{{ \App\Support\YouTubeVideo::embed($aboutVideoId) }}" title="Video giới thiệu {{ $siteBrand['name'] }}"
                    width="640" height="360" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
                    allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                <a href="{{ \App\Support\YouTubeVideo::watch($aboutVideoId) }}" target="_blank" rel="noopener">Mở trên YouTube</a>
            </div>
        @elseif($aboutImageUrl)
            <div class="home-card home-about__brand home-about__brand--photo">
                <img src="{{ $aboutImageUrl }}" alt="{{ $homeSettings->about_image_alt ?? 'Ảnh giới thiệu '.$siteBrand['name'] }}" loading="lazy">
            </div>
        @elseif($siteBrand['logoUrl'])
            <div class="home-card home-about__brand">
                <img src="{{ $siteBrand['logoUrl'] }}" alt="Logo {{ $siteBrand['name'] }}" loading="lazy">
            </div>
        @endif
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
                    @if($product['cover'])
                        <figure class="home-media home-item__media">
                            <img src="{{ $product['cover']['url'] }}" alt="{{ $product['cover']['alt'] }}"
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
                @if($primaryArea['cover'])
                    <figure class="home-media">
                        <img src="{{ $primaryArea['cover']['url'] }}" alt="{{ $primaryArea['cover']['alt'] }}" width="512" height="286" loading="lazy">
                        @if($primaryArea['cover']['isIllustration'])<figcaption>Ảnh minh họa</figcaption>@endif
                    </figure>
                @else
                    <div class="home-media home-item__placeholder">Chưa có ảnh lĩnh vực</div>
                @endif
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
                        @if($area['summary'])<p>{{ $area['summary'] }}</p>@endif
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
        @if($projects->isNotEmpty())
            <div class="home-grid">
                @foreach($projects as $project)
                    <article class="home-card home-item home-item--project">
                        @if($project['cover'])
                            <figure class="home-media home-item__media">
                                <img src="{{ $project['cover']['url'] }}"
                                    alt="{{ $project['cover']['alt'] }}" width="512" height="382" loading="lazy">
                                @if(!empty($project['isIllustration']))<figcaption>Ảnh minh họa</figcaption>@endif
                            </figure>
                        @endif
                        <div class="home-item__body">
                            @if($project['area'])<p class="home-kicker">{{ $project['area'] }}</p>@endif
                            <h3><a href="{{ $project['url'] }}">{{ $project['title'] }}</a></h3>
                            @if(!empty($project['summary']))<p>{{ $project['summary'] }}</p>@endif
                        </div>
                        @if($project['scope'])
                            <div class="home-item__scope">
                                <span>{{ !empty($project['isIllustration']) ? 'Hạng mục minh họa' : 'Hạng mục Bani đảm nhận' }}</span>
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
        @if($posts->isNotEmpty())
            <div class="home-grid">
                @foreach($posts as $post)
                    <article class="home-card home-news-card">
                        @if($post['category'] ?? $post['date'] ?? null)
                            <p class="home-news-card__label">{{ $post['category'] ?? $post['date'] }}</p>
                        @endif
                        <h3><a href="{{ $post['url'] }}">{{ $post['title'] }}</a></h3>
                        @if(!empty($post['isIllustration']))<span class="home-news-card__note">Bài viết minh họa</span>@endif
                        @if(!empty($post['summary']))<p>{{ $post['summary'] }}</p>@endif
                        @empty($post['isIllustration'])
                            <a class="home-arrow" href="{{ $post['url'] }}">Đọc bài viết<span class="sr-only"> {{ $post['title'] }}</span></a>
                        @endempty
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
            @if($contactInfo['email'])
                <p>Email <a href="mailto:{{ $contactInfo['email'] }}">{{ $contactInfo['email'] }}</a></p>
            @endif
        </div>
        <a class="btn btn--gold home-cta" href="{{ $navUrls['contact'] }}">Nhận báo giá</a>
    </div>
</section>
@if($members)
    @include('public.partials.members')
@else
    <div id="cong-ty-thanh-vien"></div>
@endif
@endsection
