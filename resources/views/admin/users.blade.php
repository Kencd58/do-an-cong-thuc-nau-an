@extends('admin.layouts.app')
@section('title', 'Tài khoản')
@section('section', 'TÀI KHOẢN')
@section('content')
    <div class="admin-page-heading"><div><p class="admin-kicker">QUẢN LÝ CỘNG ĐỒNG</p><h1>Tài khoản</h1><p>Tìm thành viên và quản lý quyền truy cập khu vực quản trị.</p></div></div>
    <form class="admin-search" method="GET" action="{{ route('admin.users.index') }}">
        <label class="sr-only" for="admin-user-search">Tìm tên hoặc email</label><input id="admin-user-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm tên hoặc email">
        <button class="admin-primary-button" type="submit">Tìm thành viên</button>
        @if (! empty($filters['q']))<a class="admin-quiet-button" href="{{ route('admin.users.index') }}">Xóa lọc</a>@endif
    </form>
    <section class="admin-panel">
        <div class="admin-panel-heading"><div><p class="admin-kicker">THÀNH VIÊN BẾP NHÀ</p><h2>{{ number_format($users->total()) }} tài khoản</h2></div></div>
        <div class="admin-table-wrap"><table class="admin-table">
            <thead><tr><th>THÀNH VIÊN</th><th>VAI TRÒ</th><th>CÔNG THỨC</th><th>NGÀY THAM GIA</th><th>THAO TÁC</th></tr></thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td><strong>{{ $user->name }}</strong><small class="admin-subline">{{ $user->email }}</small></td>
                    <td><span class="admin-badge {{ $user->isAdmin ? 'is-admin' : '' }}">{{ $user->isAdmin ? 'Quản trị viên' : 'Thành viên' }}</span></td>
                    <td>{{ $user->recipes_count }}</td><td>{{ $user->createdAt?->format('d/m/Y') ?? '—' }}</td>
                    <td>@if (auth()->id() !== $user->id)<form method="POST" action="{{ route('admin.users.role', $user) }}" onsubmit="return confirm('{{ $user->isAdmin ? 'Gỡ quyền quản trị tài khoản này?' : 'Cấp quyền quản trị tài khoản này?' }}')">@csrf @method('PATCH')<input type="hidden" name="isAdmin" value="{{ $user->isAdmin ? 0 : 1 }}"><button class="{{ $user->isAdmin ? 'admin-danger-button' : 'admin-role-button' }}" type="submit">{{ $user->isAdmin ? 'Gỡ quyền admin' : 'Cấp quyền admin' }}</button></form>@else<span class="admin-subline">Tài khoản của bạn</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5" class="admin-empty">Không tìm thấy tài khoản phù hợp.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    @if ($users->hasPages())<nav class="admin-pagination" aria-label="Phân trang">{{ $users->links() }}</nav>@endif
@endsection
