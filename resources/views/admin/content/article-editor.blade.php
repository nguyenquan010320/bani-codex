@php
    $withCaptions = $withCaptions ?? false;
    $editorImages = $withCaptions ? $editorRecord?->articleImages : $editorRecord?->images;
@endphp
<div class="project-editor" data-project-editor
    @if($withCaptions)
        data-editor-captions
        data-max-new-images="{{ \App\Support\ArticleMedia::MAX_NEW_IMAGES }}"
        data-max-file-uploads="{{ (int) ini_get('max_file_uploads') }}"
        data-server-file-bytes="{{ \Illuminate\Http\UploadedFile::getMaxFilesize() }}"
    @endif>
    <label class="form-label" id="project-body-label" for="project-body">Nội dung chi tiết</label>
    <textarea class="form-textarea" id="project-body" name="body" rows="8">{{ $editorBody }}</textarea>
    <template data-project-editor-body>{!! $editorBody !!}</template>
    <div data-project-editor-controls hidden>
        @if($withCaptions)
            @include('admin.content.text-toolbar')
        @endif
        <div class="project-editor__toolbar" role="group" aria-label="Định dạng nội dung">
            @unless($withCaptions)
                <button class="btn btn--outline btn--sm" type="button" data-edit-command="bold">Đậm</button>
                <button class="btn btn--outline btn--sm" type="button" data-edit-command="italic">Nghiêng</button>
                <button class="btn btn--outline btn--sm" type="button" data-edit-command="underline">Gạch chân</button>
            @endunless
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="formatBlock" data-edit-value="p">Đoạn văn</button>
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="formatBlock" data-edit-value="h2">Tiêu đề phụ</button>
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="insertUnorderedList">Danh sách gạch đầu dòng</button>
            <button class="btn btn--outline btn--sm" type="button" data-edit-command="insertOrderedList">Danh sách đánh số</button>
        </div>
        @if($withCaptions)
            <div class="project-editor__toolbar" role="group" aria-label="Căn lề và bảng">
                @foreach(\App\Support\ArticleStyle::ALIGNMENTS as $align => $label)
                    <button class="btn btn--outline btn--sm" type="button" data-align="{{ $align }}" aria-pressed="false">{{ $label }}</button>
                @endforeach
                <button class="btn btn--outline btn--sm" type="button" data-table-insert>Chèn bảng</button>
            </div>
            <div class="project-editor__toolbar" role="group" aria-label="Chỉnh bảng" data-table-tools hidden>
                @foreach(['addRowAfter' => 'Thêm hàng', 'addColumnAfter' => 'Thêm cột', 'deleteRow' => 'Xóa hàng', 'deleteColumn' => 'Xóa cột', 'deleteTable' => 'Xóa bảng'] as $action => $label)
                    <button class="btn btn--outline btn--sm" type="button" data-table-action="{{ $action }}">{{ $label }}</button>
                @endforeach
            </div>
        @endif
        <div class="project-editor__toolbar">
            <button class="btn btn--outline btn--sm" type="button" data-editor-upload>Chèn ảnh mới</button>
            @if($withCaptions)
                <button class="btn btn--outline btn--sm" type="button" data-editor-library>Chèn ảnh từ thư viện</button>
            @endif
            @if($editorImages?->isNotEmpty())
                <label class="form-label" for="project-editor-existing">Ảnh đã tải</label>
                <select class="form-select" id="project-editor-existing" data-editor-existing>
                    @foreach($editorImages as $image)
                        <option value="{{ $image->id }}"
                            data-src="{{ $withCaptions ? \App\Support\ArticleMedia::url($editorRecord, $image->id, true) : $section->route('media', ['id' => $editorRecord->id, 'file' => $image->id]) }}"
                            data-caption="{{ $image->pivot->caption ?? '' }}">{{ $image->original_name }}</option>
                    @endforeach
                </select>
                <button class="btn btn--outline btn--sm" type="button" data-editor-insert>Chèn ảnh đã tải</button>
            @endif
        </div>
        @if($withCaptions)
            <p data-image-error role="alert" class="form-error" hidden></p>
            <div data-article-mount @if($errors->has('body')) data-invalid @endif></div>
            <dialog class="image-library-dialog" aria-labelledby="article-library-title" data-editor-library-dialog>
                <div class="image-library-dialog__head">
                    <h2 id="article-library-title">Thư viện ảnh</h2>
                    <button class="btn btn--outline btn--sm" type="button" data-library-close>Đóng</button>
                </div>
                @include('admin.content.image-library-panel')
                <p><a href="{{ route('staff.image-library.index') }}" target="_blank" rel="noopener">Quản lý thư viện ảnh (mở tab mới)</a></p>
            </dialog>
        @else
            <div class="project-editor__surface prose" contenteditable="true" role="textbox" aria-multiline="true"
                aria-labelledby="project-body-label" aria-describedby="project-body-hint{{ $errors->has('body') ? ' project-body-error' : '' }}"
                @if($errors->has('body')) aria-invalid="true" @endif data-project-editor-surface></div>
        @endif
        <p class="form-hint" id="project-body-hint">
            Enter tạo đoạn mới. Shift+Enter xuống dòng trong cùng đoạn.
            @if($withCaptions)
                Ảnh từ nút Chèn ảnh mới hoặc Tải ảnh thay thế được lưu ngay vào Thư viện ảnh. Khi dán nội dung, mỗi lần lưu nhận tối đa {{ \App\Support\ArticleMedia::MAX_NEW_IMAGES }} ảnh mới.
            @else
                Đặt con trỏ tại vị trí chèn ảnh.
            @endif
            JPG, PNG hoặc WebP, tối đa 5 MB mỗi ảnh.
        </p>
    </div>
    @error('body')<p class="form-error" id="project-body-error">{{ $message }}</p>@enderror
</div>
