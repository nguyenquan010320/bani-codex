@if($paginator->hasPages())
<nav class="pagination" aria-label="Phân trang">
    <span>Trang {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
    @if($previous = $paginator->previousPageUrl())
        <a class="pagination__link" href="{{ $previous }}">Trước</a>
    @endif
    @if($next = $paginator->nextPageUrl())
        <a class="pagination__link" href="{{ $next }}">Sau</a>
    @endif
</nav>
@endif
