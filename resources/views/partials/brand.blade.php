@if($siteBrand['logoUrl'])
    <span class="brand-mark__crop @unless($siteBrand['usesBundledLogo']) brand-mark__crop--full @endunless" aria-hidden="true">
        <img src="{{ $siteBrand['logoUrl'] }}" alt="" width="120" height="80">
    </span>
@endif
<span class="brand-mark__name">{{ $siteBrand['name'] }}</span>
