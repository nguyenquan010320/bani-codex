<picture class="cover-picture">
    @if($cover['srcset'] ?? [])
        <source type="image/webp" srcset="{{ implode(', ', $cover['srcset']) }}" sizes="{{ $imageSizes }}">
    @endif
    <img src="{{ $cover['url'] }}" alt="{{ $cover['alt'] ?? '' }}"
        @isset($imageClass) class="{{ $imageClass }}" @endisset
        @isset($imageWidth) width="{{ $imageWidth }}" height="{{ $imageHeight }}" @endisset
        @if($imagePriority ?? false) fetchpriority="high" @endif
        @if($imageLazy ?? false) loading="lazy" @endif>
</picture>
