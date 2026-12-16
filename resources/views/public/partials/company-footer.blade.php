@php($footerSocials = array_filter(['Zalo' => $contactInfo['zalo_url'], 'Messenger' => $contactInfo['messenger_url']]))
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
        </div>

        @if($contactInfo['address'] || $contactInfo['hotlines'] || $contactInfo['email'] || $footerSocials)
            <div class="company-footer__group">
                <h2>Thông tin liên hệ</h2>
                @include('public.partials.company-contact', ['contactLabels' => $footerCopy, 'contactSocials' => $footerSocials])
            </div>
        @endif

        @if($contactInfo['maps_embed_url'])
            <section class="company-footer__group" aria-labelledby="footer-map-title">
                <h2 id="footer-map-title">Google Maps</h2>
                <div id="footer-map" class="company-footer__map" data-map-embed>
                    <template>
                        <iframe class="company-footer__embed" title="Vị trí Bani Group trên Google Maps"
                            src="{{ $contactInfo['maps_embed_url'] }}" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                    </template>
                </div>
            </section>
        @endif
    </div>
</footer>
