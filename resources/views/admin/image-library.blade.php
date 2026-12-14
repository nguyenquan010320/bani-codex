@extends('layouts.admin')

@section('title', 'Thư viện ảnh')

@section('content')
    <section class="page-section">
        <div class="container">
            <div class="admin-page-head">
                <h1 class="admin-page-head__title">Thư viện ảnh</h1>
            </div>
            <p>Tải ảnh lên để dùng lại trong các bài Giới thiệu, Lĩnh vực và Sản phẩm. Bạn có thể xóa ảnh chưa gắn với bài đã lưu.</p>
            @include('admin.content.image-library-panel')
        </div>
    </section>
@endsection
