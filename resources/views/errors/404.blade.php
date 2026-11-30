@extends('layouts.public')
@section('title', 'Không tìm thấy trang · Bani Group')
@section('content')
<section class="page-section">
    <div class="container empty-state">
        <h1>Không tìm thấy trang</h1>
        <div class="home-actions">
            <a class="btn btn--navy" href="{{ route('catalogue.index') }}">Quay lại sản phẩm</a>
            <a class="btn btn--outline" href="{{ route('inquiries.contact') }}">Liên hệ tư vấn</a>
        </div>
    </div>
</section>
@endsection
