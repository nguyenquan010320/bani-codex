<a class="card-image-link" href="{{ $cardUrl }}" aria-label="Xem {{ $cardTitle }}">
    @include('public.partials.cover-image', ['imageLazy' => $imageLazy ?? true])
</a>
