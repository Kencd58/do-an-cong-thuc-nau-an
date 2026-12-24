@extends('layouts.app')
@section('title', 'Bảng xếp hạng món ăn')
@section('content')
    <div class="page-heading home-heading">
        <div>
            <p class="eyebrow">Cộng đồng Bếp Nhà</p>
            <h1>Bảng xếp hạng món ăn</h1>
            <p>Món có điểm trung bình cao nhất đứng đầu. Khi bằng điểm, món có nhiều lượt đánh giá hơn được ưu tiên.</p>
        </div>
    </div>
    <section class="rankings" aria-label="Xếp hạng {{ mb_strtolower($periods[$period]) }}">
        <nav class="ranking-periods" aria-label="Khoảng thời gian">
            @foreach ($periods as $key => $label)
                <a href="{{ route('recipes.rankings', ['period' => $key]) }}" @if($period === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <p class="ranking-range">Tính các đánh giá được gửi hoặc cập nhật từ 0 giờ ngày {{ $start->format('d/m/Y') }} đến nay (giờ Việt Nam).</p>
        @if ($recipes->isNotEmpty())
            <ol class="ranking-list" start="{{ $recipes->firstItem() }}">
                @foreach ($recipes as $recipe)
                    @php($rank = $recipes->firstItem() + $loop->index)
                    <li>
                        <a class="ranking-row" href="{{ route('recipes.show', $recipe) }}">
                            <span class="ranking-number" data-rank="{{ $rank }}"><span class="sr-only">Hạng </span>{{ $rank }}</span>
                            <img src="{{ $recipe->displayImageUrl() ?? asset('images/recipe-default.png') }}" data-recipe-image data-fallback="{{ asset('images/recipe-default.png') }}" alt="" loading="lazy" width="80" height="80">
                            <span class="ranking-dish"><strong>{{ $recipe->title }}</strong>{{ $recipe->user->name }}</span>
                            <span class="ranking-score">
                                <strong><span aria-hidden="true">★</span> {{ number_format($recipe->average_score, 2, ',', '.') }}<span class="sr-only"> sao</span></strong>
                                {{ $recipe->rating_count }} đánh giá
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
            @if ($recipes->hasPages())
                <nav class="pagination" aria-label="Phân trang bảng xếp hạng">
                    @if ($recipes->previousPageUrl())<a class="nav-button" rel="prev" href="{{ $recipes->previousPageUrl() }}">Trang trước</a>@endif
                    <span>Trang {{ $recipes->currentPage() }} / {{ $recipes->lastPage() }}</span>
                    @if ($recipes->nextPageUrl())<a class="nav-button" rel="next" href="{{ $recipes->nextPageUrl() }}">Trang sau</a>@endif
                </nav>
            @endif
        @elseif ($recipes->currentPage() > 1)
            <div class="empty-state"><a href="{{ $recipes->url(1) }}">Về trang 1</a></div>
        @else
            <div class="empty-state">
                <h2>Chưa có món ăn nào được đánh giá {{ mb_strtolower($periods[$period]) }}</h2>
                <a href="{{ route('recipes.index') }}">Khám phá công thức</a>
            </div>
        @endif
    </section>
@endsection
