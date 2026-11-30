@extends('backend.layout')
@section('title', $product['name'])
@section('content')
    @if($preview)
        <p role="status">Xem trước · {{ $previewStatus }}</p>
    @endif
    <nav aria-label="Đường dẫn điều hướng">
        <a href="{{ route('catalogue.index') }}">Sản phẩm</a>
        <a href="{{ $product['category']['url'] }}">{{ $product['category']['name'] }}</a>
    </nav>
    @if($product['cover'])
        <img src="{{ $product['cover']['url'] }}" alt="{{ $product['cover']['alt'] }}" width="320">
    @endif
    @if($product['summary']) <p>{{ $product['summary'] }}</p> @endif
    {!! $product['bodyHtml'] !!}
    @if($product['catalogueUrl'])
        <a href="{{ $product['catalogueUrl'] }}">Tải catalogue PDF</a>
    @endif
    @if($quoteUrl)
        <form method="GET" action="{{ $quoteUrl }}">
            <input type="hidden" name="product_id" value="{{ $product['id'] }}">
            @if($variants)
                <label for="product_variant_id">Quy cách</label>
                <select id="product_variant_id" name="product_variant_id" required>
                    <option value="">Chọn quy cách</option>
                    @foreach($variants as $variant)
                        <option value="{{ $variant['id'] }}">{{ $variant['label'] }}</option>
                    @endforeach
                </select>
            @endif
            <button>Nhận báo giá</button>
        </form>
    @endif
    @foreach($variants as $variant)
        @if($variant['specs'] || $variant['effectiveUnit'])
            <h2>{{ $variant['label'] }}</h2>
            @if($variant['effectiveUnit']) <p>Đơn vị: {{ $variant['effectiveUnit'] }}</p> @endif
            @if($variant['specs'])
                <dl>
                    @foreach($variant['specs'] as $spec)
                        <dt>{{ $spec['label'] }}</dt>
                        <dd>{{ $spec['value'] }} {{ $spec['unit'] ?? '' }}</dd>
                    @endforeach
                </dl>
            @endif
        @endif
    @endforeach
@endsection
