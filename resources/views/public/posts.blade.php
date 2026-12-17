@extends('layouts.public')

@section('title', $title.' · Bani Group')
@section('body-class', 'bani-public areas-page')

@section('content')
    <section class="areas-intro" aria-labelledby="posts-title">
        <div class="container areas-intro__inner">
            <div>
                <p class="areas-intro__label">{{ $postCount ? $postCount.' bài viết và tài liệu' : 'Bài viết và tài liệu' }}</p>
                <h1 id="posts-title">{{ $title }}</h1>
            </div>
        </div>
    </section>

    <div class="container areas-list">
        @if($primaryPost)
            <article class="areas-card areas-card--primary">
                @include('public.areas-media', ['item' => $primaryPost, 'featured' => true, 'emptyLabel' => 'Chưa có ảnh'])
                <div class="areas-card__body">
                    <p class="home-badge">{{ !empty($primaryPost['isIllustration']) ? 'Nội dung minh họa' : 'Tin mới nhất' }}</p>
                    @if(!empty($primaryPost['label']) || !empty($primaryPost['date']))
                        <p class="areas-card__label">{{ $primaryPost['label'] ?? $primaryPost['date'] }}</p>
                    @endif
                    <h2><a class="card-title-link" href="{{ $primaryPost['url'] }}">{{ $primaryPost['title'] }}</a></h2>
                    @if(!empty($primaryPost['summary']))<p class="areas-card__summary">{{ $primaryPost['summary'] }}</p>@endif
                    <a href="{{ $primaryPost['url'] }}" class="btn btn--gold">Đọc bài viết<span class="sr-only"> · {{ $primaryPost['title'] }}</span></a>
                </div>
            </article>
        @endif

        @if($posts->isNotEmpty())
            <div class="areas-grid">
                @foreach($posts as $post)
                    <article class="areas-card">
                        @include('public.areas-media', ['item' => $post, 'featured' => false, 'emptyLabel' => 'Chưa có ảnh'])
                        <div class="areas-card__body">
                            @if(!empty($post['isIllustration']))
                                <p class="areas-card__label">Nội dung minh họa{{ !empty($post['label']) ? ' · '.$post['label'] : '' }}</p>
                            @elseif(!empty($post['date']))
                                <p class="areas-card__label">{{ $post['date'] }}</p>
                            @else
                                <p class="areas-card__label">Tin tức</p>
                            @endif
                            <h2><a class="card-title-link" href="{{ $post['url'] }}">{{ $post['title'] }}</a></h2>
                            @if(!empty($post['summary']))<p class="areas-card__summary">{{ $post['summary'] }}</p>@endif
                        </div>
                        <a href="{{ $post['url'] }}" class="areas-card__link">Đọc bài viết<span class="sr-only"> · {{ $post['title'] }}</span></a>
                    </article>
                @endforeach
            </div>
        @elseif(!$primaryPost)
            <div class="editorial-card editorial-empty">
                <p>{{ $empty }}</p>
                <a href="{{ route('inquiries.contact') }}" class="btn btn--gold">Liên hệ tư vấn</a>
            </div>
        @endif

        @include('partials.pagination', ['paginator' => $items])
    </div>
@endsection
