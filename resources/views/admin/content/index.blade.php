@extends('layouts.admin')
@section('title', $section->label().' · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head">
            <h1 class="admin-page-head__title">{{ $section->label() }}</h1>
            @if($canCreate)
                <a class="btn btn--gold" href="{{ $section->route('create') }}">{{ match ($section->value) {
                    'projects' => 'Viết bài dự án',
                    'recruitment' => 'Viết bài tuyển dụng',
                    default => 'Tạo nội dung',
                } }}</a>
            @endif
        </div>
        @include('partials.staff-feedback')
        <form method="GET" action="{{ $section->route('index') }}" class="filter-form">
            <label class="form-label">Trạng thái
                <select class="form-select" name="status">
                    <option value="">Tất cả</option>
                    @foreach($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="btn btn--navy">Lọc</button>
        </form>
        @forelse($records as $record)
            <article class="admin-row">
                <a href="{{ $section->route('edit', $record->id) }}">{{ $record->{$section->titleField()} }}</a>
                <span>{{ $statusLabels[$record->status] }}</span>
            </article>
        @empty
            <div class="empty-state">Chưa có nội dung phù hợp.</div>
        @endforelse
        @include('partials.pagination', ['paginator' => $records])
    </div>
</section>
@endsection
