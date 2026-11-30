@extends('layouts.public')

@section('title', !empty($activeCategory) ? $activeCategory['name'] . ' — Bani Group' : 'Catalogue bê tông khí chưng áp — Bani Group')

@section('content')
<section class="page-hero">
    <div class="container">
        <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
            <ol class="breadcrumb__list">
                <li class="breadcrumb__item">
                    @if (!empty($activeCategory))
                        <a href="{{ $navUrls['catalogue'] ?? '/san-pham' }}" class="breadcrumb__link">Sản phẩm</a>
                    @else
                        <span class="breadcrumb__current" aria-current="page">Sản phẩm</span>
                    @endif
                </li>
                @if (!empty($activeCategory))
                    <li class="breadcrumb__item">
                        <span class="breadcrumb__current" aria-current="page">{{ $activeCategory['name'] }}</span>
                    </li>
                @endif
            </ol>
        </nav>

        <div class="page-hero__eyebrow">
            <span>Catalogue sản phẩm</span>
            @if (!empty($isDemoData))
                <span class="demo-pill">Dữ liệu minh họa</span>
            @endif
        </div>
        <h1 class="page-hero__title">
            {{ !empty($activeCategory) ? $activeCategory['name'] : 'Bê tông khí chưng áp Bani Group' }}
        </h1>
        @if (!empty($activeCategory['description']))
            <p class="page-hero__desc">{{ $activeCategory['description'] }}</p>
        @else
            <p class="page-hero__desc">Chọn sản phẩm và quy cách phù hợp để gửi yêu cầu báo giá trực tiếp tới đội ngũ kinh doanh Bani Group.</p>
        @endif
    </div>
</section>

<section class="page-section">
    <div class="container">
        @if (!empty($categories))
            <nav class="category-tabs" aria-label="Nhóm sản phẩm">
                <a href="{{ $navUrls['catalogue'] ?? '/san-pham' }}" class="category-tab" @if (empty($activeCategory)) aria-current="page" @endif>
                    Tất cả sản phẩm
                </a>
                @foreach ($categories as $category)
                    <a href="{{ $category['url'] }}" class="category-tab" @if (!empty($category['isCurrent'])) aria-current="page" @endif>
                        {{ $category['name'] }}
                    </a>
                @endforeach
            </nav>
        @endif

        @if (count($products) > 0)
            <div class="product-grid">
                @foreach ($products as $item)
                    <article class="product-card {{ empty($item['cover']) ? 'product-card--text-only' : '' }}">
                        @if (!empty($item['cover']['url']))
                            <a href="{{ $item['url'] }}" class="product-card__media" tabindex="-1" aria-hidden="true">
                                <img src="{{ $item['cover']['url'] }}" alt="{{ $item['cover']['alt'] ?? $item['name'] }}" loading="lazy">
                            </a>
                        @endif
                        <div class="product-card__body">
                            @if (!empty($item['isDemo']))
                                <span class="demo-pill demo-pill--light">Dữ liệu minh họa</span>
                            @endif
                            @if (!empty($item['badge']))
                                <div style="margin-bottom:0.5rem;">
                                    <span class="badge badge--navy">{{ $item['badge'] }}</span>
                                </div>
                            @endif
                            <h2 class="product-card__title">
                                <a href="{{ $item['url'] }}">{{ $item['name'] }}</a>
                            </h2>
                            @if (!empty($item['summary']))
                                <p class="product-card__summary">{{ $item['summary'] }}</p>
                            @endif
                            <div class="product-card__footer">
                                <a href="{{ $item['url'] }}" class="product-card__cta">
                                    Xem chi tiết &amp; nhận báo giá
                                    <span aria-hidden="true">→</span>
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            @if (is_object($products) && method_exists($products, 'hasPages') && $products->hasPages())
                <nav class="pagination" aria-label="Phân trang danh sách sản phẩm">
                    <span class="pagination__info">
                        Trang {{ $products->currentPage() }} / {{ $products->lastPage() }} ({{ $products->total() }} sản phẩm)
                    </span>
                    <div class="pagination__links">
                        @if ($products->previousPageUrl())
                            <a href="{{ $products->previousPageUrl() }}" class="pagination__link">Trước</a>
                        @else
                            <span class="pagination__link" aria-disabled="true">Trước</span>
                        @endif

                        @for ($page = 1; $page <= $products->lastPage(); $page++)
                            <a href="{{ $products->url($page) }}" class="pagination__link" @if ($page === $products->currentPage()) aria-current="page" @endif>
                                {{ $page }}
                            </a>
                        @endfor

                        @if ($products->nextPageUrl())
                            <a href="{{ $products->nextPageUrl() }}" class="pagination__link">Sau</a>
                        @else
                            <span class="pagination__link" aria-disabled="true">Sau</span>
                        @endif
                    </div>
                </nav>
            @endif
        @else
            <div class="empty-state" role="status">
                <h2 class="empty-state__title">Chưa có sản phẩm trong nhóm này</h2>
                <p class="empty-state__desc">
                    Danh mục đang được cập nhật nội dung chính thức. Nếu bạn đang cần báo giá cho vật liệu bê tông khí chưng áp, đội ngũ Bani Group sẵn sàng tư vấn trực tiếp.
                </p>
                <div class="row-wrap" style="justify-content:center;">
                    <a href="{{ $contactUrl ?? '/lien-he' }}" class="btn btn--gold">Liên hệ tư vấn</a>
                    @if (!empty($activeCategory))
                        <a href="{{ $navUrls['catalogue'] ?? '/san-pham' }}" class="btn btn--outline">Xem tất cả sản phẩm</a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
