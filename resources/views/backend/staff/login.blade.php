@extends('backend.layout')
@section('title', 'Đăng nhập')
@section('content')
    <form method="POST" action="{{ $action }}">
        @csrf
        <p><label>Email <input name="email" type="email" autocomplete="username" required value="{{ $old['email'] }}"></label></p>
        <p><label>Mật khẩu <input name="password" type="password" autocomplete="current-password" required></label></p>
        <button>Đăng nhập</button>
    </form>
@endsection
