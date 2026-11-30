@extends('layouts.public')
@section('title', $title.' · Bani Group')

@section('content')
<header class="page-hero page-hero--compact">
    <div class="container">
        <h1 class="page-hero__title">{{ $title }}</h1>
    </div>
</header>
<section class="page-section">
    <div class="container">
        @if(isset($areas) && $areas->isNotEmpty())
            <form method="GET" action="{{ route('website.projects') }}" class="filter-form">
                <label class="form-label">Lĩnh vực
                    <select name="linh_vuc" class="form-select">
                        <option value="">Tất cả lĩnh vực</option>
                        @foreach($areas as $area)
                            <option value="{{ $area->slug }}" @selected($activeArea === $area->slug)>{{ $area->name }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="btn btn--navy">Lọc dự án</button>
                @if($activeArea)<a href="{{ route('website.projects') }}">Xóa lọc</a>@endif
            </form>
        @endif

        @if(count($items))
            @include('public.content.cards', ['cards' => $items])
            @if($items instanceof \Illuminate\Contracts\Pagination\Paginator)
                @include('partials.pagination', ['paginator' => $items])
            @endif
        @else
            <div class="empty-state">
                <p>{{ $empty }}</p>
                <a href="{{ route('inquiries.contact') }}" class="btn btn--navy">Liên hệ tư vấn</a>
            </div>
        @endif
    </div>
</section>
@endsection
