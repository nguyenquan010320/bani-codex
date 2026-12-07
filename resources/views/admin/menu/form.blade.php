@extends('layouts.admin')
@section('title', ($item ? 'Sửa mục menu' : 'Thêm mục menu').' · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <a href="{{ route('staff.menu.index') }}">Quản lý menu</a>
        <div class="admin-page-head">
            <h1 class="admin-page-head__title">{{ $item ? 'Sửa mục menu' : ($parentLabel ? 'Thêm mục con' : 'Thêm mục chính') }}</h1>
        </div>
        @if($parentLabel)<p>Mục chính {{ $parentLabel }}</p>@endif
        @include('partials.staff-feedback')
        @php($selected = old('target', $item['target'] ?? ''))
        <form class="card editor-form" method="POST" action="{{ $item
            ? route('staff.menu.update', ['group' => $group, 'item' => $item['id']])
            : route('staff.menu.store', ['group' => $group]) }}">
            @csrf
            <label class="form-label">Tên hiển thị
                <input class="form-input" name="label" value="{{ old('label', $item['label'] ?? '') }}"
                    maxlength="100" aria-describedby="menu-label-hint">
            </label>
            <p class="form-hint" id="menu-label-hint">Để trống để dùng tên của đích đến.</p>
            <label class="form-label">Đích đến
                <select class="form-select" name="target" required>
                    <option value="">Chọn đích đến</option>
                    @if($item && !isset($targets[$item['target']]))
                        <option value="{{ $item['target'] }}" @selected($selected === $item['target'])>Đích hiện tại chưa công khai</option>
                    @endif
                    @foreach($destinations as $groupLabel => $options)
                        @if($options)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($options as $key => $option)
                                    <option value="{{ $key }}" @selected($selected === $key)>{{ $option['label'] }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    @endforeach
                </select>
            </label>
            <label class="form-label">Hiển thị
                <select class="form-select" name="visible" required>
                    <option value="1" @selected((bool) old('visible', $item['visible'] ?? true))>Hiện</option>
                    <option value="0" @selected(!(bool) old('visible', $item['visible'] ?? true))>Ẩn</option>
                </select>
            </label>
            <div class="row-wrap">
                <button class="btn btn--gold">Lưu mục menu</button>
                <a class="btn btn--outline" href="{{ route('staff.menu.index') }}">Hủy</a>
            </div>
        </form>
    </div>
</section>
@endsection
