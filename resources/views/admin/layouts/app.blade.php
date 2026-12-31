<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Quản trị') · Bếp Nhà</title>
    <meta name="theme-color" content="#211a15">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&amp;family=Cormorant+Garamond:wght@500;600;700&amp;display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    @include('shared.notification-modal')
    @include('shared.confirm-modal')
    <div class="admin-frame">
        <aside class="admin-sidebar" aria-label="Điều hướng quản trị">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}"><span>B.</span><span><strong>Bếp Nhà</strong><small>ADMIN PANEL</small></span></a>
            <p class="admin-nav-caption">QUẢN LÝ</p>
            <nav class="admin-nav">
                <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><span class="admin-nav-icon">◫</span>Tổng quan</a>
                <a href="{{ route('admin.recipes.index', ['status' => 'pending']) }}" @if(request()->routeIs('admin.recipes.*') && request()->query('status', 'pending') === 'pending') aria-current="page" @endif><span class="admin-nav-icon">◷</span>Chờ duyệt @if(($pendingCount ?? 0) > 0)<span class="admin-nav-count">{{ $pendingCount }}</span>@endif</a>
                <a href="{{ route('admin.recipes.index', ['status' => 'all']) }}" @if(request()->routeIs('admin.recipes.*') && request()->query('status') === 'all') aria-current="page" @endif><span class="admin-nav-icon">▤</span>Tất cả công thức</a>
                <a href="{{ route('admin.categories.index') }}" @if(request()->routeIs('admin.categories.*')) aria-current="page" @endif><span class="admin-nav-icon">▦</span>Danh mục</a>
                <a href="{{ route('admin.ingredients.index') }}" @if(request()->routeIs('admin.ingredients.*')) aria-current="page" @endif><span class="admin-nav-icon">♧</span>Nguyên liệu</a>
                <a href="{{ route('admin.tags.index') }}" @if(request()->routeIs('admin.tags.*')) aria-current="page" @endif><span class="admin-nav-icon">#</span>Thẻ món ăn</a>
            </nav>
            <div class="admin-sidebar-bottom">
                <a class="admin-back-link" href="{{ route('home') }}"><span>↗</span> Xem website</a>
                <div class="admin-profile"><span class="admin-profile-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="admin-profile-name"><strong>{{ auth()->user()->name }}</strong><small>Quản trị viên</small></span></div>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="admin-logout" type="submit">Đăng xuất <span>↗</span></button></form>
            </div>
        </aside>

        <main class="admin-main">
            <header class="admin-topbar"><span>HỆ THỐNG QUẢN TRỊ <span class="admin-topbar-sep">/</span> @yield('section', 'Tổng quan')</span><span class="admin-live"><i></i> Đang hoạt động</span></header>
            <div class="admin-content">
                @yield('content')
            </div>
            <footer class="admin-footer"><span>BẾP NHÀ · ADMIN</span><span>Quản trị nội dung cộng đồng</span></footer>
        </main>
    </div>
</body>
</html>
