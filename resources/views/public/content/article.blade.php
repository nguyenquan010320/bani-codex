@extends('layouts.public')
@section('title', $article['title'].' · Bani Group')

@section('content')
<header class="page-hero page-hero--compact">
    <div class="container">
        @if(isset($backUrl))<a href="{{ $backUrl }}" class="content-back">{{ $section }}</a>@endif
        @if($article['previewStatus'] ?? null)
            <p class="demo-pill">Xem trước · {{ ['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'][$article['previewStatus']] }}</p>
        @endif
        <h1 class="page-hero__title">{{ $article['title'] }}</h1>
        @if(!empty($article['summary']))<p class="page-hero__desc">{{ $article['summary'] }}</p>@endif
        @if(!empty($article['date']))<p>{{ $article['date'] }}</p>@endif
    </div>
</header>
<section class="page-section">
    <div class="container">
        <article class="content-article">
            @if(!empty($article['cover']) && empty($article['images']))
                <img class="content-article__cover" src="{{ $article['cover']['url'] }}" alt="{{ $article['cover']['alt'] }}" width="900" height="500">
            @endif
            @if(!empty($article['location']))<p>{{ $article['location'] }}</p>@endif
            @if(!empty($article['areas']))
                <ul class="category-list">
                    @foreach($article['areas'] as $item)
                        <li><a class="category-tab" href="{{ $item['url'] }}">{{ $item['title'] }}</a></li>
                    @endforeach
                </ul>
            @endif
            @if(!empty($article['scope']))
                <h2>Hạng mục Bani Group đảm nhận</h2>
                <p class="content-text">{{ $article['scope'] }}</p>
            @endif
            <div class="prose">{!! $article['bodyHtml'] !!}</div>
        </article>
        @if(isset($article['images']) && $article['images']->isNotEmpty())
            <h2>Ảnh dự án</h2>
            <div class="content-gallery">
                @foreach($article['images'] as $image)
                    <figure>
                        <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy" width="480" height="320">
                        @if($image['caption'])<figcaption>{{ $image['caption'] }}</figcaption>@endif
                    </figure>
                @endforeach
            </div>
        @endif
        @if(isset($cards) && $cards->isNotEmpty())
            <h2>{{ $cardsTitle }}</h2>
            @include('public.content.cards')
        @endif
        <div class="home-actions content-actions">
            @foreach($links ?? [] as $link)
                <a class="btn btn--navy" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            @endforeach
            @if(empty($article['previewStatus']))
                <a class="btn btn--outline" href="{{ route('inquiries.contact') }}">Liên hệ tư vấn</a>
            @endif
        </div>
    </div>
</section>
@endsection
