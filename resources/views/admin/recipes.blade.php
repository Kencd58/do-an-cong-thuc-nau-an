@extends('admin.layouts.app')
@section('title', $status === 'pending' ? 'Công thức chờ duyệt' : 'Quản lý công thức')
@section('section', 'KIỂM DUYỆT')
@section('content')
    @php($titles = ['pending' => 'Công thức chờ duyệt', 'approved' => 'Công thức đã duyệt', 'rejected' => 'Công thức bị từ chối', 'hidden' => 'Công thức đang ẩn', 'all' => 'Tất cả công thức'])
    @php($descriptions = ['pending' => 'Xem lại từng công thức trước khi chia sẻ với cộng đồng.', 'approved' => 'Các công thức đang hiển thị công khai trên Bếp Nhà.', 'rejected' => 'Các công thức chưa được chấp thuận đăng công khai.', 'hidden' => 'Các công thức được admin tạm ẩn khỏi website.', 'all' => 'Theo dõi toàn bộ công thức trong hệ thống.'])
    <div class="admin-page-heading"><div><p class="admin-kicker">KIỂM DUYỆT NỘI DUNG</p><h1>{{ $titles[$status] }}</h1><p>{{ $descriptions[$status] }}</p></div></div>

    <nav class="admin-review-tabs" aria-label="Trạng thái công thức">
        @foreach (['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Từ chối', 'hidden' => 'Đang ẩn', 'all' => 'Tất cả'] as $key => $label)
            <a href="{{ route('admin.recipes.index', array_filter(['status' => $key, 'q' => $filters['q'] ?? null])) }}" @if($status === $key) aria-current="page" @endif>{{ $label }} <span>{{ number_format($statusCounts[$key]) }}</span></a>
        @endforeach
    </nav>

    <form class="admin-search" method="GET" action="{{ route('admin.recipes.index') }}">
        <input type="hidden" name="status" value="{{ $status }}">
        <label class="sr-only" for="admin-recipe-search">Tìm theo tên món</label><input id="admin-recipe-search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Tìm tên công thức">
        <button class="admin-primary-button" type="submit">Tìm kiếm</button>
        @if (! empty($filters['q']))<a class="admin-quiet-button" href="{{ route('admin.recipes.index', ['status' => $status]) }}">Xóa lọc</a>@endif
    </form>

    <div class="admin-review-list">
        @forelse ($recipes as $recipe)
            @php($postImage = is_string($recipe->imageUrl) && str_starts_with($recipe->imageUrl, '/storage/') ? $recipe->imageUrl : asset('images/recipe-default.png'))
            @php($visibleTags = $recipe->tags->reject(fn ($tag) => in_array($tag->name, config('recipe.hidden_tags'), true)))
            <article class="recipe-card recipe-post admin-review-card">
                <a class="recipe-post-header" href="{{ route('admin.recipes.show', $recipe) }}">
                    <span class="post-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($recipe->user->name, 0, 1)) }}</span>
                    <span class="post-author-block"><strong>{{ $recipe->user->name }}</strong><span class="post-context">@if ($recipe->createdAt)<time datetime="{{ $recipe->createdAt->toIso8601String() }}">{{ $recipe->createdAt->format('d/m/Y H:i') }}</time>@endif<span>{{ $recipe->category->name }}</span></span></span>
                    <span class="admin-badge {{ $recipe->reviewStatus === 'approved' && ! $recipe->isHidden ? 'is-visible' : ($recipe->reviewStatus === 'pending' ? 'is-pending' : 'is-hidden') }}">{{ $recipe->isHidden ? 'Đang ẩn' : (['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Bị từ chối'][$recipe->reviewStatus] ?? $recipe->reviewStatus) }}</span>
                </a>
                <div class="recipe-card-body"><h2><a href="{{ route('admin.recipes.show', $recipe) }}">{{ $recipe->title }}</a></h2><p class="recipe-summary preserve-lines">{{ $recipe->description }}</p></div>
                <a class="post-image-link" href="{{ route('admin.recipes.show', $recipe) }}" aria-label="Xem công thức {{ $recipe->title }}"><img src="{{ $postImage }}" data-recipe-image data-fallback="{{ asset('images/recipe-default.png') }}" alt="{{ $recipe->title }}" loading="lazy" width="720" height="450"></a>
                <div class="post-details"><div class="post-facts" aria-label="Thông tin công thức"><span><strong>{{ $recipe->prepTime + $recipe->cookTime }}</strong> phút</span><span>{{ config('recipe.difficulties')[$recipe->difficulty] ?? $recipe->difficulty }}</span><span>{{ $recipe->comments_count }} bình luận</span><span class="post-rating">★ {{ $recipe->ratings_avg_score !== null ? number_format((float) $recipe->ratings_avg_score, 1).' / 5' : '5.0 / 5' }}</span><span>{{ $recipe->ratings_count }} đánh giá</span></div>
                    @if ($visibleTags->isNotEmpty())<div class="tags" aria-label="Thẻ công thức">@foreach ($visibleTags as $tag)<span>{{ $tag->name }}</span>@endforeach</div>@endif
                </div>
                <div class="admin-review-actions">
                    <a class="admin-preview-link" href="{{ route('admin.recipes.show', $recipe) }}">Xem chi tiết <span>→</span></a>
                    <div class="admin-review-buttons">
                        @if ($recipe->reviewStatus !== 'approved' || $recipe->isHidden)
                            <form method="POST" action="{{ route('admin.recipes.review', $recipe) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="admin-approve-button" type="submit">Duyệt công thức</button></form>
                        @elseif (! $recipe->isHidden)
                            <form method="POST" action="{{ route('admin.recipes.visibility', $recipe) }}" onsubmit="return confirm('Ẩn công thức này khỏi trang công khai?')">@csrf @method('PATCH')<input type="hidden" name="isHidden" value="1"><button class="admin-quiet-button" type="submit">Ẩn bài</button></form>
                        @endif
                        @if ($recipe->reviewStatus === 'pending')
                            <form method="POST" action="{{ route('admin.recipes.review', $recipe) }}" onsubmit="return confirm('Từ chối công thức này?')">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="admin-danger-button" type="submit">Từ chối</button></form>
                        @elseif ($recipe->reviewStatus === 'approved' && ! $recipe->isHidden)
                            <form method="POST" action="{{ route('admin.recipes.review', $recipe) }}" onsubmit="return confirm('Từ chối và gỡ công thức này khỏi trang công khai?')">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="admin-danger-button" type="submit">Gỡ khỏi website</button></form>
                        @endif
                        @if ($recipe->isHidden)
                            <form method="POST" action="{{ route('admin.recipes.visibility', $recipe) }}">@csrf @method('PATCH')<input type="hidden" name="isHidden" value="0"><button class="admin-quiet-button" type="submit">Bỏ ẩn</button></form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="admin-review-empty"><span>✓</span><h2>{{ $status === 'pending' ? 'Đã xử lý hết!' : 'Chưa có công thức nào ở đây' }}</h2><p>{{ $status === 'pending' ? 'Hiện không còn công thức nào chờ duyệt.' : 'Thử đổi bộ lọc hoặc quay lại sau.' }}</p></div>
        @endforelse
    </div>
    @if ($recipes->hasPages())<nav class="admin-pagination" aria-label="Phân trang">{{ $recipes->links() }}</nav>@endif
@endsection
