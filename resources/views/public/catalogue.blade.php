@extends('layouts.public')

@section('title', ($activeCategory['name'] ?? 'Sản phẩm bê tông khí chưng áp').' — Bani Group')
@section('body-class', 'bani-public catalogue-page')

@section('content')
<section class="catalogue-hero" aria-labelledby="catalogue-title">
    <div class="container">
        <div class="catalogue-hero__copy">
            <p class="catalogue-hero__label">Danh mục vật liệu chủ đạo</p>
            <h1 id="catalogue-title">{{ $activeCategory['name'] ?? 'Sản phẩm Bê tông khí chưng áp' }}</h1>
            <p class="catalogue-hero__description">
                {{ ($activeCategory['description'] ?? null) ?: 'Chọn nhóm sản phẩm để xem thông tin ứng dụng, bảng quy cách và gửi yêu cầu báo giá tới đội ngũ Bani Group.' }}
            </p>
        </div>
    </div>
</section>

<section class="catalogue-listing" aria-label="Danh sách sản phẩm">
    <div class="container catalogue-listing__inner">
        <div class="catalogue-filters">
            @if ($categories)
                <nav class="category-tabs" aria-label="Nhóm sản phẩm">
                    <a href="{{ $navUrls['catalogue'] }}" class="category-tab" @if (!$activeCategory) aria-current="page" @endif>
                        Tất cả nhóm sản phẩm
                    </a>
                    @foreach ($categories as $category)
                        <a href="{{ $category['url'] }}" class="category-tab" @if ($category['isCurrent']) aria-current="page" @endif>
                            {{ $category['name'] }}
                        </a>
                    @endforeach
                </nav>
            @endif
            <p class="catalogue-filters__count">{{ $products->total() }} sản phẩm</p>
        </div>

        @if ($products->isNotEmpty())
            <div class="product-grid">
                @foreach ($products as $item)
                    <article class="product-card">
                        <div class="product-card__media">
                            @if ($item['cover'])
                                @include('public.partials.card-cover', [
                                    'cover' => $item['cover'], 'cardUrl' => $item['url'], 'cardTitle' => $item['name'],
                                    'imageSizes' => '(max-width: 767px) calc(100vw - 32px), (max-width: 1280px) 48vw, 590px',
                                ])
                            @else
                                <p class="product-card__placeholder">Chưa có ảnh sản phẩm</p>
                            @endif
                        </div>
                        <div class="product-card__body">
                            <div class="product-card__labels">
                                <span class="product-card__category">{{ $item['categoryName'] }}</span>
                                @if ($item['isDemo'])
                                    <span class="product-card__demo">Sản phẩm minh họa</span>
                                @endif
                            </div>
                            <h2 class="product-card__title"><a class="card-title-link" href="{{ $item['url'] }}">{{ $item['name'] }}</a></h2>
                            @if ($item['summary'])
                                <p class="product-card__summary">{{ $item['summary'] }}</p>
                            @endif
                        </div>
                        <footer class="product-card__footer">
                            <a href="{{ $item['url'] }}" class="btn btn--outline product-card__cta">
                                Xem chi tiết<span class="sr-only"> {{ $item['name'] }}</span>
                                <span class="home-icon" aria-hidden="true">arrow_forward</span>
                            </a>
                            <a href="{{ $item['quoteUrl'] }}" class="btn btn--gold product-card__quote">
                                Nhận báo giá<span class="sr-only"> {{ $item['name'] }}</span>
                            </a>
                        </footer>
                    </article>
                @endforeach
            </div>

            @if ($products->hasPages())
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
                <h2 class="empty-state__title">{{ $activeCategory ? 'Chưa có sản phẩm trong nhóm này' : 'Chưa có sản phẩm được công bố' }}</h2>
                <p class="empty-state__desc">
                    Danh mục đang được cập nhật nội dung chính thức. Nếu bạn đang cần báo giá cho vật liệu bê tông khí chưng áp, đội ngũ Bani Group sẵn sàng tư vấn trực tiếp.
                </p>
                <div class="row-wrap catalogue-empty__actions">
                    <a href="{{ $contactUrl }}" class="btn btn--gold">Liên hệ tư vấn</a>
                    @if ($activeCategory)
                        <a href="{{ $navUrls['catalogue'] }}" class="btn btn--outline">Xem tất cả sản phẩm</a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
