<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Bani Group</title>
</head>
<body>
    <header>
        <a href="{{ route('catalogue.index') }}">Bani Group</a>
        <a href="{{ route('inquiries.contact') }}">Liên hệ</a>
        @auth
            <a href="{{ route('staff.home') }}">Quản trị</a>
            @if(auth()->user()->hasRole('admin', 'editor'))
                <a href="{{ route('staff.products.index') }}">Sản phẩm</a>
            @endif
            @if(auth()->user()->hasRole('admin'))
                <a href="{{ route('staff.categories.index') }}">Nhóm sản phẩm</a>
            @endif
            <form method="POST" action="{{ route('staff.logout') }}">
                @csrf
                <button>Đăng xuất</button>
            </form>
        @endauth
    </header>
    <main>
        <h1>@yield('title')</h1>
        @if(session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif
        @if(session('notice'))
            <p role="alert">{{ session('notice') }}</p>
        @endif
        @if(isset($errors) && $errors->any())
            <ul role="alert">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
        @yield('content')
    </main>
</body>
</html>
