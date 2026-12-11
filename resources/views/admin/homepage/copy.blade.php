<form id="{{ $formId ?? 'sua-'.$blockKey }}" class="editor-form admin-home-featured" method="POST"
    action="{{ route('staff.website.home.copy', $blockKey) }}" aria-label="Chữ hiển thị · {{ $blockTitle }}">
    @csrf
    @if(session('homepage_saved') === $blockKey)
        <p class="alert alert--success" role="status">Đã lưu chữ hiển thị.</p>
    @endif
    <p class="form-hint">Để trống ô muốn dùng mặc định rồi lưu.</p>
    <div class="settings-form__grid">
        @include('admin.copy-fields', ['fields' => $fields])
    </div>
    <div><button class="btn btn--gold">Lưu chữ hiển thị</button></div>
</form>
