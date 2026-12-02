<form class="card editor-form" method="POST" action="{{ $action }}">
    @csrf
    <input type="hidden" name="_categoryForm" value="{{ $category?->id ?? 'new' }}">
    @php($restore = (string) old('_categoryForm') === (string) ($category?->id ?? 'new'))
    @php($confirmation = session('categoryHideConfirmation'))
    @php($confirmHide = $category && $restore && ($confirmation['id'] ?? null) === $category->id)
    <label>Tên <input name="name" required maxlength="150" value="{{ $restore ? old('name') : $category?->name }}"></label>
    <label>Đường dẫn <input name="slug" required maxlength="160" value="{{ $restore ? old('slug') : $category?->slug }}"></label>
    <label>Mô tả <textarea name="description">{{ $restore ? old('description') : $category?->description }}</textarea></label>
    <label>Thứ tự <input name="sort_order" type="number" required min="0" value="{{ $restore ? old('sort_order') : ($category?->sort_order ?? 0) }}"></label>
    <input type="hidden" name="is_active" value="0">
    <label class="editor-check"><input type="checkbox" name="is_active" value="1" @checked($restore ? old('is_active') : ($category?->is_active ?? true))> Hiển thị nhóm</label>
    @if($confirmHide)
        <div class="alert alert--warning category-hide-confirm" role="group" aria-labelledby="xac-nhan-nhom-{{ $category->id }}" tabindex="-1" data-error-summary>
            <strong id="xac-nhan-nhom-{{ $category->id }}">Xác nhận ẩn nhóm</strong>
            <p>{{ $confirmation['count'] }} sản phẩm đang công khai sẽ bị ảnh hưởng. Khách sẽ không mở được trang chi tiết của các sản phẩm này khi nhóm đang ẩn.</p>
            <div class="category-hide-confirm__actions">
                <button class="btn btn--gold" type="submit" name="confirmed_product_count" value="{{ $confirmation['count'] }}">Xác nhận ẩn nhóm</button>
                <button class="btn btn--outline" type="submit" name="cancel_hide" value="1" formnovalidate>Hủy bỏ</button>
            </div>
        </div>
    @else
        @if($category?->is_active)
            <p class="form-hint">{{ $category->published_product_count }} sản phẩm đang công khai sẽ bị ẩn khỏi danh mục nếu lưu nhóm ở trạng thái ẩn.</p>
        @endif
        <div><button class="btn btn--gold" type="submit">Lưu nhóm</button></div>
    @endif
</form>
