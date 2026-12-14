<section class="home-hero" aria-label="Banner trang chủ" aria-roledescription="trình chiếu" data-home-hero>
    <h1 class="sr-only" id="home-title">{{ $homeSettings?->banner_title ?? \App\Models\HomePageSetting::BANNER_TITLE }}</h1>
    <div class="home-hero__window">
        @foreach($heroSlides as $slot => $slide)
            <div class="home-hero__slide" role="group" aria-roledescription="slide"
                aria-label="{{ $loop->iteration }} / {{ $loop->count }}" data-hero-slide="{{ $slot }}"
                @if($loop->first) data-hero-active @else aria-hidden="true" inert @endif>
                <picture class="home-hero__visual">
                    <source media="(min-width: 1024px)" srcset="{{ $slide['desktop']['srcset'] }}"
                        @if($slide['desktop']['responsive']) sizes="100vw" @endif>
                    @if($slide['mobile']['responsive'])
                        <source srcset="{{ $slide['mobile']['srcset'] }}" sizes="100vw">
                    @endif
                    <img src="{{ $slide['mobile']['url'] }}" alt="{{ $slide['alt'] }}"
                        @if($loop->first) fetchpriority="high" @else loading="lazy" @endif>
                </picture>
            </div>
        @endforeach
    </div>
</section>
