@extends('backend.layout')
@section('title', 'Đã tiếp nhận yêu cầu')
@section('content')
    <p>Bani Group đã nhận yêu cầu của bạn.</p>
    <p>Mã yêu cầu <strong>{{ $code }}</strong></p>
    <a href="{{ $catalogueUrl }}">Quay lại sản phẩm</a>
@endsection
