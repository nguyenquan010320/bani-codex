@extends('layouts.admin')

@section('title', 'Đăng nhập quản trị — Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="login-wrap">
            <div class="card">
                <div style="margin-bottom:1.25rem;">
                    <span class="badge badge--navy" style="margin-bottom:0.5rem;">Cổng nội bộ Bani Group</span>
                    <h1 class="admin-page-head__title" style="font-size:1.45rem;">Đăng nhập quản trị</h1>
                    <p class="admin-page-head__sub">Dành cho nhân viên kinh doanh, biên tập viên và quản trị viên.</p>
                </div>

                @if (!empty($authError))
                    <div class="alert alert--danger" role="alert" tabindex="-1" data-error-summary>
                        <p class="mt-0">{{ $authError }}</p>
                    </div>
                @endif

                <form action="{{ $loginAction ?? '/quan-tri/dang-nhap' }}" method="POST" class="stack-md" novalidate data-lock-on-submit>
                    @csrf

                    <div class="form-group">
                        <label for="login-email" class="form-label">Email <span class="form-required" aria-hidden="true">*</span></label>
                        <input
                            id="login-email"
                            name="email"
                            type="email"
                            class="form-input"
                            maxlength="254"
                            autocomplete="email"
                            required
                            value="{{ $old['email'] ?? '' }}"
                            @if (!empty($authError)) aria-invalid="true" @endif
                        >
                    </div>

                    <div class="form-group">
                        <label for="login-password" class="form-label">Mật khẩu <span class="form-required" aria-hidden="true">*</span></label>
                        <input
                            id="login-password"
                            name="password"
                            type="password"
                            class="form-input"
                            autocomplete="current-password"
                            required
                            @if (!empty($authError)) aria-invalid="true" @endif
                        >
                    </div>

                    <button type="submit" class="btn btn--gold btn--lg btn--full" data-loading-text="Đang đăng nhập…">
                        Đăng nhập
                    </button>
                </form>

                @if (!empty($previewAccounts))
                    <hr class="action-divider">
                    <div class="text-sm text-muted">
                        <strong>Tài khoản minh họa trong bản xem thử:</strong>
                        <ul style="margin:0.45rem 0 0; padding-left:1.15rem;">
                            @foreach ($previewAccounts as $acc)
                                <li>
                                    <strong>{{ $acc['roleLabel'] }}:</strong>
                                    <code>{{ $acc['email'] }}</code> / <code>{{ $acc['password'] }}</code>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
