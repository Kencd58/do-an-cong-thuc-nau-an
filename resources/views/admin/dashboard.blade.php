@extends('admin.layouts.app')
@section('title', 'Tổng quan')
@section('section', 'TỔNG QUAN')
@section('content')
    <div class="admin-page-heading"><div><p class="admin-kicker">BẢNG ĐIỀU KHIỂN</p><h1>Chào {{ auth()->user()->name }}</h1><p>Tổng quan hoạt động và nội dung trên Bếp Nhà.</p></div><a class="admin-primary-link" href="{{ route('admin.recipes.index', ['status' => 'hidden']) }}">Xem công thức đang ẩn <span>→</span></a></div>

    <section class="admin-stats" aria-label="Tổng quan">
        <article><span class="admin-stat-icon">♙</span><small>THÀNH VIÊN</small><strong>{{ number_format($userCount) }}</strong><span class="admin-stat-note">{{ number_format($adminCount) }} quản trị viên</span></article>
        <article class="admin-stat-alert"><span class="admin-stat-icon">◷</span><small>CHỜ DUYỆT</small><strong>{{ number_format($pendingCount) }}</strong><span class="admin-stat-note">Công thức cần xem qua</span></article>
        <article><span class="admin-stat-icon">▤</span><small>CÔNG THỨC CÔNG KHAI</small><strong>{{ number_format($recipeCount) }}</strong><span class="admin-stat-note">Đang hiển thị trên website</span></article>
        <article><span class="admin-stat-icon">◉</span><small>ĐANG ẨN</small><strong>{{ number_format($hiddenRecipeCount) }}</strong><span class="admin-stat-note">Có thể khôi phục bất cứ lúc nào</span></article>
        <article><span class="admin-stat-icon">♡</span><small>TƯƠNG TÁC</small><strong>{{ number_format($commentCount + $ratingCount) }}</strong><span class="admin-stat-note">{{ number_format($commentCount) }} bình luận · {{ number_format($ratingCount) }} đánh giá</span></article>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-heading"><div><p class="admin-kicker">CẬP NHẬT MỚI NHẤT</p><h2>Công thức gần đây</h2></div><a class="admin-text-link" href="{{ route('admin.recipes.index') }}">Xem tất cả <span>→</span></a></div>
        <div class="admin-table-wrap"><table class="admin-table">
            <thead><tr><th>CÔNG THỨC</th><th>NGƯỜI ĐĂNG</th><th>TRẠNG THÁI</th><th>NGÀY ĐĂNG</th></tr></thead>
            <tbody>
            @forelse ($recentRecipes as $recipe)
                <tr><td><a class="admin-recipe-name" href="{{ route('admin.recipes.show', $recipe) }}">{{ $recipe->title }}</a><small class="admin-subline">{{ $recipe->category->name }}</small></td><td>{{ $recipe->user->name }}</td><td><span class="admin-badge {{ $recipe->isHidden ? 'is-hidden' : ($recipe->reviewStatus === 'pending' ? 'is-pending' : 'is-visible') }}">{{ $recipe->isHidden ? 'Đang ẩn' : (['pending' => 'Chờ duyệt', 'approved' => 'Công khai', 'rejected' => 'Từ chối'][$recipe->reviewStatus] ?? $recipe->reviewStatus) }}</span></td><td>{{ $recipe->createdAt?->format('d/m/Y') ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="4" class="admin-empty">Chưa có công thức nào.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-heading"><div><p class="admin-kicker">CỘNG ĐỒNG</p><h2>Thành viên mới</h2></div><a class="admin-text-link" href="{{ route('admin.users.index') }}">Quản lý tài khoản <span>→</span></a></div>
        <div class="admin-table-wrap"><table class="admin-table">
            <thead><tr><th>THÀNH VIÊN</th><th>VAI TRÒ</th><th>NGÀY THAM GIA</th></tr></thead>
            <tbody>
            @forelse ($recentUsers as $user)
                <tr><td><strong>{{ $user->name }}</strong><small class="admin-subline">{{ $user->email }}</small></td><td><span class="admin-badge {{ $user->isAdmin ? 'is-admin' : '' }}">{{ $user->isAdmin ? 'Quản trị viên' : 'Thành viên' }}</span></td><td>{{ $user->createdAt?->format('d/m/Y') ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="3" class="admin-empty">Chưa có thành viên.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
@endsection
