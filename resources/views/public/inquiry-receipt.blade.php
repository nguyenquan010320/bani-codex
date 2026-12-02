@extends('layouts.public')
@section('title', 'Đã tiếp nhận yêu cầu ' . $code . ' — Bani Group')
@section('body-class', 'bani-public editorial-page')

@section('content')
    <section class="container editorial-section">
        <div class="editorial-card editorial-status" role="status">
            <div class="editorial-status__mark" aria-hidden="true">✓</div>
            <h1 class="editorial-heading">Bani Group đã nhận yêu cầu của bạn</h1>
            <p>Nhân viên sẽ phản hồi qua thông tin liên hệ bạn đã cung cấp.</p>
            <p class="editorial-code"><span>Mã yêu cầu</span> <strong>{{ $code }}</strong></p>
            <div class="editorial-actions">
                <a href="{{ $catalogueUrl }}" class="btn btn--gold">Quay lại sản phẩm</a>
            </div>
        </div>
    </section>
@endsection
