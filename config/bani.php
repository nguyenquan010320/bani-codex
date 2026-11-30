<?php

return [
    'contact' => [
        'address' => env('BANI_CONTACT_ADDRESS'),
        'phone' => env('BANI_CONTACT_PHONE'),
        'email' => env('BANI_CONTACT_EMAIL'),
    ],
    'inquiry_mail_to' => env('BANI_INQUIRY_MAIL_TO'),
    'inquiry_mail_retry_after' => 60,
    'display_timezone' => 'Asia/Ho_Chi_Minh',
];
