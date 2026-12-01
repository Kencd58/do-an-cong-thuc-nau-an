@extends('layouts.app')
@section('title', 'Sửa công thức')
@section('content')
    <div class="form-heading"><p class="eyebrow">Góc bếp riêng</p><h1>Sửa công thức</h1><p>Sau khi lưu, nội dung cập nhật sẽ được admin duyệt lại trước khi hiển thị công khai.</p></div>
    <form class="recipe-form" data-recipe-form method="POST" action="{{ route('recipes.update', $recipe) }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')
        @include('recipes._form')
    </form>
@endsection
