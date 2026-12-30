<?php

/*
|--------------------------------------------------------------------------
| Identitas visual
|--------------------------------------------------------------------------
|
| Satu sumber warna merek. Dipakai oleh layout admin (variabel --bs-primary),
| beranda publik, manifest, dan halaman error. Warna yang sama dipakai juga
| di aplikasi Flutter (lib/core/theme/app_colors.dart).
|
*/

return [
    'colors' => [
        // Teks putih di atas warna ini: kontras 6.3:1 (WCAG AA).
        'primary' => '#0E6B66',
        'primary_dark' => '#0A4F4B',
        'primary_soft' => '#E3F0EE',
        // Titik kunyit: tanda khas merek. Jangan dipakai sebagai warna teks di latar terang.
        'accent' => '#E3A72F',
        'paper' => '#F7F5F1',
        'ink' => '#1C1B19',
        'ink_2' => '#57534E',
        'muted' => '#8A857D',
    ],

    // Berkas merek di public/. Ganti berkasnya, bukan path-nya.
    'files' => [
        'logo' => 'logo.svg',
        'logo_icon' => 'logo-icon.svg',
        'logo_light' => 'logo-light.svg',
        'favicon' => 'favicon.ico',
        'favicon_svg' => 'favicon.svg',
        'favicon_png' => 'favicon-32x32.png',
        'apple_touch_icon' => 'apple-touch-icon.png',
        'manifest' => 'site.webmanifest',
        'og_image' => 'og-image.png',
    ],
];
