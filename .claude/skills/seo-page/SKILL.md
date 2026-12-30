---
name: seo-page
description: Menambah atau mengubah halaman publik Nusaraksa Labs POS yang SEO-ready (title, meta description, canonical, Open Graph, JSON-LD, sitemap.xml dan robots.txt dinamis, noindex di luar production). Pakai saat membuat halaman situs publik baru atau mengubah meta halaman.
---

# Halaman SEO

1. Rute GET di grup `throttle:public` pada `routes/web.php`, controller di `app/Http/Controllers/Frontend`.
2. View memperluas `layouts.site` (sudah memuat `partials.seo` → `partials.meta`). Isi `@section('title', '...')` dan `@section('meta_description', '...')` (≤155 karakter, Bahasa Indonesia alami). `@section('robots', '...')` bila halaman perlu aturan robots sendiri.
3. Schema tambahan lewat `@push('jsonld')`; encode dengan `json_encode(..., JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG)`. Harga di schema harus sama dengan `PlanSeeder`/tabel `plans`, bukan angka karangan.
4. Satu `<h1>` per halaman, heading berurutan, teks tautan deskriptif, gambar dengan `alt`, `width`/`height`, dan `loading="lazy"` di bawah lipatan.
5. Tambahkan URL ke daftar di `Frontend\SeoController::sitemap()` lalu hapus cache: `php artisan cache:forget site:sitemap` (di-cache 1 jam). Halaman privat ditambahkan ke `Disallow` di `robots()`.
6. Indeks hanya aktif bila `APP_ENV=production` (atau `SEO_INDEX_NON_PRODUCTION=true`). Di luar itu meta robots + `X-Robots-Tag` noindex dan `robots.txt` memblokir semua. `/admin` dan `/api` selalu noindex.
7. Canonical dan `og:url` memakai `url()->current()` (tanpa query string), jadi parameter pelacakan tidak ikut. Gambar OG dan deskripsi bawaan berasal dari `$brand` (menu Pengaturan, cadangan `config/seo.php`).
8. Ikuti skill `ui-and-branding` untuk susunan section berwarna.
9. Test di `tests/Feature/Site/PublicSiteTest.php`: halaman 200, judul dan meta ada, URL muncul di `/sitemap.xml`.
