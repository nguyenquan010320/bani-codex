<aside class="quote-summary" aria-labelledby="quote-heading">
    <header class="quote-summary__heading">
        <h1 id="quote-heading">Gửi yêu cầu báo giá</h1>
    </header>

    @if ($product)
        <div class="quote-summary__card">
            <div class="quote-summary__product">
                <div class="quote-summary__media">
                    @if ($product['cover'])
                        @include('public.partials.cover-image', [
                            'cover' => $product['cover'], 'imageSizes' => '100px', 'imageClass' => 'quote-summary__image',
                            'imageWidth' => 100, 'imageHeight' => 100,
                        ])
                    @else
                        <span class="quote-summary__image quote-summary__placeholder">Chưa có ảnh sản phẩm</span>
                    @endif
                </div>
                <div class="quote-summary__text">
                    <p class="quote-summary__label">Sản phẩm đã chọn</p>
                    <p class="quote-summary__name" id="quote-selected-product">{{ $product['name'] }}</p>
                    @if ($product['isDemo'])
                        <span class="quote-summary__demo">Sản phẩm minh họa</span>
                    @endif
                </div>
            </div>

            @php($selectedUnit = $selectedVariant['effectiveUnit'] ?? $product['unit'])
            <dl class="quote-summary__facts">
                @if ($hasVariantOptions)
                    <div>
                        <dt>Quy cách đã chọn</dt>
                        <dd data-quote-variant-summary aria-live="polite">{{ $selectedVariant['label'] ?? 'Chưa chọn quy cách' }}</dd>
                    </div>
                @else
                    <div>
                        <dt>Phạm vi báo giá</dt>
                        <dd>Báo giá cấp sản phẩm</dd>
                    </div>
                @endif
                <div data-quote-unit-row @unless($selectedUnit) hidden @endunless>
                    <dt>Đơn vị</dt>
                    <dd data-quote-unit data-default-unit="{{ $product['unit'] }}">{{ $selectedUnit }}</dd>
                </div>
            </dl>

            @foreach ($variantOptions as $variant)
                @if ($variant['specs'])
                    <dl class="quote-summary__specs" data-quote-variant-specs="{{ $variant['id'] }}" @unless($selectedVariantId === $variant['id']) hidden @endunless>
                        @foreach ($variant['specs'] as $spec)
                            <div>
                                <dt>{{ $spec['label'] }}</dt>
                                <dd>{{ $spec['value'] }}{{ !empty($spec['unit']) ? ' '.$spec['unit'] : '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            @endforeach

            <a class="quote-summary__link" href="{{ $product['url'] }}">Quay lại chi tiết sản phẩm</a>
        </div>

        <div class="quote-summary__general">
            <a class="quote-summary__link" href="{{ $contactUrl }}">Tư vấn chung cho nhiều sản phẩm</a>
        </div>
    @endif
</aside>
