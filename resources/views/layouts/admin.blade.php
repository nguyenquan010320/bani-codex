<!DOCTYPE html>
<html lang="vi" class="no-js">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Quản trị · Bani Group')</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('brand/bani-group.jpg') }}">
    @include('partials.assets')
</head>
<body>
    <a class="skip-link" href="#main-content">Bỏ qua đến nội dung chính</a>
    <header class="admin-header">
        <div class="container admin-header__inner">
            <div class="admin-header__left">
                <a href="{{ $adminNavUrls['home'] }}" class="brand-mark" aria-label="{{ $siteBrand['name'] }} · Cổng nhân viên">
                    @include('partials.brand')
                </a>
                @if($currentUser)
                    <nav class="admin-nav" aria-label="Điều hướng quản trị">
                        <a href="{{ $adminNavUrls['home'] }}" class="admin-nav__link">Tổng quan</a>
                        @if(in_array($currentUser['role'], ['admin', 'sales'], true))
                            <a href="{{ $adminNavUrls['inbox'] }}" class="admin-nav__link" @if($activeAdminNav === 'inquiries') aria-current="page" @endif>Hộp yêu cầu</a>
                        @endif
                        @if(in_array($currentUser['role'], ['admin', 'editor'], true))
                            <a href="{{ $adminNavUrls['products'] }}" class="admin-nav__link">Sản phẩm</a>
                        @endif
                        @if($currentUser['role'] === 'admin')
                            <a href="{{ $adminNavUrls['members'] }}" class="admin-nav__link" @if($activeAdminNav === 'members') aria-current="page" @endif>Công ty thành viên</a>
                        @endif
                    </nav>
                @endif
            </div>
            @if($currentUser)
                <div class="admin-user">
                    <span>{{ $currentUser['name'] }}</span>
                    <span class="admin-user__role">{{ $currentUser['roleLabel'] }}</span>
                    <form method="POST" action="{{ $adminNavUrls['logout'] }}">
                        @csrf
                        <button class="btn btn--outline-light btn--sm">Đăng xuất</button>
                    </form>
                </div>
            @endif
        </div>
    </header>

    <main id="main-content" class="site-main">
        @yield('content')
    </main>

    <dialog id="bani-confirm-dialog" class="confirm-dialog" aria-labelledby="confirm-dialog-title">
        <h2 id="confirm-dialog-title">Xác nhận thao tác</h2>
        <p data-confirm-text></p>
        <div class="row-wrap">
            <button type="button" class="btn btn--outline btn--sm" data-confirm-cancel>Hủy</button>
            <button type="button" class="btn btn--success btn--sm" data-confirm-ok>Xác nhận hoàn tất</button>
        </div>
    </dialog>

    <footer class="site-footer">
        <div class="container site-footer__inner">
            <strong>{{ $siteBrand['name'] }}</strong>
            <div class="site-footer__links">
                <a href="{{ $navUrls['home'] }}" class="site-footer__link">Xem website</a>
            </div>
        </div>
    </footer>
</body>
</html>
