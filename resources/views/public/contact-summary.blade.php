<aside id="thong-tin-lien-he" class="contact-summary" aria-labelledby="contact-title" tabindex="-1">
    <header class="quote-summary__heading">
        <p>Kết nối với {{ $siteBrand['name'] }}</p>
        <h1 id="contact-title">Thông tin liên hệ</h1>
    </header>
    <div class="editorial-card contact-summary__card">
        @if($contactInfo['company_name']) <p class="contact-summary__company">{{ $contactInfo['company_name'] }}</p> @endif
        @include('public.partials.company-contact')
        @if($contactInfo['maps_url'])
            <a class="contact-summary__map" data-contact-dock-avoid href="{{ $contactInfo['maps_url'] }}" target="_blank" rel="noopener">Mở trong Google Maps</a>
        @endif
    </div>
    <a href="{{ $catalogueUrl }}" class="editorial-contact-link" data-contact-dock-avoid>Xem sản phẩm để yêu cầu báo giá</a>
</aside>
