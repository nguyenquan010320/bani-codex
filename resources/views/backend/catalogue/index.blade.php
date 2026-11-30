@extends('backend.layout')
@section('title', $activeCategory['name'] ?? 'Sản phẩm')
@section('content')
    @if($activeCategory['description'] ?? null)
        <p>{{ $activeCategory['description'] }}</p>
    @endif
    <nav aria-label="Nhóm sản phẩm">
        <a href="{{ route('catalogue.index') }}">Tất cả sản phẩm</a>
        @foreach($categories as $category)
            <a href="{{ $category['url'] }}" @if($category['isCurrent']) aria-current="page" @endif>{{ $category['name'] }}</a>
        @endforeach
    </nav>
    @forelse($products as $product)
        <article>
            @if($product['cover'])
                <img src="{{ $product['cover']['url'] }}" alt="{{ $product['cover']['alt'] }}" width="160">
            @endif
            <h2><a href="{{ $product['url'] }}">{{ $product['name'] }}</a></h2>
            @if($product['summary']) <p>{{ $product['summary'] }}</p> @endif
        </article>
    @empty
        <p>{{ $activeCategory ? 'Chưa có sản phẩm trong nhóm này.' : 'Chưa có sản phẩm.' }}</p>
        <a href="{{ route('inquiries.contact') }}">Liên hệ tư vấn</a>
    @endforelse
    {{ $products->links() }}
@endsection
