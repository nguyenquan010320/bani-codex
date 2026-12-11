<fieldset class="form-fieldset editor-media">
    <legend class="form-legend">Ảnh dự án</legend>
    <label class="form-label">Tải ảnh bìa
        <input class="form-input" type="file" name="project_cover" accept="image/jpeg,image/png,image/webp">
    </label>
    @if($record?->images->isNotEmpty())
        <div>
            <label class="form-label" for="project-cover-image">Ảnh bìa</label>
            <select class="form-select" id="project-cover-image" name="cover_image_id" aria-describedby="project-cover-hint">
                <option value="">Tự động dùng ảnh đầu tiên</option>
                @foreach($record->images as $image)
                    <option value="{{ $image->id }}" @selected((string) old('cover_image_id', $record->cover_file_id) === (string) $image->id)>{{ $loop->iteration }}. {{ $image->original_name }}</option>
                @endforeach
            </select>
        </div>
        <p class="form-hint" id="project-cover-hint">Ảnh bìa mới thay lựa chọn hiện tại khi lưu. Khi gỡ ảnh bìa, hệ thống dùng ảnh còn lại đầu tiên theo thứ tự đã lưu.</p>
        <p class="form-hint" id="project-order-hint">Số nhỏ đứng trước. Ảnh trùng số được xếp theo thứ tự đã tải.</p>
        <div class="editor-gallery">
            @foreach($record->images as $image)
                @php($imageUrl = $section->route('media', ['id' => $record->id, 'file' => $image->id]))
                <fieldset class="editor-gallery__image">
                    <legend class="form-legend">Ảnh {{ $loop->iteration }}</legend>
                    <a href="{{ $imageUrl }}" class="editor-image-link">
                        <img src="{{ $imageUrl }}" alt="" width="160" height="96" loading="lazy">
                        <span>{{ $image->original_name }}</span>
                    </a>
                    <label class="form-label">Thứ tự ảnh
                        <input class="form-input" type="number" min="0" max="2147483647" name="gallery[{{ $image->id }}][sort_order]" value="{{ old('gallery.'.$image->id.'.sort_order', $image->pivot->sort_order) }}" required aria-describedby="project-order-hint">
                    </label>
                    <label class="form-label">Chú thích
                        <input class="form-input" type="text" maxlength="255" name="gallery[{{ $image->id }}][caption]" value="{{ old('gallery.'.$image->id.'.caption', $image->pivot->caption) }}">
                    </label>
                    <label class="editor-check"><input type="checkbox" name="remove_images[]" value="{{ $image->id }}" @checked(in_array($image->id, (array) old('remove_images', [])))> Gỡ ảnh</label>
                </fieldset>
            @endforeach
        </div>
    @else
        <p class="form-hint">Ảnh bìa hiển thị trên danh sách Dự án và Trang chủ. Khi chưa chọn ảnh bìa, hệ thống dùng ảnh đầu tiên.</p>
    @endif
    <label class="form-label">Tải thêm ảnh
        <input class="form-input" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp">
    </label>
    <p class="form-hint">Tối đa 8 ảnh JPG, PNG hoặc WebP mỗi lần lưu, không quá 5 MB mỗi ảnh. Sau khi lưu, bạn có thể đặt ảnh mới làm bìa hoặc thêm chú thích.</p>
</fieldset>
