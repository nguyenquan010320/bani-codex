<div class="image-library"
    data-image-library
    data-items-url="{{ route('staff.image-library.items') }}"
    data-upload-url="{{ route('staff.image-library.upload') }}"
    data-max-files="{{ \App\Support\ArticleMedia::MAX_NEW_IMAGES }}"
    data-file-limit="{{ min(\App\Support\SiteMedia::MAX_IMAGE_KB * 1024, \Illuminate\Http\UploadedFile::getMaxFilesize()) }}"
    data-csrf="{{ csrf_token() }}">
    <div class="image-library__controls">
        <label class="form-label">Tìm theo tên ảnh
            <input class="form-input" type="search" data-library-search maxlength="120" placeholder="Nhập tên ảnh">
        </label>
        <button class="btn btn--outline btn--sm" type="button" data-library-find>Tìm</button>
        <button class="btn btn--gold btn--sm" type="button" data-library-upload>Tải ảnh lên</button>
        <input type="file" accept="image/jpeg,image/png,image/webp,.jpeg,.jpg,.png,.webp" multiple hidden data-library-files aria-label="Tệp ảnh tải lên">
    </div>
    <p class="form-hint">JPEG, PNG hoặc WebP. Tối đa 5 MB mỗi ảnh và {{ \App\Support\ArticleMedia::MAX_NEW_IMAGES }} ảnh mỗi lượt.</p>
    <p class="form-hint">Ảnh tải thành công được lưu ngay vào thư viện để dùng lại.</p>
    <p data-library-upload-status role="status" aria-live="polite"></p>
    <ul class="image-library__uploads" data-library-uploads aria-label="Kết quả tải ảnh" aria-live="polite"></ul>
    <p data-library-action-status role="status" aria-live="polite"></p>
    <p data-library-message role="status" aria-live="polite"></p>
    <div class="image-library__grid" data-library-grid></div>
    <nav class="image-library__pages" aria-label="Trang thư viện" hidden data-library-pages>
        <button class="btn btn--outline btn--sm" type="button" data-library-prev>Trang trước</button>
        <span data-library-page></span>
        <button class="btn btn--outline btn--sm" type="button" data-library-next>Trang sau</button>
    </nav>
</div>
