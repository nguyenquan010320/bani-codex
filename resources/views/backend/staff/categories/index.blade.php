@extends('backend.layout')
@section('title', 'Nhóm sản phẩm')
@section('content')
    <h2>Tạo nhóm</h2>
    @include('backend.staff.categories.form', ['category' => null, 'action' => $createUrl])
    @foreach($categories as $category)
        <h2>{{ $category->name }}</h2>
        @include('backend.staff.categories.form', ['action' => $updateUrls[$category->id]])
    @endforeach
    {{ $categories->links() }}
@endsection
