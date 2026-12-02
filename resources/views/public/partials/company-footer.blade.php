<footer id="chan-trang" class="site-footer company-footer">
    <div class="container site-footer__inner company-footer__inner">
        <div class="company-footer__identity">
            <a href="{{ $navUrls['home'] }}" class="company-footer__brand" aria-label="{{ $siteBrand['name'] }} · Trang chủ" aria-describedby="footer-slogan">
                @if($siteBrand['logoUrl'])
                    <img class="home-logo" src="{{ $siteBrand['logoUrl'] }}" width="90" height="56" alt="">
                @endif
                @include('public.partials.brand-slogan', [
                    'sloganId' => 'footer-slogan', 'sloganLines' => [$footerCopy['footer_slogan_first']['value'], $footerCopy['footer_slogan_second']['value']],
                ])
            </a>
            @if($contactInfo['company_name']) <p class="company-footer__legal">{{ $contactInfo['company_name'] }}</p> @endif
            <a class="company-footer__link" href="{{ $navUrls['about'] }}">{{ $footerCopy['footer_about_label']['value'] }}</a>
        </div>

        @if($contactInfo['address'] || $contactInfo['hotlines'] || $contactInfo['email'])
            <div class="company-footer__group">
                <h2>Thông tin liên hệ</h2>
                @include('public.partials.company-contact', ['contactLabels' => $footerCopy])
            </div>
        @endif

        @if($contactInfo['maps_url'])
            <div class="company-footer__group" data-contact-dock-avoid>
                <h2>Google Maps</h2>
                @if($contactInfo['address'])
                    <p>{{ $contactInfo['address'] }}</p>
                @endif
                <a class="company-footer__link" href="{{ $contactInfo['maps_url'] }}" target="_blank" rel="noopener">{{ $footerCopy['footer_maps_label']['value'] }}</a>
                @if($contactInfo['maps_embed_url'])
                    <button type="button" class="btn btn--gold btn--sm" data-map-toggle
                        aria-expanded="false" aria-controls="footer-map" hidden>Xem bản đồ</button>
                    <div id="footer-map" class="company-footer__map" hidden>
                        <template>
                            <iframe class="company-footer__embed" title="Vị trí Bani Group trên Google Maps"
                                src="{{ $contactInfo['maps_embed_url'] }}" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                        </template>
                    </div>
                @endif
            </div>
        @endif

        @if($contactInfo['facebook_url'] || \App\Support\PublicReview::enabled())
            <section class="company-footer__group company-footer__facebook" aria-labelledby="footer-facebook-title" data-contact-dock-avoid>
                <h2 id="footer-facebook-title">Fanpage Facebook</h2>
                @if($contactInfo['facebook_url'])
                    <iframe class="company-footer__embed" title="Fanpage {{ $contactInfo['facebook_name'] }}"
                        src="{{ $contactInfo['facebook_embed_url'] }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    <a class="company-footer__link" href="{{ $contactInfo['facebook_url'] }}" target="_blank" rel="noopener">{{ $footerCopy['footer_facebook_label']['value'] }}</a>
                @else
                    <div class="company-footer__embed company-footer__embed--empty">
                        <img src="{{ asset('brand/social/facebook.png') }}" width="32" height="32" alt="" loading="lazy">
                        <p>Chưa cấu hình fanpage Facebook</p>
                    </div>
                @endif
            </section>
        @endif
    </div>
</footer>
