<footer @class(['site-footer', 'company-footer', 'company-footer--preview' => $footerPreview ?? false])>
    <div class="container site-footer__inner company-footer__inner">
        <div class="company-footer__identity">
            <a href="{{ $navUrls['home'] }}" class="company-footer__brand">
                @if($siteBrand['logoUrl'])
                    <img class="home-logo" src="{{ $siteBrand['logoUrl'] }}" width="90" height="56" alt="">
                @endif
                <span><strong>{{ $siteBrand['name'] }}</strong><small>banigroup.vn</small></span>
            </a>
            <p class="company-footer__legal">{{ $contactInfo['company_name'] }}</p>
            <a class="company-footer__link" href="{{ $navUrls['about'] }}">Giới thiệu Bani Group</a>
        </div>

        @if($contactInfo['address'] || $contactInfo['hotlines'] || $contactInfo['email'])
            <div class="company-footer__group">
                <h2>Thông tin liên hệ</h2>
                @include('public.partials.company-contact')
            </div>
        @endif

        @if($contactInfo['maps_url'])
            <div class="company-footer__group" data-contact-dock-avoid>
                <h2>Google Maps</h2>
                @if($contactInfo['maps_embed_url'])
                    <iframe class="company-footer__embed" title="Vị trí Bani Group trên Google Maps" src="{{ $contactInfo['maps_embed_url'] }}"
                        loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                @elseif($contactInfo['address'])
                    <p>{{ $contactInfo['address'] }}</p>
                @endif
                <a class="company-footer__link" href="{{ $contactInfo['maps_url'] }}" target="_blank" rel="noopener">Mở trong Google Maps</a>
            </div>
        @endif

        @if($contactInfo['facebook_url'])
            <div class="company-footer__group" data-contact-dock-avoid>
                <h2>Facebook</h2>
                <p>{{ $contactInfo['facebook_name'] }}</p>
                <iframe class="company-footer__embed company-footer__embed--facebook" title="Fanpage {{ $contactInfo['facebook_name'] }}"
                    src="{{ $contactInfo['facebook_embed_url'] }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"></iframe>
                <a class="company-footer__link" href="{{ $contactInfo['facebook_url'] }}" target="_blank" rel="noopener">Xem trên Facebook</a>
            </div>
        @endif
    </div>
</footer>
