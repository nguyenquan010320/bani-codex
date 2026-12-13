@extends('layouts.public')
@section('title', $article['title'].' · Bani Group')
@section('body-class', 'bani-public editorial-page')

@section('content')
    <header class="editorial-about-hero">
        <div class="container editorial-about-hero__inner">
            <div>
                @if(!empty($article['previewStatus']))
                    <a class="editorial-intro__back" href="{{ $backUrl }}">Quay lại chỉnh sửa</a>
                    <p class="demo-pill">Xem trước · {{ $statusLabels[$article['previewStatus']] }}</p>
                @else
                    <p class="areas-intro__label">Giới thiệu</p>
                @endif
                <h1 class="editorial-heading">{{ $article['title'] }}</h1>
                <div class="editorial-about-hero__taglines">
                    <p lang="en">CONSTRUCTION &amp; INTERIOR</p>
                    <p>KIẾN TẠO KHÔNG GIAN, NÂNG TẦM GIÁ TRỊ</p>
                </div>
            </div>
            @if($siteBrand['logoUrl'])
                <div class="editorial-about-hero__media">
                    <img src="{{ $siteBrand['logoUrl'] }}" alt="Logo {{ $siteBrand['name'] }}">
                </div>
            @endif
        </div>
    </header>
    <section class="editorial-about-content">
        <div class="container editorial-section">
            <h2 class="editorial-heading">Giá trị đồng hành cùng công trình</h2>
            <div class="prose article-prose">{!! $article['bodyHtml'] !!}</div>
            <div class="editorial-grid">
                <a class="editorial-card editorial-card__copy" href="{{ $navUrls['catalogue'] }}">Vật liệu bê tông khí chưng áp</a>
                <a class="editorial-card editorial-card__copy" href="{{ $navUrls['areas'] }}">Hệ sinh thái Bani Group</a>
                <a class="editorial-card editorial-card__copy" href="{{ $navUrls['contact'] }}">Liên hệ tư vấn</a>
            </div>
        </div>
    </section>
    <div class="container editorial-section">
        <div class="editorial-card editorial-cta">
            <h2 class="editorial-heading">Tìm hiểu danh mục vật liệu</h2>
            <a href="{{ $navUrls['catalogue'] }}" class="btn btn--gold">Xem danh mục sản phẩm</a>
        </div>
    </div>
@endsection
