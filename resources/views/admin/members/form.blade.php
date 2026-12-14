@extends('layouts.admin')
@section('title', ($member ? 'Sửa ' : 'Thêm ').$directory->itemName().' · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <a href="{{ route($directory->routeName('index')) }}">{{ $directory->label() }}</a>
        <div class="admin-page-head">
            <h1 class="admin-page-head__title">{{ ($member ? 'Sửa ' : 'Thêm ').$directory->itemName() }}</h1>
        </div>
        @include('partials.staff-feedback')
        <form class="card editor-form" method="POST" enctype="multipart/form-data"
            action="{{ $member ? route($directory->routeName('update'), $member) : route($directory->routeName('store')) }}">
            @csrf
            <label class="form-label">Tên {{ $directory->itemName() }}
                <input class="form-input" name="name" value="{{ old('name', $member?->name) }}" maxlength="160" required>
            </label>
            <label class="form-label">Website (tùy chọn)
                <input class="form-input" type="url" name="website_url" placeholder="https://example.vn"
                    value="{{ old('website_url', $member?->website_url) }}" maxlength="2048">
            </label>
            <label class="form-label">Logo (tùy chọn)
                <input class="form-input" type="file" name="logo" accept="image/jpeg,image/png,image/webp" aria-describedby="member-logo-hint">
            </label>
            <p id="member-logo-hint">JPG, PNG hoặc WebP, tối đa 5 MB.</p>
            @if($member?->logo_file_id)
                <img class="member-admin-logo" src="{{ route($directory->routeName('logo'), ['member' => $member, 'file' => $member->logo_file_id]) }}"
                    alt="Logo {{ $member->name }}" width="144" height="90">
                <label class="editor-check"><input type="checkbox" name="remove_logo" value="1" @checked(old('remove_logo'))> Gỡ logo hiện tại</label>
            @endif
            <label class="form-label">Hiển thị trên trang chủ
                <select class="form-select" name="is_visible" required>
                    <option value="0" @selected(!old('is_visible', $member?->is_visible ?? false))>Ẩn</option>
                    <option value="1" @selected(old('is_visible', $member?->is_visible ?? false))>Hiển thị</option>
                </select>
            </label>
            <div><button class="btn btn--gold">{{ $member ? 'Lưu thay đổi' : 'Thêm '.$directory->itemName() }}</button></div>
        </form>
    </div>
</section>
@endsection
