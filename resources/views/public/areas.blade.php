@extends('layouts.public')

@section('title', 'Lĩnh vực hoạt động · Bani Group')
@section('body-class', 'bani-public areas-page')

@section('content')
    <section class="areas-intro" aria-labelledby="areas-title">
        <div class="container areas-intro__inner">
            <div>
                <p class="areas-intro__label">{{ $areaCount ? $areaCount.' lĩnh vực hoạt động' : 'Lĩnh vực hoạt động' }}</p>
                <h1 id="areas-title">Vật liệu chủ đạo &amp; Hệ sinh thái bổ trợ</h1>
            </div>
        </div>
    </section>

    <div class="container areas-list">
        @if($primaryArea)
            <article class="areas-card areas-card--primary">
                @include('public.areas-media', ['item' => $primaryArea, 'featured' => true])
                <div class="areas-card__body">
                    <p class="home-badge">Lĩnh vực chủ đạo</p>
                    <h2><a class="card-title-link" href="{{ $primaryArea['url'] }}">{{ $primaryArea['title'] }}</a></h2>
                    @if($primaryArea['summary'])<p class="areas-card__summary">{{ $primaryArea['summary'] }}</p>@endif
                    <a href="{{ $primaryArea['url'] }}" class="btn btn--gold">Xem chi tiết lĩnh vực<span class="sr-only"> · {{ $primaryArea['title'] }}</span></a>
                </div>
            </article>
        @endif

        @if($areas->isNotEmpty())
            <div class="areas-grid">
                @foreach($areas as $area)
                    <article class="areas-card">
                        @include('public.areas-media', ['item' => $area, 'featured' => false])
                        <div class="areas-card__body">
                            <p class="areas-card__label">{{ $primaryArea ? 'Lĩnh vực bổ trợ' : 'Lĩnh vực hoạt động' }}</p>
                            <h2><a class="card-title-link" href="{{ $area['url'] }}">{{ $area['title'] }}</a></h2>
                            @if($area['summary'])<p class="areas-card__summary">{{ $area['summary'] }}</p>@endif
                        </div>
                        <a href="{{ $area['url'] }}" class="areas-card__link">Xem chi tiết lĩnh vực<span class="sr-only"> · {{ $area['title'] }}</span></a>
                    </article>
                @endforeach
            </div>
        @elseif(!$primaryArea)
            <p class="home-card home-empty">Chưa có lĩnh vực được công bố.</p>
        @endif
    </div>
@endsection
