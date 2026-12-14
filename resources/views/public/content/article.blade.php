@extends('layouts.public')
@section('title', $article['title'].' · Bani Group')
@section('body-class', 'bani-public editorial-page')

@section('content')
    @include('public.partials.intro', [
        'label' => $section,
        'heading' => $article['title'],
        'summary' => $article['summary'] ?? null,
        'previewStatus' => $article['previewStatus'] ?? null,
    ])

    <section class="container editorial-section" aria-label="{{ $article['title'] }}">
        <article class="editorial-card editorial-article">
            @if(($article['showCover'] ?? ($article['images'] ?? collect())->isEmpty()) && array_key_exists('cover', $article))
                <figure class="editorial-article__media">
                    @if($article['cover'])
                        <img src="{{ $article['cover']['url'] }}" alt="{{ $article['cover']['alt'] }}">
                        @if(!empty($article['cover']['isIllustration']))
                            <figcaption class="editorial-article__cover-label">Ảnh minh họa</figcaption>
                        @endif
                    @else
                        <p class="editorial-placeholder">Chưa có ảnh</p>
                    @endif
                </figure>
                @if(!empty($article['cover']['caption']))
                    <p class="project-cover-caption">{{ $article['cover']['caption'] }}</p>
                @endif
            @endif
            <div class="editorial-article__copy">
                @if(!empty($article['isIllustration']))
                    <p class="editorial-label">Nội dung minh họa</p>
                @endif
                @if(!empty($article['date']))<p class="editorial-label">{{ $article['date'] }}</p>@endif
                @if(!empty($article['location']))<p>{{ $article['location'] }}</p>@endif
                @if(!empty($article['areas']))
                    <ul class="editorial-filters editorial-article__tags">
                        @foreach($article['areas'] as $item)
                            <li><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
                @if(!empty($article['scope']))
                    <h2 class="editorial-heading">{{ !empty($article['isIllustration']) ? 'Hạng mục minh họa' : 'Hạng mục Bani Group đảm nhận' }}</h2>
                    <p class="editorial-article__scope">{{ $article['scope'] }}</p>
                @endif
                <div class="prose{{ !empty($article['usesArticleEditor']) ? ' article-prose' : '' }}">{!! $article['bodyHtml'] !!}</div>
            </div>
        </article>

        @if(isset($article['images']) && $article['images']->isNotEmpty())
            <section class="editorial-related">
                <h2 class="editorial-heading">Ảnh dự án</h2>
                <div class="editorial-grid">
                    @foreach($article['images'] as $image)
                        <figure class="editorial-card editorial-gallery">
                            <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy">
                            @if(filled($image['caption']))<figcaption>{{ $image['caption'] }}</figcaption>@endif
                        </figure>
                    @endforeach
                </div>
            </section>
        @endif
        @if(isset($cards) && $cards->isNotEmpty())
            <section class="editorial-related">
                <h2 class="editorial-heading">{{ $cardsTitle }}</h2>
                @include('public.content.editorial-cards', [
                    'isProjects' => $section === 'Lĩnh vực hoạt động',
                    'label' => $section === 'Lĩnh vực hoạt động' ? 'Xem hồ sơ công trình' : 'Xem sản phẩm',
                ])
            </section>
        @endif
        <div class="editorial-actions">
            @foreach($links ?? [] as $link)
                <a class="btn btn--gold" href="{{ $link['url'] }}">{{ $link['label'] }}</a>
            @endforeach
            @if(empty($article['previewStatus']))
                <a class="btn btn--outline" href="{{ route('inquiries.contact') }}">Liên hệ tư vấn</a>
            @endif
        </div>
    </section>
@endsection
