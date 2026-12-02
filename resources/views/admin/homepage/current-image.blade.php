<div class="admin-home-editor__image">
    <img src="{{ route('staff.website.home.image', ['block' => $block, 'file' => $image->id]) }}" alt="Ảnh đã tải lên"
        width="120" height="76">
    <span>{{ $image->original_name }}</span>
</div>
