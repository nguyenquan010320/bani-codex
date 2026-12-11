<section id="thong-tin-lien-he" class="contact-summary" aria-labelledby="contact-title" tabindex="-1">
    <header class="quote-summary__heading">
        <h1 id="contact-title">Thông tin liên hệ</h1>
    </header>
    <div class="contact-summary__card">
        @if($contactInfo['company_name']) <p class="contact-summary__company">{{ $contactInfo['company_name'] }}</p> @endif
        @include('public.partials.company-contact')
    </div>
    <a href="{{ $catalogueUrl }}" class="btn btn--gold editorial-contact-link" data-contact-dock-avoid>Xem sản phẩm để yêu cầu báo giá</a>
</section>
