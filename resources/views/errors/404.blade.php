@extends('backend.layout')
@section('title', 'Không tìm thấy trang')
@section('content')
    <p>Đường dẫn này hiện không mở được.</p>
    <a href="{{ route('catalogue.index') }}">Quay lại sản phẩm</a>
    <a href="{{ route('inquiries.contact') }}">Liên hệ tư vấn</a>
@endsection
