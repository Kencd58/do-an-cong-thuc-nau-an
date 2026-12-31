@extends('admin.layouts.app')
@section('title', 'Quản lý '.$title)
@section('section', mb_strtoupper($title))
@section('content')
    @php($isIngredient = $type === 'ingredients')
    @php($isTag = $type === 'tags')
    <div class="admin-page-heading">
        <div><p class="admin-kicker">QUẢN LÝ NỘI DUNG</p><h1>{{ $title }}</h1><p>Thêm và quản lý {{ mb_strtolower($title) }} dùng trong công thức.</p></div>
    </div>

    <section class="admin-panel">
        <div class="admin-panel-heading"><h2>Thêm {{ mb_strtolower($title) }}</h2></div>
        <form class="admin-catalog-form" method="POST" action="{{ route('admin.'.$type.'.store') }}">
            @csrf
            <div class="field">
                <label for="catalog-name">Tên {{ mb_strtolower($title) }}</label>
                <input id="catalog-name" name="name" value="{{ old('name') }}" required maxlength="{{ $isTag ? 60 : 100 }}" placeholder="{{ $isIngredient ? 'Ví dụ: Cà chua' : ($isTag ? 'Ví dụ: Ít dầu mỡ' : 'Ví dụ: Món chính') }}" @error('name') aria-invalid="true" aria-describedby="catalog-name-error" @enderror>
                @error('name')<p class="field-error" id="catalog-name-error">{{ $message }}</p>@enderror
            </div>
            @if ($isIngredient)
                <div class="field">
                    <label for="catalog-unit">Đơn vị mặc định</label>
                    <input id="catalog-unit" name="defaultUnit" value="{{ old('defaultUnit') }}" required maxlength="20" list="catalog-unit-options" placeholder="Ví dụ: g, ml, quả" @error('defaultUnit') aria-invalid="true" aria-describedby="catalog-unit-error" @enderror>
                    <datalist id="catalog-unit-options">@foreach(config('recipe.units') as $unit)<option value="{{ $unit }}">@endforeach</datalist>
                    @error('defaultUnit')<p class="field-error" id="catalog-unit-error">{{ $message }}</p>@enderror
                </div>
            @endif
            <button class="admin-primary-button" type="submit">Thêm {{ mb_strtolower($title) }}</button>
        </form>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-heading"><h2>Danh sách {{ mb_strtolower($title) }}</h2><span>{{ number_format($items->total()) }} mục</span></div>
        <div class="admin-table-wrap"><table class="admin-table">
            <thead><tr><th>TÊN</th>@if($isIngredient)<th>ĐƠN VỊ MẶC ĐỊNH</th>@endif<th>SỬ DỤNG</th><th>THAO TÁC</th></tr></thead>
            <tbody>
                @forelse($items as $item)
                    @php($usedCount = $isIngredient ? $item->recipe_ingredients_count : $item->recipes_count)
                    <tr>
                        <td><strong>{{ $item->name }}</strong>@if($isTag && in_array($item->name, config('recipe.hidden_tags'), true))<small class="admin-subline">Thẻ cũ, đang ẩn ở phía người dùng</small>@endif</td>
                        @if($isIngredient)<td>{{ $item->defaultUnit }}</td>@endif
                        <td>{{ $usedCount }} công thức</td>
                        <td>
                            @if($usedCount > 0)
                                <span class="admin-subline">Đang sử dụng, không thể xóa</span>
                            @else
                                <form method="POST" action="{{ route('admin.'.$type.'.destroy', $item) }}" data-confirm-action="Xóa {{ mb_strtolower($title) }} ‘{{ $item->name }}’? Thao tác này không thể hoàn tác.">
                                    @csrf @method('DELETE')
                                    <button class="admin-danger-button" type="submit">Xóa</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="{{ $isIngredient ? 4 : 3 }}" class="admin-empty">Chưa có {{ mb_strtolower($title) }} nào.</td></tr>
                @endforelse
            </tbody>
        </table></div>
    </section>
    {{ $items->onEachSide(1)->links('admin.partials.pagination') }}
@endsection
