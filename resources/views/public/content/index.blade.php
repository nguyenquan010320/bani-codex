@extends('layouts.public')
@section('title', $title.' · Bani Group')
@section('body-class', 'bani-public editorial-page')

@section('content')
    @php($isProjects = isset($areas))
    @include('public.partials.intro', [
        'label' => $isProjects ? 'Hồ sơ công trình' : 'Bài viết và tài liệu',
        'heading' => $title,
    ])

    <section class="container editorial-section" aria-label="{{ $title }}">
        @if($isProjects)
            <nav class="editorial-filters" aria-label="Lọc dự án theo lĩnh vực">
                <a href="{{ route('website.projects') }}" @if(!$activeArea) aria-current="true" @endif>Tất cả lĩnh vực</a>
                @foreach($areas as $area)
                    <a href="{{ route('website.projects', ['linh_vuc' => $area->slug]) }}"
                        @if($activeArea === $area->slug) aria-current="true" @endif>{{ $area->name }}</a>
                @endforeach
            </nav>
        @endif

        @if(count($items))
            @include('public.content.editorial-cards', ['cards' => $items, 'isProjects' => $isProjects, 'label' => $isProjects ? 'Xem hồ sơ công trình' : 'Đọc bài viết'])
            @include('partials.pagination', ['paginator' => $items])
        @else
            <div class="editorial-card editorial-empty">
                <p>{{ $empty }}</p>
                <a href="{{ $isProjects && $activeArea ? route('website.projects') : route('inquiries.contact') }}" class="btn btn--gold">
                    {{ $isProjects && $activeArea ? 'Xóa lọc' : 'Liên hệ tư vấn' }}
                </a>
            </div>
        @endif
    </section>
@endsection
