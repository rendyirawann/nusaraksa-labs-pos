<?php

/*
|--------------------------------------------------------------------------
| SEO
|--------------------------------------------------------------------------
|
| Nilai default untuk partial `partials/seo.blade.php`. Setiap halaman bisa
| menimpanya lewat @section('title'), @section('meta_description') dan
| @section('og_image'). Nilai yang diisi di menu Pengaturan (Settings) tetap
| didahulukan oleh App\Support\Brand.
|
*/

return [
    'site_name' => env('APP_NAME', 'Nusaraksa Labs POS'),

    'description' => env('APP_DESCRIPTION', 'Aplikasi kasir cloud untuk kafe, resto, dan toko: pesanan, dapur, stok, shift kasir, dan laporan penjualan dalam satu sistem.'),

    'keywords' => env('SEO_KEYWORDS', 'aplikasi kasir, aplikasi kasir online, pos kafe, pos restoran, kasir umkm, kitchen display, laporan penjualan, manajemen stok'),

    // Path relatif terhadap public/ atau URL absolut.
    'og_image' => env('SEO_OG_IMAGE', 'og-image.png'),

    'locale' => 'id_ID',

    'author' => env('SEO_AUTHOR', 'Nusaraksa Labs'),

    // Seluruh situs di-noindex bila bukan production, agar local/staging tidak terindeks.
    'index_non_production' => (bool) env('SEO_INDEX_NON_PRODUCTION', false),

    // Parameter tracking yang dibuang dari URL canonical.
    'strip_query' => ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid', 'ref'],

    'organization' => [
        'name' => 'Nusaraksa Labs',
        'url' => env('COMPANY_URL', 'http://127.0.0.1:8882'),
    ],
];
