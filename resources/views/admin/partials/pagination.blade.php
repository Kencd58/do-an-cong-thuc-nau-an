@if ($paginator->hasPages())
    <nav class="admin-pager" aria-label="Phân trang">
        <p class="admin-pager-summary">Hiển thị <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong> trong <strong>{{ number_format($paginator->total()) }}</strong> kết quả</p>
        <div class="admin-pager-controls">
            @if ($paginator->onFirstPage())
                <span class="admin-pager-button admin-pager-direction" aria-disabled="true"><span aria-hidden="true">‹</span> Trước</span>
            @else
                <a class="admin-pager-button admin-pager-direction" href="{{ $paginator->previousPageUrl() }}" rel="prev"><span aria-hidden="true">‹</span> Trước</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="admin-pager-gap" aria-hidden="true">{{ $element }}</span>
                @else
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="admin-pager-button is-current" aria-current="page" aria-label="Trang {{ $page }}, đang chọn">{{ $page }}</span>
                        @else
                            <a class="admin-pager-button" href="{{ $url }}" aria-label="Đến trang {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="admin-pager-button admin-pager-direction" href="{{ $paginator->nextPageUrl() }}" rel="next">Sau <span aria-hidden="true">›</span></a>
            @else
                <span class="admin-pager-button admin-pager-direction" aria-disabled="true">Sau <span aria-hidden="true">›</span></span>
            @endif
        </div>
    </nav>
@endif
