@extends('backend.layout')
@section('title', 'Quản trị sản phẩm')
@section('content')
    <a href="{{ $createUrl }}">Tạo sản phẩm</a>
    <form method="GET" action="{{ route('staff.products.index') }}">
        <label>Trạng thái
            <select name="status">
                <option value="">Tất cả</option>
                @foreach($statuses as $value)
                    <option value="{{ $value }}" @selected($status === $value)>{{ ['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'][$value] }}</option>
                @endforeach
            </select>
        </label>
        <button>Lọc</button>
    </form>
    @forelse($products as $item)
        <p>
            <a href="{{ route('staff.products.edit', $item) }}">{{ $item->name }}</a>
            · {{ $item->category->name }}
            · {{ ['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'][$item->status] }}
            @if($item->published_at) · {{ $item->published_at->copy()->tz(config('bani.display_timezone'))->format('d/m/Y') }} @endif
        </p>
    @empty
        <p>Chưa có sản phẩm phù hợp.</p>
    @endforelse
    {{ $products->links() }}
@endsection
