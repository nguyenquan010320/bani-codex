@extends('layouts.admin')
@section('title', 'Tài khoản nội bộ · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head">
            <h1 class="admin-page-head__title">Tài khoản nội bộ</h1>
            <a class="btn btn--gold" href="{{ route('staff.users.create') }}">Tạo tài khoản</a>
        </div>
        @foreach($accounts as $account)
            <article class="admin-row">
                <div><a href="{{ route('staff.users.edit', $account) }}">{{ $account->name }}</a><p>{{ $account->email }}</p></div>
                <span>{{ $roleLabels[$account->role] }} · {{ $account->is_active ? 'Đang hoạt động' : 'Đã khóa' }}</span>
            </article>
        @endforeach
        @include('partials.pagination', ['paginator' => $accounts])
    </div>
</section>
@endsection
