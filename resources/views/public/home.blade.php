@extends('layouts.public')

@section('title', 'Bani Group · Bê tông khí chưng áp')

@section('content')
<section class="home-hero">
    <div class="container home-hero__grid">
        <div class="home-hero__copy">
            <p class="home-overline">Vật liệu xây dựng</p>
            <h1>Bê tông khí<br class="home-hero__break"> chưng áp</h1>
            <p class="home-hero__lead">Xem sản phẩm và quy cách, gửi nhu cầu công trình để Bani Group liên hệ tư vấn và báo giá.</p>
            <div class="home-actions">
                @if($featured = $products->first())
                    <a class="btn btn--gold" href="{{ $featured['url'] }}">Xem sản phẩm</a>
                @endif
                <a class="btn {{ $featured ? 'btn--outline-light' : 'btn--gold' }}" href="{{ route('inquiries.contact') }}">Liên hệ tư vấn</a>
            </div>
        </div>
        <figure class="home-hero__visual">
            @if($featured && !$featured['isDemo'] && $featured['cover'])
                <img src="{{ $featured['cover']['url'] }}" alt="{{ $featured['cover']['alt'] }}" width="1448" height="1086" fetchpriority="high">
            @else
                <img src="{{ asset('illustrations/aac-material.jpg') }}" alt="Các khối bê tông khí chưng áp minh họa" width="1448" height="1086" fetchpriority="high">
                <figcaption>Ảnh minh họa</figcaption>
            @endif
        </figure>
    </div>
</section>

@if($products->isNotEmpty())
<section class="home-section">
    <div class="container">
        <div class="home-section__header">
            <h2>Sản phẩm bê tông khí chưng áp</h2>
            <a href="{{ route('catalogue.index') }}">Xem catalogue</a>
        </div>
        <div class="home-products">
            @foreach($products as $product)
                <article class="home-product">
                    @if($product['cover'])
                        <a class="home-product__media" href="{{ $product['url'] }}" tabindex="-1" aria-hidden="true">
                            <img src="{{ $product['cover']['url'] }}" alt="" loading="lazy" width="480" height="270">
                        </a>
                    @endif
                    <div class="home-product__body">
                        @if($product['isDemo'])
                            <p class="home-product__label">Dữ liệu minh họa</p>
                        @endif
                        <h3><a href="{{ $product['url'] }}">{{ $product['name'] }}</a></h3>
                        @if($product['summary'])<p>{{ $product['summary'] }}</p>@endif
                        <a href="{{ $product['url'] }}" class="home-product__link">Xem chi tiết</a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

<div class="home-story">
    <section class="home-section">
        <div class="container home-about">
            <div>
                <h2>Về {{ $siteBrand['name'] }}</h2>
                <p>Bê tông khí chưng áp là lĩnh vực chủ đạo của Bani Group, bên cạnh bất động sản, nội thất và mỹ thuật.</p>
                @if($navUrls['about'])
                    <a href="{{ $navUrls['about'] }}">Giới thiệu Bani Group</a>
                @endif
            </div>
            @if($siteBrand['logoUrl'])
                <img class="brand-full" src="{{ $siteBrand['logoUrl'] }}" alt="Logo {{ $siteBrand['name'] }}" width="325" height="217" loading="lazy">
            @endif
        </div>
    </section>
    @if($areas->isNotEmpty())
        <section class="home-section home-areas" id="linh-vuc">
            <div class="container home-areas__grid">
                <div>
                    <h2>Lĩnh vực hoạt động</h2>
                    <p><a href="{{ route('website.areas') }}">Xem tất cả lĩnh vực</a></p>
                </div>
                <ul>
                    @foreach($areas as $area)
                        <li><a href="{{ $area['url'] }}">{{ $area['title'] }}</a></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
</div>

@foreach([[$projects, 'Dự án', 'website.projects'], [$posts, 'Tin tức', 'website.posts']] as [$cards, $title, $destination])
    @if($cards->isNotEmpty())
        <section class="home-section">
            <div class="container">
                <div class="home-section__header"><h2>{{ $title }}</h2><a href="{{ route($destination) }}">Xem tất cả</a></div>
                @include('public.content.cards')
            </div>
        </section>
    @endif
@endforeach

<section class="home-contact">
    <div class="container home-contact__inner">
        <h2>Trao đổi về nhu cầu của bạn</h2>
        <a class="btn btn--gold" href="{{ route('inquiries.contact') }}">Liên hệ Bani Group</a>
    </div>
</section>
@endsection
