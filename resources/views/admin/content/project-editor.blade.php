<div class="project-editor" data-project-editor>
    <label class="form-label" id="project-body-label" for="project-body">Nội dung chi tiết</label>
    <textarea class="form-textarea" id="project-body" name="body" rows="8">{{ $projectBody }}</textarea>
    <template data-project-editor-body>{!! $projectBody !!}</template>
    <div data-project-editor-controls hidden>
        <div class="project-editor__toolbar" role="group" aria-label="Định dạng nội dung">
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="formatBlock" data-edit-value="p">Đoạn văn</button>
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="formatBlock" data-edit-value="h2">Tiêu đề phụ</button>
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="insertUnorderedList">Danh sách</button>
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="insertOrderedList">Danh sách đánh số</button>
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="bold">In đậm</button>
        </div>
        <div class="project-editor__toolbar">
            <button class="btn btn--outline btn--sm" type="button" data-editor-upload>Chèn ảnh mới</button>
            @if($record?->images->isNotEmpty())
                <label class="form-label" for="project-editor-existing">Ảnh đã tải</label>
                <select class="form-select" id="project-editor-existing" data-editor-existing>
                    @foreach($record->images as $image)
                        <option value="{{ $image->id }}"
                            data-src="{{ $section->route('media', ['id' => $record->id, 'file' => $image->id]) }}"
                            data-caption="{{ $image->pivot->caption }}">{{ $image->original_name }}</option>
                    @endforeach
                </select>
                <button class="btn btn--outline btn--sm" type="button" data-editor-insert>Chèn ảnh đã tải</button>
            @endif
        </div>
        <div class="project-editor__surface prose" contenteditable="true" role="textbox" aria-multiline="true"
            aria-labelledby="project-body-label" aria-describedby="project-body-hint" data-project-editor-surface></div>
        <p class="form-hint" id="project-body-hint">Đặt con trỏ tại vị trí muốn chèn ảnh. JPG, PNG hoặc WebP tối đa 5 MB mỗi ảnh. Ảnh đã chèn hiển thị theo thứ tự trong bài.</p>
    </div>
</div>
