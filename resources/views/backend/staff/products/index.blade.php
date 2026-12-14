@extends('layouts.admin')
@section('title', 'Quản trị sản phẩm')
@section('content')
<section class="page-section">
    <div class="container">
    <div class="admin-page-head">
        <h1 class="admin-page-head__title">Quản trị sản phẩm</h1>
        <a class="btn btn--gold" href="{{ $createUrl }}">Tạo sản phẩm</a>
    </div>
    @include('partials.staff-feedback')
    <form class="filter-form" method="GET" action="{{ route('staff.products.index') }}">
        <label>Trạng thái
            <select class="form-select" name="status">
                <option value="">Tất cả</option>
                @foreach($statuses as $value)
                    <option value="{{ $value }}" @selected($status === $value)>{{ ['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'][$value] }}</option>
                @endforeach
            </select>
        </label>
        <button class="btn btn--navy">Lọc</button>
    </form>
    @forelse($products as $item)
        <article class="admin-row">
            <a href="{{ route('staff.products.edit', $item) }}">{{ $item->name }}</a>
            · {{ $item->category->name }}
            · {{ ['draft' => 'Nháp', 'published' => 'Đã xuất bản', 'hidden' => 'Đã ẩn'][$item->status] }}
            @if($item->published_at) · {{ $item->published_at->copy()->tz(config('bani.display_timezone'))->format('d/m/Y') }} @endif
        </article>
    @empty
        <p>Chưa có sản phẩm phù hợp.</p>
    @endforelse
@include('partials.pagination', ['paginator' => $products])
    </div>
</section>
@endsection
