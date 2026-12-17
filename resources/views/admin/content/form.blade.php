@extends('layouts.admin')
@section('title', $section->label().' · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <a href="{{ $section->route('index') }}">{{ $section->label() }}</a>
        <div class="admin-page-head">
            <h1 class="admin-page-head__title">{{ match ($section->value) {
                'projects' => $record ? 'Sửa bài dự án' : 'Viết bài dự án',
                'pages' => $record ? 'Sửa Giới thiệu' : 'Tạo Giới thiệu',
                'recruitment' => $record ? 'Sửa bài tuyển dụng' : 'Viết bài tuyển dụng',
                default => $record ? 'Sửa nội dung' : 'Tạo nội dung',
            } }}</h1>
            @if($record)
                <div class="home-actions">
                    <a class="btn btn--outline" href="{{ $section->route('preview', $record->id) }}">Xem trước</a>
                    @if($publicUrl)
                        <a class="btn btn--outline" href="{{ $publicUrl }}" target="_blank" rel="noopener">Xem trên website</a>
                    @endif
                    @php($action = $record->status === 'published' ? 'hide' : 'publish')
                    <form method="POST" action="{{ $section->route($action, $record->id) }}">
                        @csrf
                        <button class="btn btn--outline">{{ $action === 'hide' ? 'Ẩn nội dung' : 'Xuất bản' }}</button>
                    </form>
                    @if($section === \App\Support\ContentSection::Areas)
                        @include('partials.staff-delete-article', [
                            'deleteUrl' => $section->route('destroy', $record->id),
                            'deleteLabel' => 'Xóa bài lĩnh vực',
                            'deleteMessage' => 'Xóa vĩnh viễn bài “'.$record->name.'”? Dự án liên quan sẽ mất liên kết này và sẽ ẩn trên website nếu không còn lĩnh vực đã xuất bản.',
                        ])
                    @elseif($section === \App\Support\ContentSection::Posts)
                        @include('partials.staff-delete-article', [
                            'deleteUrl' => $section->route('destroy', $record->id),
                            'deleteLabel' => 'Xóa bài viết',
                            'deleteMessage' => 'Xóa vĩnh viễn bài viết “'.$record->title.'”? Bài viết sẽ bị gỡ khỏi danh sách Tin tức và Trang chủ (nếu đang hiển thị).',
                        ])
                    @endif
                </div>
            @endif
        </div>
        @include('partials.staff-feedback')
        <form class="card editor-form" method="POST" action="{{ $record ? $section->route('update', $record->id) : $section->route('store') }}" enctype="multipart/form-data">
            @csrf
            @php($field = $section->titleField())
            <label class="form-label">Tiêu đề
                <input class="form-input" name="{{ $field }}" required maxlength="180" value="{{ old($field, $record?->{$field}) }}">
            </label>
            @if($section->value !== 'pages')
                <label class="form-label">Đường dẫn
                    <input class="form-input" name="slug" maxlength="160" value="{{ old('slug', $record?->slug) }}" @readonly($record?->published_at)>
                </label>
                <label class="form-label">Mô tả ngắn
                    <textarea class="form-textarea" name="summary" rows="3">{{ old('summary', $record?->summary) }}</textarea>
                </label>
            @endif
            @if($section->value === 'areas')
                <label class="form-label">Thứ tự
                    <input class="form-input" name="sort_order" type="number" min="0" value="{{ old('sort_order', $record?->sort_order ?? 0) }}" required>
                </label>
            @endif
            @if($section->value === 'projects')
                <label class="form-label">Địa điểm
                    <input class="form-input" name="location" maxlength="160" value="{{ old('location', $record?->location) }}">
                </label>
                <label class="form-label">Hạng mục Bani Group đảm nhận (nếu có)
                    <textarea class="form-textarea" name="bani_scope" rows="3">{{ old('bani_scope', $record?->bani_scope) }}</textarea>
                </label>

                <fieldset class="form-fieldset">
                    <legend class="form-legend">Lĩnh vực</legend>
                    @forelse($areas as $area)
                        <label class="editor-check"><input type="checkbox" name="area_ids[]" value="{{ $area->id }}" @checked(in_array($area->id, (array) $chosenAreas))> {{ $area->name }} · {{ $statusLabels[$area->status] }}</label>
                    @empty<p>Tạo lĩnh vực trước khi xuất bản dự án.</p>@endforelse
                </fieldset>
                <fieldset class="form-fieldset">
                    <legend class="form-legend">Sản phẩm đã cung cấp</legend>
                    @forelse($products as $product)
                        <label class="editor-check"><input type="checkbox" name="product_ids[]" value="{{ $product->id }}" @checked(in_array($product->id, (array) $chosenProducts))> {{ $product->name }}</label>
                    @empty<p>Chưa có sản phẩm.</p>@endforelse
                </fieldset>
                @include('admin.content.project-images')
            @elseif($section->hasCoverUpload())
                <fieldset class="form-fieldset editor-media">
                    <legend class="form-legend">Ảnh đại diện</legend>
                    @if($record?->coverFile)
                        @php($imageUrl = $section->route('media', ['id' => $record->id, 'file' => $record->coverFile->id]))
                        <a class="editor-image-link" href="{{ $imageUrl }}">
                            <img src="{{ $imageUrl }}" alt="Ảnh đại diện hiện tại" width="160" height="96">
                            <span>{{ $record->coverFile->original_name }}</span>
                        </a>
                        <label class="editor-check"><input type="checkbox" name="remove_cover" value="1" @checked(old('remove_cover'))> Gỡ ảnh đại diện</label>
                    @else
                        <p class="form-hint">Chưa có ảnh đại diện riêng.</p>
                    @endif
                    <label class="form-label">{{ $record?->coverFile ? 'Tải ảnh thay thế' : 'Tải ảnh đại diện' }}
                        <input class="form-input" type="file" name="cover" accept="image/jpeg,image/png,image/webp">
                    </label>
                    <p class="form-hint">JPG, PNG hoặc WebP, tối đa 5 MB. Thay hoặc gỡ ảnh có hiệu lực khi lưu.</p>
                </fieldset>
            @endif
            @include('admin.content.article-editor', ['editorRecord' => $record])
            <div><button class="btn btn--gold">{{ !$record || $record->status === 'draft' ? 'Lưu nháp' : 'Lưu thay đổi' }}</button></div>
        </form>
    </div>
</section>
@endsection
