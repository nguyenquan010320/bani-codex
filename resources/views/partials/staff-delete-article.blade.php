<form method="POST" action="{{ $deleteUrl }}" hidden data-confirm-message="{{ $deleteMessage }}" data-confirm-label="Xóa vĩnh viễn">
    @csrf
    @method('DELETE')
    <button class="btn btn--danger" type="submit">{{ $deleteLabel }}</button>
</form>
