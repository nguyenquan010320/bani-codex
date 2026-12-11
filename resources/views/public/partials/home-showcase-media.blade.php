@if($cover)
    <figure class="home-media {{ $mediaClass }}">
        @include('public.partials.cover-image', ['imageLazy' => true])
        @isset($caption)<figcaption>{{ $caption }}</figcaption>@endisset
    </figure>
@else
    <div class="{{ $mediaClass }} home-item__placeholder">{{ $missingLabel }}</div>
@endif
