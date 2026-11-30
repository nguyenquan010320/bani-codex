@extends('layouts.public')

@section('title', $product['name'] . ' — Bani Group')

@section('content')
@php
    $hasCover = !empty($product['cover']['url']);
    $hasVariants = !empty($variants) && count($variants) > 0;
    $variantsWithSpecs = [];
    if ($hasVariants) {
        foreach ($variants as $v) {
            if (!empty($v['specs'])) {
                $variantsWithSpecs[] = $v;
            }
        }
    }
    $hasSpecs = count($variantsWithSpecs) > 0;
    $defaultUnit = $product['unit'] ?? null;
@endphp

<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
            <ol class="breadcrumb__list">
                <li class="breadcrumb__item">
                    <a href="{{ $navUrls['catalogue'] ?? '/san-pham' }}" class="breadcrumb__link">Sản phẩm</a>
                </li>
                @if (!empty($product['category']))
                    <li class="breadcrumb__item">
                        <a href="{{ $product['category']['url'] }}" class="breadcrumb__link">{{ $product['category']['name'] }}</a>
                    </li>
                @endif
                <li class="breadcrumb__item">
                    <span class="breadcrumb__current" aria-current="page">{{ $product['name'] }}</span>
                </li>
            </ol>
        </nav>

        <div class="page-hero__eyebrow">
            <span>{{ $product['category']['name'] ?? 'Bê tông khí chưng áp' }}</span>
            @if (!empty($product['isDemo']))
                <span class="demo-pill">Dữ liệu minh họa</span>
            @endif
        </div>
        @if($preview ?? false)
            <p class="demo-pill">Xem trước · {{ $statusLabels[$previewStatus] }}</p>
        @endif
        <h1 class="page-hero__title">{{ $product['name'] }}</h1>
        @if (!empty($product['summary']))
            <p class="page-hero__desc">{{ $product['summary'] }}</p>
        @endif
    </div>
</section>

<section class="page-section" data-product-detail-root>
    <div class="container stack-lg">
        <div class="product-layout {{ $hasCover ? 'product-layout--has-media' : '' }}">
            @if ($hasCover)
                <figure class="product-media mt-0 mb-0">
                    <img src="{{ $product['cover']['url'] }}" alt="{{ $product['cover']['alt'] ?? $product['name'] }}" class="product-media__img">
                    <figcaption class="product-media__caption">
                        <span>{{ $product['cover']['alt'] ?? $product['name'] }}</span>
                        @if (!empty($product['isDemo']))
                            <span class="demo-pill demo-pill--light">Ảnh minh họa</span>
                        @endif
                    </figcaption>
                </figure>
            @endif

            <div class="stack-md">
                @if($quoteUrl || $product['catalogueUrl'])<div class="quote-box">
                    <div class="quote-box__head">
                        <h2 class="quote-box__title">
                            @if ($hasVariants)
                                Chọn quy cách &amp; nhận báo giá
                            @else
                                Yêu cầu báo giá sản phẩm
                            @endif
                        </h2>
                        <span
                            class="quote-box__unit"
                            data-effective-unit
                            data-default-unit="{{ $defaultUnit ?? '' }}"
                            @if (empty($defaultUnit)) hidden @endif
                        >
                            @if (!empty($defaultUnit))
                                Đơn vị: {{ $defaultUnit }}
                            @endif
                        </span>
                    </div>

                    @if($quoteUrl)<form action="{{ $quoteUrl }}" method="GET" class="stack-sm">
                        <input type="hidden" name="product_id" value="{{ $product['id'] }}">

                        @if ($hasVariants)
                            <div class="quote-selector-row quote-selector-row--with-select">
                                <div class="form-group">
                                    <label for="product_variant_id" class="form-label">
                                        Quy cách sản phẩm
                                    </label>
                                    <select
                                        id="product_variant_id"
                                        name="product_variant_id"
                                        class="form-select"
                                        data-variant-select
                                        data-variant-scope="[data-product-detail-root]"
                                    >
                                        <option value="">Chọn quy cách</option>
                                        @foreach ($variants as $variant)
                                            <option value="{{ $variant['id'] }}">
                                                {{ $variant['label'] }}@if (!empty($variant['effectiveUnit'])) ({{ $variant['effectiveUnit'] }})@endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <button type="submit" class="btn btn--gold btn--lg btn--full">
                                        Nhận báo giá
                                    </button>
                                </div>
                            </div>
                        @else
                            <p class="quote-box__note">
                                Sản phẩm hiện chưa có bảng quy cách tách riêng. Bạn có thể gửi yêu cầu báo giá trực tiếp ở cấp sản phẩm và ghi thêm khối lượng hoặc yêu cầu kỹ thuật ở bước tiếp theo.
                            </p>
                            <div class="quote-selector-row">
                                <button type="submit" class="btn btn--gold btn--lg">
                                    Nhận báo giá
                                </button>
                            </div>
                        @endif
                    </form>@endif

                    <div class="quote-box__extras">
                        @if($quoteUrl)<span>Bani Group phản hồi qua điện thoại hoặc email bạn cung cấp.</span>@endif
                        @if (!empty($product['catalogueUrl']))
                            <a href="{{ $product['catalogueUrl'] }}" class="btn btn--outline-light btn--sm" target="_blank" rel="noopener">
                                Tải catalogue PDF
                            </a>
                        @endif
                    </div>
                </div>@endif

                @if (!empty($product['bodyHtml']))
                    <div class="card">
                        <h2 class="card__title">Thông tin sản phẩm</h2>
                        <div class="prose">
                            {!! $product['bodyHtml'] !!}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if ($hasSpecs)
            <section class="specs-section" aria-labelledby="specs-heading">
                <div class="specs-header">
                    <div>
                        <h2 id="specs-heading" class="specs-header__title">Thông số kỹ thuật theo quy cách</h2>
                        <p class="specs-header__hint" data-variant-spec-hint>
                            Tất cả quy cách đang công khai được hiển thị bên dưới để bạn dễ đối chiếu.
                        </p>
                    </div>
                    @if (!empty($product['isDemo']))
                        <span class="demo-pill demo-pill--light">Thông số minh họa</span>
                    @endif
                </div>

                @foreach ($variantsWithSpecs as $variant)
                    <div
                        class="variant-spec-block"
                        data-variant-spec-block="{{ $variant['id'] }}"
                        data-variant-label="{{ $variant['label'] }}"
                        data-variant-unit="{{ $variant['effectiveUnit'] ?? ($defaultUnit ?? '') }}"
                    >
                        <div class="variant-spec-block__head">
                            <h3 class="variant-spec-block__name">{{ $variant['label'] }}</h3>
                            @if (!empty($variant['effectiveUnit']))
                                <span class="badge badge--navy">Đơn vị: {{ $variant['effectiveUnit'] }}</span>
                            @endif
                        </div>
                        <div class="specs-table-wrap">
                            <table class="specs-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Thông số</th>
                                        <th scope="col">Giá trị</th>
                                        <th scope="col">Đơn vị</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($variant['specs'] as $spec)
                                        <tr>
                                            <th scope="row">{{ $spec['label'] }}</th>
                                            <td class="specs-table__val">{{ $spec['value'] }}</td>
                                            <td class="specs-table__unit">{{ !empty($spec['unit']) ? $spec['unit'] : '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
    </div>
</section>
@endsection
