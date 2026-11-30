@extends('layouts.admin')
@section('title', ($account ? 'Sửa tài khoản' : 'Tạo tài khoản').' · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <a href="{{ route('staff.users.index') }}">Tài khoản nội bộ</a>
        <div class="admin-page-head"><h1 class="admin-page-head__title">{{ $account ? 'Sửa tài khoản' : 'Tạo tài khoản' }}</h1></div>
        @include('partials.staff-feedback')
        <form method="POST" action="{{ $account ? route('staff.users.update', $account) : route('staff.users.store') }}" class="card editor-form">
            @csrf
            <label class="form-label">Họ và tên
                <input class="form-input" name="name" value="{{ old('name', $account?->name) }}" maxlength="120" required>
            </label>
            <label class="form-label">Email
                <input class="form-input" name="email" type="email" value="{{ old('email', $account?->email) }}" maxlength="254" required>
            </label>
            <label class="form-label">Vai trò
                <select class="form-select" name="role" required>
                    @foreach(array_reverse($roleLabels, true) as $role => $label)
                        <option value="{{ $role }}" @selected(old('role', $account?->role ?? 'sales') === $role)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="form-label">Mật khẩu{{ $account ? ' mới' : '' }}
                <input class="form-input" name="password" type="password" autocomplete="new-password" minlength="12" @required(!$account)>
            </label>
            <input type="hidden" name="is_active" value="0">
            <label class="editor-check">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account?->is_active ?? true))> Đang hoạt động
            </label>
            <div><button class="btn btn--gold">Lưu tài khoản</button></div>
        </form>
    </div>
</section>
@endsection
