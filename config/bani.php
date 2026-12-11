<?php

$verifiedMapsUrl = 'https://maps.app.goo.gl/HwCVCSU2NeFNGJm38';
$mapsUrl = env('BANI_MAPS_URL') ?: $verifiedMapsUrl;

return [
    'company_slogan' => ['KIẾN TẠO KHÔNG GIAN', 'NÂNG TẦM GIÁ TRỊ'],
    'home_banners' => [
        'aac' => 'Bani Group cung ứng tấm panel ALC và gạch bê tông khí chưng áp cho công trình',
        'interior' => 'Thiết kế, thi công nội và ngoại thất Bani Group',
        'art' => 'Tranh sơn mài, phù điêu và tượng của Bani Group',
    ],
    'company_intro' => 'Bani Group hoạt động trong bốn lĩnh vực, với trọng tâm là cung cấp bê tông khí chưng áp cho công trình. Bên cạnh vật liệu xây dựng, công ty còn hoạt động trong lĩnh vực bất động sản, nội thất và mỹ thuật.',
    'contact' => [
        'company_name' => env('BANI_COMPANY_NAME') ?: 'CÔNG TY TNHH TƯ VẤN ĐẦU TƯ VÀ THƯƠNG MẠI BANIGROUP',
        'address' => env('BANI_CONTACT_ADDRESS') ?: '85 Âu Cơ, phường Kinh Bắc, thành phố Bắc Ninh',
        'phone' => env('BANI_CONTACT_PHONE') ?: '09 6263 3855',
        'second_phone' => env('BANI_CONTACT_SECOND_PHONE') ?: '0945 394 388',
        'email' => env('BANI_CONTACT_EMAIL') ?: 'congtybanigroup99@gmail.com',
        'maps_url' => $mapsUrl,
        'maps_embed_url' => env('BANI_MAPS_EMBED_URL', $mapsUrl === $verifiedMapsUrl
            ? 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d4117.260386681396!2d106.0670693!3d21.189542700000004!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31350c1e805cc029%3A0x3cfd48ff3cb6242!2zODUgxJDGsOG7nW5nIMOCdSBDxqEsIEtpbmggQuG6r2MsIELhuq9jIE5pbmggMjIwMDAwLCBWaeG7h3QgTmFt!5e1!3m2!1svi!2s!4v1796113463048!5m2!1svi!2s'
            : null),
        'facebook_url' => env('BANI_FACEBOOK_URL'),
        'facebook_name' => env('BANI_FACEBOOK_NAME'),
        'zalo_url' => env('BANI_ZALO_URL'),
        'messenger_url' => env('BANI_MESSENGER_URL'),
    ],
    // Approved member companies. Entries have a name and optional logo and website URL.
    'member_companies' => [],
    // Approved website feedback only. Entries have quote, name and optional role and avatar.
    'testimonials' => [],
    // Approved vacancies only. Entries have a title, an application URL and an optional image.
    'recruitment' => [],
    'inquiry_mail_to' => env('BANI_INQUIRY_MAIL_TO'),
    'inquiry_mail_retry_after' => 60,
    'display_timezone' => 'Asia/Ho_Chi_Minh',
];
