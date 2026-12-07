@extends('layouts.public')

@php
    $materialPhoto = $bannerImage ?? $defaultBannerCover ?? ($sampleHeroImage ? [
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
            <p class="home-badge home-hero__badge">@include('public.partials.responsive-copy', ['text' => $copy['banner_badge']]) · {{ $siteBrand['name'] }}</p>
            <h1 id="home-title">{{ $homeSettings?->banner_title ?? \App\Models\HomePageSetting::BANNER_TITLE }}</h1>
            @if($homeSettings?->banner_description !== null)
                <p class="home-hero__lead">{{ $homeSettings->banner_description }}</p>
            @else
                <p class="home-hero__lead">{{ \App\Models\HomePageSetting::BANNER_DESCRIPTION }}<span class="home-desktop-text">{{ \App\Models\HomePageSetting::BANNER_DESKTOP_SUFFIX }}</span>.</p>
            @endif
            <div class="home-actions">
                <a class="btn btn--gold home-cta" href="{{ $navUrls['contact'] }}">{{ $copy['banner_quote_label']['value'] }}</a>
                <a class="home-arrow" href="#san-pham"><span>{{ $copy['banner_products_label']['value'] }}</span> <span class="home-icon" aria-hidden="true">arrow_forward</span></a>
            </div>
        </div>
        @if($materialPhoto)
            <figure class="home-media home-hero__visual">
                @include('public.partials.cover-image', [
                    'cover' => $materialPhoto, 'imageSizes' => '(max-width: 767px) calc(100vw - 32px), (max-width: 1200px) 48vw, 576px',
                    'imageWidth' => 512, 'imageHeight' => 382, 'imagePriority' => true,
                ])
                @if(!$bannerImage && !$defaultBannerCover)<figcaption>Ảnh minh họa</figcaption>@endif
            </figure>
        @endif
    </div>
</section>

<section class="home-section home-section--tint home-about" id="gioi-thieu" aria-labelledby="home-about-title"
    @if($aboutVideoId) data-contact-dock-avoid @endif>
    <div class="container home-about__grid">
        <div class="home-about__copy">
            <header class="home-heading">
                <p class="home-kicker">{{ $copy['about_kicker']['value'] }}</p>
                <h2 id="home-about-title">{{ $copy['about_heading']['value'] }}</h2>
            </header>
            <p class="home-about__summary">{{ $aboutSummary }}</p>
            <a class="btn btn--gold" href="{{ $navUrls['about'] }}">{{ $copy['about_more_label']['value'] }}</a>
        </div>
        @if($aboutVideoId)
            <div class="home-card home-about__brand home-about__brand--video">
                <iframe src="{{ \App\Support\YouTubeVideo::embed($aboutVideoId) }}" title="Video giới thiệu {{ $siteBrand['name'] }}"
                    width="640" height="360" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"
                    allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
                <a href="{{ \App\Support\YouTubeVideo::watch($aboutVideoId) }}" target="_blank" rel="noopener">{{ $copy['about_youtube_label']['value'] }}</a>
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
            <p class="home-kicker">@include('public.partials.responsive-copy', ['text' => $copy['products_kicker']])</p>
            <h2 id="home-products-title">@include('public.partials.responsive-copy', ['text' => $copy['products_heading']])</h2>
        </header>
        <div class="home-grid home-grid--products">
            @forelse($products as $product)
                <article class="home-card home-item">
                    @if($product['cover'])
                        <figure class="home-media home-item__media">
                            @include('public.partials.card-cover', [
                                'cover' => $product['cover'], 'cardUrl' => $product['url'], 'cardTitle' => $product['name'],
                                'imageSizes' => '(max-width: 767px) calc(100vw - 32px), (max-width: 1200px) 48vw, 576px',
                                'imageWidth' => 720, 'imageHeight' => 315,
                            ])
                            @if($product['isDemo'])<figcaption>Ảnh minh họa</figcaption>@endif
                        </figure>
                    @else
                        <div class="home-item__media home-item__placeholder">Chưa có ảnh sản phẩm</div>
                    @endif
                    <div class="home-item__body">
                        @if($product['isDemo'])<p class="home-kicker home-desktop-text">Dữ liệu minh họa</p>@endif
                        <h3><a href="{{ $product['url'] }}">{{ $product['name'] }}</a></h3>
                        @if($product['summary'])<p>{{ $product['summary'] }}</p>@endif
                    </div>
                    <div class="home-item__links">
                        <a class="home-arrow" href="{{ $product['url'] }}"><span>{{ $copy['products_detail_label']['value'] }}</span> <span class="home-icon" aria-hidden="true">arrow_forward</span><span class="sr-only"> {{ $product['name'] }}</span></a>
                        <a class="home-item__quote" href="{{ $product['quoteUrl'] }}">{{ $copy['products_quote_label']['value'] }}<span class="sr-only"> {{ $product['name'] }}</span></a>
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
            <p class="home-kicker">{{ $copy['areas_kicker']['value'] }}</p>
            <h2 id="home-areas-title">{{ $copy['areas_heading']['value'] }}</h2>
        </header>
        @if($areas->isNotEmpty())
            <div class="home-grid home-grid--showcase">
                @foreach($areas as $slug => $area)
                    @php($isPrimary = $slug === 'be-tong-khi-chung-ap')
                    <article class="home-card">
                        @if($area['cover'])
                            <figure class="home-media home-showcase-media">
                                @include('public.partials.card-cover', [
                                    'cover' => $area['cover'], 'cardUrl' => $area['url'], 'cardTitle' => $area['title'],
                                    'imageWidth' => 640, 'imageHeight' => 360,
                                ])
                                @if($area['cover']['isIllustration'])<figcaption>Ảnh minh họa</figcaption>@endif
                            </figure>
                        @else
                            <div class="home-media home-showcase-media home-item__placeholder">Chưa có ảnh lĩnh vực</div>
                        @endif
                        <div class="home-item__body">
                            <h3>
                                <a href="{{ $area['url'] }}">
                                    @if($isPrimary)
                                        @include('public.partials.responsive-copy', ['text' => $copy['areas_primary_heading']])
                                    @else
                                        {{ $area['title'] }}
                                    @endif
                                </a>
                            </h3>
                            @if($isPrimary)
                                <p class="home-badge">@include('public.partials.responsive-copy', ['text' => $copy['areas_primary_badge']])</p>
                            @endif
                            @if($area['summary'])<p>{{ $area['summary'] }}</p>@endif
                            @if($isPrimary)
                                <a class="home-arrow home-desktop-text" href="{{ $navUrls['catalogue'] }}"><span>{{ $copy['areas_catalogue_label']['value'] }}</span> <span class="home-icon" aria-hidden="true">arrow_forward</span></a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="home-card home-empty">Chưa có lĩnh vực được công bố.</p>
        @endif
    </div>
</section>

<section class="home-section" id="du-an" aria-labelledby="home-projects-title">
    <div class="container">
        <header class="home-heading">
            <p class="home-kicker">{{ $copy['projects_kicker']['value'] }}</p>
            <h2 id="home-projects-title">@include('public.partials.responsive-copy', ['text' => $copy['projects_heading']])</h2>
        </header>
        @if($projects->isNotEmpty())
            <div class="home-grid home-grid--showcase">
                @foreach($projects as $project)
                    <article class="home-card home-item home-item--project">
                        @if($project['cover'])
                            <figure class="home-media home-showcase-media">
                                @include('public.partials.card-cover', [
                                    'cover' => $project['cover'], 'cardUrl' => $project['url'],
                                    'cardTitle' => 'dự án theo lĩnh vực '.$project['area'],
                                    'imageWidth' => 640, 'imageHeight' => 360,
                                ])
                            </figure>
                        @else
                            <div class="home-media home-showcase-media home-item__placeholder">
                                {{ $project['title'] ? 'Chưa có ảnh dự án' : 'Chưa có dự án được công bố' }}
                            </div>
                        @endif
                        <div class="home-item__body">
                            <h3><a href="{{ $project['url'] }}">{{ $project['area'] }}</a></h3>
                            @if($project['title'])
                                <p><strong>{{ $project['title'] }}</strong></p>
                                @if($project['summary'])<p>{{ $project['summary'] }}</p>@endif
                            @endif
                        </div>
                        @if($project['scope'])
                            <div class="home-item__scope">
                                <span>Hạng mục Bani đảm nhận</span>
                                <p>{{ $project['scope'] }}</p>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <div class="home-card home-empty">
                <p>Chưa có dự án được công bố.</p>
                <a class="home-arrow" href="{{ $navUrls['projects'] }}"><span>{{ $copy['projects_empty_label']['value'] }}</span> <span aria-hidden="true">→</span></a>
            </div>
        @endif
    </div>
</section>

<section class="home-section home-section--tint" id="tin-tuc" aria-labelledby="home-news-title">
    <div class="container">
        <header class="home-heading">
            <p class="home-kicker">{{ $copy['news_kicker']['value'] }}</p>
            <h2 id="home-news-title">{{ $copy['news_heading']['value'] }}</h2>
        </header>
        @if($posts->isNotEmpty())
            <div class="home-grid">
                @foreach($posts as $post)
                    <article class="home-card home-news-card">
                        @if(!empty($post['cover']))
                            <figure class="home-media home-showcase-media">
                                @include('public.partials.card-cover', [
                                    'cover' => $post['cover'], 'cardUrl' => $post['url'], 'cardTitle' => $post['title'],
                                ])
                            </figure>
                        @endif
                        <div class="home-news-card__body">
                            @if($post['category'] ?? $post['date'] ?? null)
                                <p class="home-news-card__label">{{ $post['category'] ?? $post['date'] }}</p>
                            @endif
                            <h3><a href="{{ $post['url'] }}">{{ $post['title'] }}</a></h3>
                            @if(!empty($post['isIllustration']))<span class="home-news-card__note">Bài viết minh họa</span>@endif
                            @if(!empty($post['summary']))<p>{{ $post['summary'] }}</p>@endif
                            @empty($post['isIllustration'])
                                <a class="home-arrow" href="{{ $post['url'] }}">{{ $copy['news_article_label']['value'] }}<span class="sr-only"> {{ $post['title'] }}</span></a>
                            @endempty
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="home-card home-empty">
                <p>Chưa có bài viết được công bố.</p>
                <a class="home-arrow" href="{{ $navUrls['posts'] }}"><span>{{ $copy['news_empty_label']['value'] }}</span> <span aria-hidden="true">→</span></a>
            </div>
        @endif
    </div>
</section>

<section class="home-section" id="lien-he" aria-labelledby="home-contact-title">
    <div class="container home-contact">
        <div>
            <p class="home-kicker home-desktop-text">{{ $copy['contact_kicker']['value'] }}</p>
            <h2 id="home-contact-title">@include('public.partials.responsive-copy', ['text' => $copy['contact_heading']])</h2>
            <p>@include('public.partials.responsive-copy', ['text' => $copy['contact_lead']])</p>
            @if($contactInfo['email'])
                <p>Email <a href="mailto:{{ $contactInfo['email'] }}">{{ $contactInfo['email'] }}</a></p>
            @endif
        </div>
        <a class="btn btn--gold home-cta" href="{{ $navUrls['contact'] }}">{{ $copy['contact_quote_label']['value'] }}</a>
    </div>
</section>
@if($members)
    @include('public.partials.members')
@else
    <div id="cong-ty-thanh-vien"></div>
@endif
@endsection
