@extends('layouts.public')

@section('title', $product['name'] . ' — Bani Group')
@section('body-class', 'bani-public product-detail-page')

@php
    $isDemo = $product['isDemo'];
    $showDemoImages = \App\Support\PublicReview::enabled()
        && in_array($product['slug'], ['minh-hoa-gach-aac', 'minh-hoa-tam-be-tong-khi'], true);
    $cover = $product['cover'];
    $gallery = $product['galleryImages'];
    if (!$gallery && $showDemoImages) {
        if (!$cover && ($illustration = config('bani-home-preview.product_images.'.$product['slug']))) {
            $cover = ['url' => asset($illustration), 'alt' => 'Ảnh minh họa '.$product['name']];
        }
        $gallery = [
            $product['slug'] === 'minh-hoa-gach-aac'
                ? ['url' => asset('illustrations/aac-material.jpg'), 'alt' => 'Các khối gạch bê tông khí chưng áp minh họa']
                : ['url' => asset('illustrations/stitch-aac-closeup.jpg'), 'alt' => 'Bề mặt bê tông khí chưng áp minh họa'],
            ['url' => asset('illustrations/stitch-aac-installation.jpg'), 'alt' => 'Lắp dựng tấm bê tông khí chưng áp minh họa'],
        ];
    }
    if ($cover) {
        array_unshift($gallery, $cover);
    }
    $mainImage = $gallery[0] ?? null;
@endphp

@if($quoteUrl)
    @section('header-quote')
        <button class="btn btn--gold btn--sm" type="submit" form="product-quote" aria-label="Nhận báo giá sản phẩm này">Nhận báo giá</button>
    @endsection
@endif

@section('content')
<nav class="product-detail__breadcrumb" aria-label="Đường dẫn điều hướng">
    <ol class="container">
        <li><a href="{{ $navUrls['home'] }}">Trang chủ</a></li>
        <li><a href="{{ $navUrls['catalogue'] }}">Sản phẩm</a></li>
        <li aria-current="page">{{ $product['name'] }}</li>
    </ol>
</nav>

<section class="product-detail__intro" aria-labelledby="product-name">
    <div class="container product-detail__layout">
        <div class="product-detail__overview">
            <header class="product-detail__heading">
                <div class="product-detail__labels">
                    <a class="product-detail__eyebrow" href="{{ $product['category']['url'] }}">Danh mục · {{ $product['category']['name'] }}</a>
                    @if($isDemo)<span class="product-detail__badge">Sản phẩm minh họa</span>@endif
                    @if($preview ?? false)<span class="product-detail__badge">Xem trước · {{ $statusLabels[$previewStatus] }}</span>@endif
                </div>
                <h1 id="product-name">{{ $product['name'] }}</h1>
                @if($product['unit'])<span class="product-detail__muted">Đơn vị: {{ $product['unit'] }}</span>@endif
            </header>

            @if($product['summary'])<p class="product-detail__summary">{{ $product['summary'] }}</p>@endif
        </div>

        <div class="product-detail__gallery" data-product-gallery>
            @if($mainImage)
                <figure class="product-detail__cover">
                    @include('public.partials.cover-image', [
                        'cover' => $mainImage,
                        'imageSizes' => '(max-width: 759px) calc(100vw - 32px), (max-width: 1200px) 48vw, 590px',
                        'imagePriority' => true,
                    ])
                    @if($isDemo)<figcaption>Ảnh minh họa</figcaption>@endif
                </figure>
            @else
                <div class="product-detail__cover product-detail__image-placeholder">Chưa có ảnh sản phẩm</div>
            @endif

            @if(count($gallery) > 1)
                <ul class="product-detail__thumbnails" aria-label="Chọn ảnh sản phẩm">
                    @foreach($gallery as $image)
                        <li>
                            <a href="{{ $image['url'] }}" target="_blank" rel="noopener"
                                aria-label="Xem ảnh {{ $loop->iteration }}: {{ $image['alt'] }}"
                                @if($loop->first) aria-current="true" @endif
                                data-gallery-image data-gallery-srcset="{{ implode(', ', $image['srcset'] ?? []) }}">
                                @include('public.partials.cover-image', ['cover' => $image, 'imageSizes' => '112px', 'imageLazy' => true])
                            </a>
                        </li>
                    @endforeach
                </ul>
                <span class="sr-only" data-gallery-status aria-live="polite"></span>
            @endif
        </div>

        <div class="product-detail__details">
            @if($product['catalogueUrl'])
                <div class="product-detail__catalogue">
                    <span class="product-detail__file-mark" aria-hidden="true">PDF</span>
                    <div>
                        <p>Catalogue kỹ thuật</p>
                        <small>Tài liệu tham khảo quy cách sản phẩm</small>
                    </div>
                    <a class="btn btn--outline" href="{{ $product['catalogueUrl'] }}" target="_blank" rel="noopener">Xem catalogue PDF</a>
                </div>
            @endif

            @if($quoteUrl)
                <form id="product-quote" action="{{ $quoteUrl }}" method="GET">
                    <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                    <button class="btn btn--gold" type="submit">Nhận báo giá</button>
                </form>
            @endif
        </div>

        @if($product['bodyHtml'])
            <section class="product-detail__description" aria-labelledby="product-description-title">
                <h2 id="product-description-title">Thông tin sản phẩm</h2>
                <div class="prose article-prose">{!! $product['bodyHtml'] !!}</div>
            </section>
        @endif
    </div>
</section>

@endsection
