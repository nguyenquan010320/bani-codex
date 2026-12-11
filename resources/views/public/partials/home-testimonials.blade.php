<section class="home-section" id="khach-hang" aria-labelledby="home-testimonials-title">
    <div class="container">
        @include('public.partials.home-showcase-heading', [
            'headingId' => 'home-testimonials-title', 'heading' => $copy['testimonials_heading']['value'],
        ])
        <div class="home-grid">
            @foreach($testimonials as $testimonial)
                <figure class="home-testimonial" data-contact-dock-avoid>
                    <div class="home-testimonial__top">
                        <span class="home-testimonial__quote" aria-hidden="true">“</span>
                        @if($testimonialsAreIllustrative)
                            <span class="home-testimonial__label">Nội dung minh họa</span>
                        @endif
                    </div>
                    <blockquote><p>{{ $testimonial['quote'] }}</p></blockquote>
                    <figcaption class="home-testimonial__person">
                        @if(!empty($testimonial['avatar']))
                            <img src="{{ asset($testimonial['avatar']) }}" alt="" width="48" height="48" loading="lazy">
                        @endif
                        <div>
                            <strong>{{ $testimonial['name'] }}</strong>
                            @if(!empty($testimonial['role']))
                                <span>{{ $testimonial['role'] }}</span>
                            @endif
                        </div>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
