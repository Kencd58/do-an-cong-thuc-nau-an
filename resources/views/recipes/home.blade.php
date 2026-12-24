@extends('layouts.app')
@section('title', 'Trang chủ')
@section('content')
    <div class="page-heading home-heading">
        <div>
            <p class="eyebrow">Cộng đồng Bếp Nhà</p>
            <h1>Cùng nhau vào bếp</h1>
            <p>Khám phá những công thức vừa được chia sẻ từ cộng đồng Bếp Nhà.</p>
        </div>
        @if (! auth()->user()?->isAdmin)<a class="button" href="{{ route('recipes.create') }}">Chia sẻ công thức</a>@endif
    </div>
    <div class="meal-prompt">
        <strong>Hôm nay ăn gì?</strong>
        <button class="button button-compact" id="meal-open" aria-haspopup="dialog">Quay chọn món</button>
    </div>
    <dialog id="meal-picker" aria-labelledby="meal-heading" data-source="{{ route('recipes.spin') }}">
        <form method="dialog"><button aria-label="Đóng">×</button></form>
        <h2 id="meal-heading">Hôm nay ăn gì?</h2>
        <div class="meal-plate" aria-hidden="true" hidden><div class="meal-wheel"></div></div>
        <p role="status"></p>
        <div class="meal-actions">
            <button class="button" id="meal-spin">Quay lại</button>
            <a class="button" hidden>Xem công thức</a>
        </div>
    </dialog>
    <section class="community-feed" aria-labelledby="feed-title">
        <div class="feed-heading">
            <h2 id="feed-title">Công thức mới chia sẻ</h2>
            <span>{{ number_format($recipes->total()) }} công thức · Mới nhất trước</span>
        </div>
        @include('recipes._list')
    </section>
@endsection
