<form class="card editor-form" method="POST" action="{{ $action }}">
    @csrf
    <input type="hidden" name="_categoryForm" value="{{ $category?->id ?? 'new' }}">
    @php($restore = (string) old('_categoryForm') === (string) ($category?->id ?? 'new'))
    <label>Tên <input name="name" required maxlength="150" value="{{ $restore ? old('name') : $category?->name }}"></label>
    <label>Đường dẫn <input name="slug" required maxlength="160" value="{{ $restore ? old('slug') : $category?->slug }}"></label>
    <label>Mô tả <textarea name="description">{{ $restore ? old('description') : $category?->description }}</textarea></label>
    <label>Thứ tự <input name="sort_order" type="number" required min="0" value="{{ $restore ? old('sort_order') : ($category?->sort_order ?? 0) }}"></label>
    <input type="hidden" name="is_active" value="0">
    <label><input type="checkbox" name="is_active" value="1" @checked($restore ? old('is_active') : ($category?->is_active ?? true))> Hiển thị nhóm</label>
    @if($category?->is_active)
        <p>Ẩn nhóm sẽ đưa các sản phẩm ra khỏi catalogue và dừng nhận báo giá mới cho nhóm này.</p>
    @endif
    <div><button class="btn btn--gold">Lưu nhóm</button></div>
</form>
