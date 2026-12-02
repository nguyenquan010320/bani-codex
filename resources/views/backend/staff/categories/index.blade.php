@extends('layouts.admin')
@section('title', 'Nhóm sản phẩm')
@section('content')
<section class="page-section">
    <div class="container">
    <div class="admin-page-head"><h1 class="admin-page-head__title">Nhóm sản phẩm</h1></div>
    @include('partials.staff-feedback')
    <h2>Tạo nhóm</h2>
    @include('backend.staff.categories.form', ['category' => null, 'action' => $createUrl])
    @foreach($categories as $category)
        <h2 id="nhom-{{ $category->id }}" class="category-edit-heading">{{ $category->name }}</h2>
        @include('backend.staff.categories.form', ['action' => $updateUrls[$category->id]])
    @endforeach
@include('partials.pagination', ['paginator' => $categories])
    </div>
</section>
@endsection
