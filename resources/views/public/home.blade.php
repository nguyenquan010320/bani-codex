@extends('layouts.public')

@section('title', 'Bani Group · Bê tông khí chưng áp')
@section('body-class', 'bani-public homepage')

@section('content')
@include('public.partials.home-hero')

<section class="home-section home-about" id="gioi-thieu" aria-labelledby="home-about-title"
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

<section class="home-section" id="linh-vuc" aria-labelledby="home-areas-title">
    <div class="container">
        @include('public.partials.home-showcase-heading', [
            'headingId' => 'home-areas-title', 'heading' => $copy['areas_heading']['value'],
        ])
        @if($areas->isNotEmpty())
            <div class="home-areas-grid">
                @foreach($areas as $area)
                    <a class="home-area-card home-linked-card" href="{{ $area['url'] }}" aria-labelledby="home-area-{{ $loop->iteration }}-title">
                        @include('public.partials.home-showcase-media', [
                            'cover' => $area['cover'], 'mediaClass' => 'home-area-card__media',
                            'caption' => !empty($area['cover']['isIllustration']) ? 'Ảnh minh họa' : null,
                            'missingLabel' => 'Chưa có ảnh lĩnh vực',
                            'imageSizes' => '(max-width: 1023px) 50vw, 25vw',
                        ])
                        <h3 id="home-area-{{ $loop->iteration }}-title" data-contact-dock-avoid>{{ $area['label'] }}</h3>
                    </a>
                @endforeach
            </div>
        @else
            <p class="home-card home-empty">Chưa có lĩnh vực được công bố.</p>
        @endif
    </div>
</section>

@include('public.partials.home-benefits')

<section class="home-section home-projects" id="du-an" aria-labelledby="home-projects-title">
    <div class="container">
        @include('public.partials.home-showcase-heading', [
            'headingId' => 'home-projects-title', 'heading' => $copy['projects_heading']['value'],
        ])
        @if($projects->isNotEmpty())
            <div class="home-project-grid">
                @foreach($projects as $project)
                    <article class="home-project-card">
                        <a class="home-project-card__link home-article-link home-linked-card" href="{{ $project['url'] }}"
                            aria-labelledby="home-project-{{ $loop->iteration }}-title">
                            @include('public.partials.home-showcase-media', [
                                'cover' => $project['cover'], 'mediaClass' => 'home-project-card__media',
                                'caption' => $project['isIllustration'] ? 'Ảnh minh họa' : null,
                                'missingLabel' => 'Chưa có ảnh dự án',
                                'imageSizes' => '(max-width: 1023px) 50vw, 25vw',
                            ])
                            <h3 id="home-project-{{ $loop->iteration }}-title" data-contact-dock-avoid>{{ $project['title'] }}</h3>
                        </a>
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

@include('public.partials.home-featured-products')
@if($testimonials !== [])
    @include('public.partials.home-testimonials')
@endif

@include('public.partials.home-news')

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
@if($memberCompanies || $partners)
    @include('public.partials.members')
@else
    <div id="cong-ty-thanh-vien"></div>
@endif
@endsection
