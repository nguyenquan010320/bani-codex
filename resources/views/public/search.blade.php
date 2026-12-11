@extends('layouts.public')
@section('title', 'Tìm kiếm · '.$siteBrand['name'])
@section('body-class', 'bani-public editorial-page')

@section('content')
    @include('public.partials.intro', [
        'label' => 'Sản phẩm, dự án và tin tức',
        'heading' => 'Tìm kiếm trên website',
    ])

    <section class="container editorial-section">
        <form class="search-page-form" role="search" aria-label="Tìm kiếm nội dung" action="{{ route('website.search') }}" method="get">
            <label for="search-query">Từ khóa</label>
            <div class="search-page-form__row">
                <input id="search-query" name="q" type="search" class="form-input" value="{{ $searchTerm }}"
                    placeholder="Tìm kiếm trên website" maxlength="120" required>
                <button type="submit" class="btn btn--gold">Tìm kiếm</button>
            </div>
        </form>

        @if($results === null)
            <p class="search-page-summary">Nhập từ khóa để tìm sản phẩm, dự án hoặc tin tức.</p>
        @elseif($results->isEmpty())
            <div class="editorial-card editorial-empty">
                <p>Không tìm thấy kết quả cho “{{ $searchTerm }}”.</p>
                <p>Thử từ khóa ngắn hơn hoặc kiểm tra chính tả.</p>
            </div>
        @else
            <p class="search-page-summary">{{ $results->total() }} kết quả cho “{{ $searchTerm }}”</p>
            <ol class="search-results">
                @foreach($results as $result)
                    <li class="editorial-card editorial-card__copy">
                        <p class="editorial-label">{{ $result['label'] }}</p>
                        <h2><a href="{{ $result['url'] }}">{{ $result['title'] }}</a></h2>
                        @if($result['summary'])
                            <p>{{ $result['summary'] }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
            @include('partials.pagination', ['paginator' => $results])
        @endif
    </section>
@endsection
