@extends('layouts.admin')
@section('title', 'Cấu hình website · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head"><h1 class="admin-page-head__title">Cấu hình website</h1></div>
        @include('partials.staff-feedback')
        <form action="{{ route('staff.settings.update') }}" method="POST" enctype="multipart/form-data" class="card editor-form">
            @csrf
            <label class="form-label">Tên thương hiệu
                <input class="form-input" name="brand_name" value="{{ old('brand_name', $siteBrand['name']) }}" maxlength="150" required>
            </label>
            @if($siteBrand['logoUrl'])
                <img class="brand-full" src="{{ $siteBrand['logoUrl'] }}" alt="{{ $siteBrand['name'] }}" width="168" height="112">
                <label class="editor-check"><input type="checkbox" name="remove_logo" value="1"> Gỡ logo đang dùng</label>
            @endif
            <label class="form-label">Tệp logo
                <input class="form-input" name="logo" type="file" accept="image/jpeg,image/png,image/webp">
            </label>
            <label class="form-label">Điện thoại công khai
                <input class="form-input" type="tel" name="public_phone" value="{{ old('public_phone', $contact['phone']) }}" maxlength="32">
            </label>
            <label class="form-label">Email công khai
                <input class="form-input" type="email" name="public_email" value="{{ old('public_email', $contact['email']) }}" maxlength="254">
            </label>
            <label class="form-label">Địa chỉ
                <textarea class="form-textarea" name="address" rows="3">{{ old('address', $contact['address']) }}</textarea>
            </label>
            <div><button class="btn btn--gold">Lưu cấu hình</button></div>
        </form>
    </div>
</section>
@endsection
