@extends('admin.layouts.app')
@section('title', $recipe->title)
@section('section', 'CHI TIẾT CÔNG THỨC')
@section('content')
    @php($postImage = is_string($recipe->imageUrl) && str_starts_with($recipe->imageUrl, '/storage/') ? $recipe->imageUrl : asset('images/recipe-default.png'))
    @php($backStatus = $recipe->reviewStatus === 'pending' ? 'pending' : 'all')
    <a class="admin-detail-back" href="{{ route('admin.recipes.index', ['status' => $backStatus]) }}">← Quay lại danh sách công thức</a>
    <div class="admin-page-heading admin-detail-heading"><div><p class="admin-kicker">{{ $recipe->category->name }} · {{ $recipe->createdAt?->format('d/m/Y H:i') ?? 'Chưa rõ ngày đăng' }}</p><h1>{{ $recipe->title }}</h1><p>Đăng bởi {{ $recipe->user->name }} · {{ $recipe->user->email }}</p></div>
        <span class="admin-badge {{ $recipe->isHidden ? 'is-hidden' : ($recipe->reviewStatus === 'pending' ? 'is-pending' : 'is-visible') }}">{{ $recipe->isHidden ? 'Đang ẩn' : (['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Bị từ chối'][$recipe->reviewStatus] ?? $recipe->reviewStatus) }}</span>
    </div>

    <article class="admin-detail-card">
        <img class="admin-detail-image" src="{{ $postImage }}" data-recipe-image data-fallback="{{ asset('images/recipe-default.png') }}" alt="{{ $recipe->title }}" width="900" height="560">
        <div class="admin-detail-body">
            <p class="admin-detail-description preserve-lines">{{ $recipe->description }}</p>
            <div class="admin-detail-facts"><span><small>Chuẩn bị</small><strong>{{ $recipe->prepTime }} phút</strong></span><span><small>Nấu</small><strong>{{ $recipe->cookTime }} phút</strong></span><span><small>Khẩu phần</small><strong>{{ $recipe->servings }} người</strong></span><span><small>Độ khó</small><strong>{{ config('recipe.difficulties')[$recipe->difficulty] ?? $recipe->difficulty }}</strong></span></div>
            <div class="admin-recipe-feedback" aria-label="Đánh giá và bình luận">
                <div><small>Điểm trung bình</small><strong class="post-rating">★ {{ $recipe->ratings_avg_score !== null ? number_format((float) $recipe->ratings_avg_score, 1).' / 5' : '5.0 / 5' }}</strong></div>
                <div><small>Lượt đánh giá</small><strong>{{ number_format($recipe->ratings_count) }}</strong></div>
                <div><small>Bình luận</small><strong>{{ number_format($recipe->comments_count) }}</strong></div>
            </div>
            @if ($recipe->tags->isNotEmpty())<div class="tags">@foreach ($recipe->tags->reject(fn ($tag) => in_array($tag->name, config('recipe.hidden_tags'), true)) as $tag)<span>{{ $tag->name }}</span>@endforeach</div>@endif

            <div class="admin-detail-sections">
                <section><p class="admin-kicker">CHUẨN BỊ</p><h2>Nguyên liệu</h2><ul class="admin-ingredient-list">@foreach ($recipe->ingredients as $item)<li><span>{{ $item->ingredient->name }} @if($item->note)<small>({{ $item->note }})</small>@endif</span><strong>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, '.', ''), '0'), '.') }} {{ $item->unit }}</strong></li>@endforeach</ul></section>
                <section><p class="admin-kicker">CÁCH LÀM</p><h2>Các bước</h2><ol class="admin-step-list">@foreach ($recipe->steps as $step)<li><span>{{ $step->stepOrder }}</span><p class="preserve-lines">{{ $step->instruction }}</p></li>@endforeach</ol></section>
            </div>

            <section class="admin-comments-section" aria-labelledby="admin-comments-title">
                <p class="admin-kicker">PHẢN HỒI CỘNG ĐỒNG</p>
                <h2 id="admin-comments-title">Bình luận ({{ number_format($recipe->comments_count) }})</h2>
                @forelse ($comments as $comment)
                    <article class="admin-comment">
                        <div class="admin-comment-heading"><strong>{{ $comment->user->name }}</strong><time datetime="{{ $comment->createdAt?->toIso8601String() }}">{{ $comment->createdAt?->format('d/m/Y H:i') ?? 'Chưa rõ thời gian' }}</time></div>
                        <p class="preserve-lines">{{ $comment->content }}</p>
                    </article>
                @empty
                    <p class="admin-comments-empty">{{ $comments->total() === 0 ? 'Công thức này chưa có bình luận.' : 'Không có bình luận trên trang này.' }}</p>
                @endforelse
                @if ($comments->hasPages())<nav class="admin-pagination" aria-label="Phân trang bình luận">{{ $comments->links() }}</nav>@endif
            </section>

            <div class="admin-detail-actions">
                <div><p class="admin-kicker">QUYẾT ĐỊNH KIỂM DUYỆT</p><p>{{ $recipe->reviewStatus === 'pending' ? 'Xác nhận công thức phù hợp trước khi chia sẻ công khai.' : 'Bạn có thể cập nhật trạng thái công thức tại đây.' }}</p></div>
                <div class="admin-review-buttons">
                    @if ($recipe->reviewStatus !== 'approved' || $recipe->isHidden)
                        <form method="POST" action="{{ route('admin.recipes.review', $recipe) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="admin-approve-button" type="submit">Duyệt công thức</button></form>
                    @endif
                    @if ($recipe->reviewStatus === 'pending' || ($recipe->reviewStatus === 'approved' && ! $recipe->isHidden))
                        <form method="POST" action="{{ route('admin.recipes.review', $recipe) }}" onsubmit="return confirm('Từ chối và gỡ công thức khỏi trang công khai?')">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="admin-danger-button" type="submit">{{ $recipe->reviewStatus === 'pending' ? 'Từ chối' : 'Gỡ khỏi website' }}</button></form>
                    @endif
                    @if ($recipe->reviewStatus === 'approved' && ! $recipe->isHidden)
                        <form method="POST" action="{{ route('admin.recipes.visibility', $recipe) }}" onsubmit="return confirm('Ẩn công thức này khỏi trang công khai?')">@csrf @method('PATCH')<input type="hidden" name="isHidden" value="1"><button class="admin-quiet-button" type="submit">Ẩn tạm thời</button></form>
                    @elseif ($recipe->isHidden)
                        <form method="POST" action="{{ route('admin.recipes.visibility', $recipe) }}">@csrf @method('PATCH')<input type="hidden" name="isHidden" value="0"><button class="admin-quiet-button" type="submit">Bỏ ẩn</button></form>
                    @endif
                </div>
            </div>
        </div>
    </article>
@endsection
