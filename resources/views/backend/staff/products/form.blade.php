@extends('layouts.admin')
@section('title', $product ? 'Sửa sản phẩm' : 'Tạo sản phẩm')
@section('content')
<section class="page-section">
    <div class="container">
    <div class="admin-page-head">
        <h1 class="admin-page-head__title">{{ $product ? 'Sửa sản phẩm' : 'Tạo sản phẩm' }}</h1>
        @if($product)
            <div class="home-actions">
                @if($actionUrls['public'])
                    <a class="btn btn--outline" href="{{ $actionUrls['public'] }}" target="_blank" rel="noopener">Xem trên website</a>
                @endif
                @include('partials.staff-delete-article', [
                    'deleteUrl' => route('staff.products.destroy', $product),
                    'deleteLabel' => 'Xóa sản phẩm',
                    'deleteMessage' => 'Xóa vĩnh viễn “'.$product->name.'” cùng các quy cách? Hồ sơ báo giá đã gửi sẽ được giữ lại.',
                ])
            </div>
        @endif
    </div>
    @include('partials.staff-feedback')
    <form class="card editor-form" method="POST" action="{{ $actionUrls['save'] }}" enctype="multipart/form-data">
        @csrf
        <p><label>Tên <input name="name" required maxlength="180" value="{{ old('name', $product?->name) }}"></label></p>
        <p><label>Đường dẫn <input name="slug" maxlength="190" value="{{ old('slug', $product?->slug) }}" @readonly($product?->published_at)></label></p>
        <p>
            <label>Nhóm sản phẩm
                <select name="category_id" required>
                    <option value="">Chọn nhóm</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $product?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </label>
        </p>
        <p><label>Mô tả ngắn <textarea name="summary">{{ old('summary', $product?->summary) }}</textarea></label></p>
        @include('admin.content.article-editor', ['editorRecord' => $product, 'withCaptions' => true])
        <p><label>Đơn vị <input name="unit" maxlength="40" value="{{ old('unit', $product?->unit) }}"></label></p>
        <div class="product-edit-files">
            <fieldset class="form-fieldset product-edit-file">
                <legend class="form-legend">Ảnh bìa</legend>
                @if($media['cover'])
                    <a class="editor-image-link" href="{{ $media['cover']['url'] }}">
                        <img src="{{ $media['cover']['url'] }}" alt="Ảnh bìa hiện tại" width="160" height="96">
                        <span>{{ $media['cover']['name'] }}</span>
                    </a>
                    <label class="editor-check"><input name="remove_cover" type="checkbox" value="1" @checked(old('remove_cover'))> Gỡ ảnh bìa</label>
                @else
                    <p class="form-hint">Chưa có ảnh bìa</p>
                @endif
                <label>{{ $media['cover'] ? 'Tải ảnh bìa thay thế' : 'Tải ảnh bìa' }} <input name="cover" type="file" accept="image/jpeg,image/png,image/webp"></label>
            </fieldset>
            <fieldset class="form-fieldset product-edit-file">
                <legend class="form-legend">Catalogue PDF</legend>
                @if($media['catalogue'])
                    <a href="{{ $media['catalogue']['url'] }}">{{ $media['catalogue']['name'] }}</a>
                    <label class="editor-check"><input name="remove_catalogue" type="checkbox" value="1" @checked(old('remove_catalogue'))> Gỡ catalogue PDF</label>
                @else
                    <p class="form-hint">Chưa có catalogue PDF</p>
                @endif
                <label>{{ $media['catalogue'] ? 'Tải catalogue PDF thay thế' : 'Tải catalogue PDF' }} <input name="catalogue" type="file" accept="application/pdf"></label>
            </fieldset>
            @if($media['cover'] || $media['catalogue'])
                <p class="form-hint">Thay thế hoặc gỡ tệp chỉ có hiệu lực khi lưu sản phẩm.</p>
            @endif
        </div>
        <fieldset class="form-fieldset product-edit-file">
            <legend class="form-legend">Bộ ảnh sản phẩm</legend>
            <label>Tải thêm ảnh sản phẩm
                <input name="gallery_images[]" type="file" multiple accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
            </label>
            <p class="form-hint">Chọn nhiều tệp cùng lúc. Tối đa {{ \App\Models\Product::MAX_GALLERY_IMAGES }} ảnh ngoài ảnh bìa, mỗi ảnh tối đa 5 MB.</p>
            @if($product?->galleryImages->isNotEmpty())
                <ul class="product-edit-gallery">
                    @foreach($product->galleryImages as $image)
                        <li>
                            <a class="editor-image-link" href="{{ route('staff.products.gallery-media', ['product' => $product, 'file' => $image->id]) }}" target="_blank" rel="noopener">
                                <img src="{{ route('staff.products.gallery-media', ['product' => $product, 'file' => $image->id]) }}" alt="" loading="lazy">
                                <span>{{ $image->original_name }}</span>
                            </a>
                            <label class="editor-check">
                                <input name="remove_gallery_images[]" type="checkbox" value="{{ $image->id }}" @checked(in_array($image->id, (array) old('remove_gallery_images', [])))>
                                Gỡ ảnh <span class="sr-only">{{ $image->original_name }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif
        </fieldset>
        <div id="variants">
            @foreach(old('variants', collect($variants)->values()->toArray()) as $row => $variant)
                @include('backend.staff.products.variant', ['prefix' => "variants[$row]", 'variant' => $variant])
            @endforeach
        </div>
        <button type="button" class="btn btn--outline" id="add-variant">Thêm quy cách</button>
        <template id="variant-template">@include('backend.staff.products.variant', ['prefix' => 'variants[__row__]', 'variant' => []])</template>
        <template id="spec-template">@include('backend.staff.products.spec', ['prefix' => '__spec__', 'spec' => []])</template>
        <div><button class="btn btn--gold">{{ !$product || $product->status === 'draft' ? 'Lưu nháp' : 'Lưu thay đổi' }}</button></div>
    </form>
    @if($actionUrls['preview']) <p><a href="{{ $actionUrls['preview'] }}">Xem trước</a></p> @endif
    @foreach(['publish' => 'Xuất bản', 'hide' => 'Ẩn sản phẩm'] as $action => $label)
        @if($actionUrls[$action])
            <form method="POST" action="{{ $actionUrls[$action] }}">@csrf <button class="btn btn--outline">{{ $label }}</button></form>
        @endif
    @endforeach
    <script>
        const variants = document.querySelector('#variants');
        let row = Date.now();
        document.querySelector('#add-variant').addEventListener('click', () => {
            const template = document.querySelector('#variant-template').innerHTML;
            variants.insertAdjacentHTML('beforeend', template.replaceAll('__row__', row++));
        });
        variants.addEventListener('click', event => {
            const button = event.target.closest('[data-spec-prefix]');
            if (!button) return;
            const prefix = button.dataset.specPrefix + '[' + row++ + ']';
            const template = document.querySelector('#spec-template').innerHTML;
            button.insertAdjacentHTML('beforebegin', template.replaceAll('__spec__', prefix));
        });
    </script>
    </div>
</section>
@endsection
