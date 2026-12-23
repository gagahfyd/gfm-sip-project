<?php

return [
    'name' => env('COMPANY_NAME', 'PT Golden Fortune Makmur'),
    'name_upper' => env('COMPANY_NAME_UPPER', 'PT GOLDEN FORTUNE MAKMUR'),
    'tagline' => env('COMPANY_TAGLINE', 'Pengadaan Barang dan Jasa'),
    'address' => env('COMPANY_ADDRESS', 'Asri, RT.022/RW.010, Karas, Puro, Karangmalang, Kab. Sragen, Jawa Tengah'),
    'city' => env('COMPANY_CITY', 'Sragen'),
    'phone' => env('COMPANY_PHONE', '085177155589'),
    'email' => env('COMPANY_EMAIL', 'goldenfortunemakmur@gmail.com'),

    'director' => [
        'name' => env('COMPANY_DIRECTOR_NAME', 'Febry Nurcahyo Alfath, S.E'),
        'title' => env('COMPANY_DIRECTOR_TITLE', 'Direktur'),
    ],

    'bank' => [
        'name' => env('COMPANY_BANK_NAME', 'Mandiri'),
        'account_number' => env('COMPANY_BANK_ACCOUNT_NUMBER', '-'),
        'account_holder' => env('COMPANY_BANK_ACCOUNT_HOLDER', 'PT Golden Fortune Makmur'),
    ],

    'assets' => [
        'disk' => 'local',
        'logo' => 'document-assets/company/logo.png',
        'stamp' => 'document-assets/company/stempel-gfm.png',
        'director_signature' => 'document-assets/company/tanda-tangan-direktur.png',
    ],
];
