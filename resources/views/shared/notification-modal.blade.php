@php
    $noticeItems = collect([
        ['type' => 'success', 'message' => session('success')],
        ['type' => 'warning', 'message' => session('warning')],
        ['type' => 'error', 'message' => session('error')],
        $recipeNotice ?? null,
    ])->filter(fn ($item) => is_array($item) && filled($item['message']))->values();

    $validationMessages = collect($errors->getBags())->flatMap(fn ($bag) => $bag->all())->unique();
    foreach ($validationMessages as $validationMessage) {
        $noticeItems->push(['type' => 'error', 'message' => 'Thông tin chưa hợp lệ. '.$validationMessage]);
    }
@endphp

@if ($noticeItems->isNotEmpty())
    <div class="notice-modal-backdrop" data-notice-overlay>
        <section class="notice-modal" role="alertdialog" aria-modal="true" aria-labelledby="notice-modal-title" tabindex="-1">
            <button class="notice-modal-close" type="button" data-notice-dismiss aria-label="Đóng thông báo">×</button>
            <span class="notice-modal-mark" aria-hidden="true">B.</span>
            <p class="admin-kicker">BẾP NHÀ</p>
            <h2 id="notice-modal-title">Thông báo</h2>
            <div class="notice-modal-messages">
                @foreach ($noticeItems as $item)
                    <p class="notice-modal-message is-{{ $item['type'] }}">{{ $item['message'] }}</p>
                @endforeach
            </div>
            <button class="button notice-modal-confirm" type="button" data-notice-dismiss>Đã hiểu</button>
        </section>
    </div>
@endif
