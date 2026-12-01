<aside class="contact-summary" aria-labelledby="contact-title">
    <header class="quote-summary__heading">
        <p>Kết nối với {{ $siteBrand['name'] }}</p>
        <h1 id="contact-title">Thông tin liên hệ</h1>
    </header>
    <div class="editorial-card contact-summary__card">
        <dl>
            <div><dt>Website chính thức</dt><dd>banigroup.vn</dd></div>
            @if($contactInfo['address'] ?? null)
                <div><dt>Địa chỉ</dt><dd>{{ $contactInfo['address'] }}</dd></div>
            @endif
            @if($contactInfo['phone'] ?? null)
                <div><dt>Điện thoại</dt><dd>{{ $contactInfo['phone'] }}</dd></div>
            @endif
            @if($contactInfo['email'] ?? null)
                <div><dt>Email</dt><dd>{{ $contactInfo['email'] }}</dd></div>
            @endif
        </dl>
        @unless(($contactInfo['address'] ?? null) || ($contactInfo['phone'] ?? null) || ($contactInfo['email'] ?? null))
            <p>Vui lòng dùng biểu mẫu để gửi thông tin liên hệ và nhu cầu của bạn.</p>
        @endunless
    </div>
    <a href="{{ $catalogueUrl }}" class="editorial-contact-link">Xem sản phẩm để yêu cầu báo giá</a>
</aside>
