@extends('layouts.public')

@section('title', $product['name'] . ' — Bani Group')
@section('body-class', 'bani-public product-detail-page')

@php
    $isDemo = $product['isDemo'];
    $showDemoImages = \App\Support\PublicReview::enabled()
        && in_array($product['slug'], ['minh-hoa-gach-aac', 'minh-hoa-tam-be-tong-khi'], true);
    $hasVariants = count($variants) > 0;
    $cover = $product['cover'];
    if ($showDemoImages && !$cover && ($illustration = config('bani-home-preview.product_images.'.$product['slug']))) {
        $cover = ['url' => asset($illustration), 'alt' => 'Ảnh minh họa '.$product['name']];
    }
    $gallery = $showDemoImages ? [
        ['url' => asset('illustrations/stitch-aac-closeup.jpg'), 'alt' => 'Bề mặt bê tông khí chưng áp minh họa'],
        ['url' => asset('illustrations/stitch-aac-installation.jpg'), 'alt' => 'Lắp dựng tấm bê tông khí chưng áp minh họa'],
    ] : [];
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
        <div class="product-detail__copy">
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

            @if($product['bodyHtml'])
                <section class="product-detail__description" aria-labelledby="product-description-title">
                    <h2 id="product-description-title">Thông tin sản phẩm</h2>
                    <div class="prose article-prose">{!! $product['bodyHtml'] !!}</div>
                </section>
            @endif

            @if($product['catalogueUrl'])
                <div class="product-detail__catalogue">
                    <span class="product-detail__file-mark" aria-hidden="true">PDF</span>
                    <div>
                        <p>Catalogue kỹ thuật</p>
                        <small>Tài liệu tham khảo quy cách sản phẩm</small>
                    </div>
                    <a class="btn btn--outline" href="{{ $product['catalogueUrl'] }}" download>Tải catalogue PDF</a>
                </div>
            @endif

            @if($quoteUrl || $hasVariants)
                <div class="product-detail__actions">
                    @if($quoteUrl)
                        <form id="product-quote" action="{{ $quoteUrl }}" method="GET">
                            <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                            <button class="btn btn--gold" type="submit">Nhận báo giá</button>
                        </form>
                    @endif
                    @if($hasVariants)
                        <a class="btn btn--outline" href="#bang-quy-cach">{{ $quoteUrl ? 'Chọn quy cách bên dưới' : 'Xem bảng quy cách' }}</a>
                    @endif
                </div>
            @endif
        </div>

        <div class="product-detail__gallery">
            @if($cover)
                <figure class="product-detail__cover">
                    @include('public.partials.cover-image', [
                        'imageSizes' => '(max-width: 767px) calc(100vw - 32px), (max-width: 1200px) 48vw, 576px',
                        'imagePriority' => true,
                    ])
                    @if($isDemo)<figcaption>Ảnh minh họa</figcaption>@endif
                </figure>
            @else
                <div class="product-detail__cover product-detail__image-placeholder">Chưa có ảnh sản phẩm</div>
            @endif

            @if($gallery)
                <div class="product-detail__gallery-extras">
                    @foreach($gallery as $image)
                        <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy">
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>

<section class="product-detail__specs" id="bang-quy-cach" aria-labelledby="product-specs-title">
    <div class="container">
        <div class="product-detail__specs-head">
            <div>
                <p class="product-detail__eyebrow">Thông số &amp; lựa chọn quy cách</p>
                <h2 id="product-specs-title">Bảng quy cách sản phẩm</h2>
            </div>

            @if($hasVariants && $quoteUrl)
                <div class="product-detail__variant-picker">
                    <label for="product-detail-variant">Quy cách sản phẩm</label>
                    <div class="product-detail__variant-controls">
                        <select id="product-detail-variant" name="product_variant_id" form="product-quote" class="form-select">
                            <option value="">Chọn quy cách</option>
                            @foreach($variants as $variant)
                                <option value="{{ $variant['id'] }}">{{ $variant['label'] }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn--gold product-detail__variant-cta" type="submit" form="product-quote" aria-label="Nhận báo giá quy cách đã chọn">Nhận báo giá</button>
                    </div>
                </div>
            @endif
        </div>

        @if($hasVariants)
            <div class="product-detail__table-box">
                <table class="product-detail__table" role="table" aria-labelledby="product-specs-title">
                    <thead role="rowgroup">
                        <tr role="row">
                            <th role="columnheader" scope="col">Quy cách</th>
                            <th role="columnheader" scope="col">Thông số kỹ thuật</th>
                            <th role="columnheader" scope="col">Đơn vị</th>
                            @if($quoteUrl)<th role="columnheader" scope="col">Thao tác</th>@endif
                        </tr>
                    </thead>
                    <tbody role="rowgroup">
                        @foreach($variants as $variant)
                            <tr role="row">
                                <th role="rowheader" scope="row">{{ $variant['label'] }}</th>
                                <td role="cell">
                                    @if($variant['specs'])
                                        <dl class="product-detail__measurements">
                                            @foreach($variant['specs'] as $spec)
                                                <div>
                                                    <dt>{{ $spec['label'] }}</dt>
                                                    <dd>{{ $spec['value'] }}{{ !empty($spec['unit']) ? ' '.$spec['unit'] : '' }}</dd>
                                                </div>
                                            @endforeach
                                        </dl>
                                    @else
                                        <span class="product-detail__muted">Chưa có thông số công khai</span>
                                    @endif
                                </td>
                                <td role="cell" class="product-detail__unit">
                                    <span class="product-detail__mobile-unit">Đơn vị: </span>{{ $variant['effectiveUnit'] ?? '—' }}
                                </td>
                                @if($quoteUrl)
                                    <td role="cell">
                                        <a class="btn btn--gold product-detail__variant-cta"
                                            href="{{ route('inquiries.quote', ['product_id' => $product['id'], 'product_variant_id' => $variant['id']]) }}">
                                            Nhận báo giá<span class="sr-only"> · {{ $variant['label'] }}</span>
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="product-detail__empty">
                <div>
                    <h3>Sản phẩm chưa niêm yết quy cách</h3>
                    @if($quoteUrl)
                        <p>Bạn vẫn có thể gửi yêu cầu báo giá cho sản phẩm này và ghi quy cách mong muốn trong nội dung yêu cầu.</p>
                    @endif
                </div>
                @if($quoteUrl)
                    <button class="btn btn--gold" type="submit" form="product-quote" aria-label="Nhận báo giá cấp sản phẩm">Nhận báo giá</button>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection
