<section class="home-section" id="san-pham" aria-labelledby="home-products-title">
    <div class="container">
        @include('public.partials.home-showcase-heading', [
            'headingId' => 'home-products-title', 'heading' => $copy['products_heading']['value'],
        ])
        @if($products->isNotEmpty())
            <div class="home-grid">
                @foreach($products as $product)
                    <article class="home-featured-product home-linked-card">
                        <figure class="home-media home-featured-product__media">
                            @if($product['cover'])
                                @include('public.partials.card-cover', [
                                    'cover' => $product['cover'], 'cardUrl' => $product['url'], 'cardTitle' => $product['name'],
                                    'imageSizes' => '(max-width: 1023px) calc(100vw - 32px), (max-width: 1279px) 32vw, 390px',
                                    'imageWidth' => 600, 'imageHeight' => 400,
                                ])
                            @else
                                <div class="home-item__placeholder">Chưa có ảnh sản phẩm</div>
                            @endif
                            @if($product['isDemo'])<figcaption>Sản phẩm minh họa</figcaption>@endif
                        </figure>
                        <h3 data-contact-dock-avoid><a href="{{ $product['url'] }}">{{ $product['name'] }}</a></h3>
                    </article>
                @endforeach
            </div>
        @else
            <p class="home-card home-empty">Chưa có sản phẩm được công bố.</p>
        @endif
    </div>
</section>
