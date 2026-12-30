---
name: project-setup
description: Menyiapkan project Laravel baru yang disalin dari base ini (rename identitas, logo/favicon, security headers, throttle, anti-injection, CSRF, anti-spam, SEO, halaman error, standar kode, dokumentasi, Laravel Boost, CLAUDE.md, skill project, verifikasi). Pakai saat pengguna berkata "jalankan skill project-setup" atau saat folder ini baru disalin menjadi project lain.
---

# Project setup (idempoten)

Skill ini menyimpan seluruh prompt setup bagian 0–16. Aman dijalankan ulang: setiap
langkah DIPERIKSA dulu, dan hanya dikerjakan bila belum sesuai. Contoh:

- Branch `setup/<slug>` sudah ada → pakai, jangan buat ulang.
- Key `.env` sudah benar → biarkan; jangan regenerate APP_KEY bila nama project tidak berubah
  (regenerate membuat sesi & data `encrypted` lama tidak terbaca).
- Logo/favicon sudah memakai nama project → jangan gambar ulang kecuali diminta.
- Middleware/limiter/partial SEO sudah ada → perbaiki di tempat, jangan buat duplikat.

Rujukan implementasi di project ini (Nusaraksa Labs POS):

| Bagian | Lokasi |
|---|---|
| Security headers / CSP | `app/Http/Middleware/SecurityHeaders.php`, `config/security.php` |
| Blokir URL mencurigakan | `app/Http/Middleware/BlockSuspiciousRequests.php` |
| Rate limiter per-route | `app/Providers/AppServiceProvider.php` (`configureRateLimiting`) |
| Anti spam (honeypot + time-trap) | `app/Http/Middleware/ProtectAgainstSpam.php`, `resources/views/components/honeypot.blade.php` |
| SEO | `config/seo.php`, `resources/views/partials/seo.blade.php`, `app/Http/Controllers/Frontend/SeoController.php` |
| Halaman error | `resources/views/errors/` |
| Branding | `public/logo*.svg`, `public/favicon*`, `app/Support/Brand.php` |

---

## 0. DETEKSI IDENTITAS PROJECT OTOMATIS

Kerjakan pertama. Jangan bertanya ke pengguna kecuali benar-benar tidak bisa disimpulkan.
- Ambil nama folder project yang sedang dibuka (root workspace di htdocs), contoh "mail-sync".
- Turunkan otomatis:
  * PROJECT_NAME  : nama folder diubah ke Title Case dan dirapikan (mail-sync → "Mail Sync"). Akronim tetap kapital (pos → POS).
  * PROJECT_SLUG  : kebab-case dari nama folder (mail-sync) → composer, package.json, cookie, cache prefix.
  * PROJECT_SHORT : inisial/singkatan 1–3 huruf dari PROJECT_NAME (Mail Sync → "MS") → ikon logo & favicon.
  * DB_DATABASE   : snake_case dari nama folder (mail_sync).
  * APP_URL       : pertahankan nilai yang ada di .env.
- Susun PROJECT_DESCRIPTION (1–2 kalimat, Bahasa Indonesia, maks ±155 karakter) dan 5–10 kata kunci
  dengan membaca: nama folder, README, routes/, app/Models, app/Http/Controllers, migration, dan judul menu.
  Deskripsi harus menggambarkan fungsi aplikasi sebenarnya. Jika project masih template, susun dari arti nama project.
- Pilih WARNA_UTAMA dan WARNA_SEKUNDER yang cocok dengan tema/nama project, kontras baik
  (WCAG AA untuk teks putih di atas warna utama). Jika tema base sudah punya warna primary, selaraskan.
- Semua pesan error dan validasi memakai Bahasa Indonesia.
- Tampilkan hasil deteksi (nama, slug, singkatan, deskripsi, keyword, warna) di awal, lalu lanjutkan.

## ATURAN KERJA (WAJIB)

1. Sebelum mengubah apa pun: buat branch git `setup/<PROJECT_SLUG>` dan commit kondisi awal.
2. Audit dulu, baru ubah. Baca bootstrap/app.php, config/, routes/, app/Http/Middleware, app/Providers,
   resources/views (layouts, partials, auth, errors), resources/js, vite.config.js, public/.
   Base ini SUDAH punya middleware keamanan (key SECURITY_*, RATE_LIMIT_*, CORS_*, TRUSTED_PROXIES di .env).
   Perbaiki/lengkapi yang ada, JANGAN membuat middleware atau header duplikat.
3. Jangan menghapus fitur, route, atau logika bisnis. Jangan mengubah hal di luar cakupan tugas.
4. Jangan menampilkan nilai rahasia (.env password, APP_KEY, secret) di output atau log.
5. Tidak boleh ada white screen, error 500, error JS di console, CSP violation, aset 404,
   atau tombol/fitur yang tidak berfungsi setelah perubahan.
6. Tampilkan rencana kerja singkat, kerjakan bertahap per bagian (commit per bagian), lalu beri laporan akhir.
7. Manfaatkan skill/plugin yang TERPASANG. Jika tidak terpasang, lanjutkan tanpa skill tersebut:
   superpowers (brainstorming → writing-plans → executing-plans, systematic-debugging,
   verification-before-completion), frontend-design, webapp-testing, semgrep & supply-chain-risk-auditor,
   skill-creator, dan dokumentasi Laravel Boost.

## 1. RENAME & IDENTITAS PROJECT

- Cari SEMUA sisa nama lama (case-insensitive): "StarterTemp", nama folder base lama, "Laravel"
  di title/meta/footer, dan nama lama lain. Ganti ke PROJECT_NAME / PROJECT_SLUG.
- .env dan .env.example: APP_NAME, DB_DATABASE, MAIL_FROM_NAME="${APP_NAME}",
  SESSION_COOKIE=<slug>_session, CACHE_PREFIX=<slug>_cache, APP_DESCRIPTION.
  .env.example TIDAK boleh berisi password/secret asli.
- `php artisan key:generate` dan generate ulang REVERB_APP_ID/KEY/SECRET acak.
- composer.json "name" + "description", package.json "name", README.md, config/app.php fallback.
- Navbar, sidebar, login/register/lupa password, template email, footer: pakai `config('app.name')`.
- Copyright footer: `&copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.` (APP_TIMEZONE=Asia/Jakarta).

## 2. LOGO & FAVICON BARU

- Logo SVG flat (tanpa gradien/glow) dari PROJECT_SHORT + warna bagian 0.
  Varian: logo.svg (ikon + teks), logo-icon.svg (ikon saja), logo-light.svg (untuk latar gelap).
- Generate dari SVG (sharp via node, atau Imagick/Pillow): favicon.ico (16/32/48), favicon.svg,
  favicon-32x32.png, apple-touch-icon.png (180), android-chrome-192x192.png, android-chrome-512x512.png,
  og-image.png (1200x630), site.webmanifest.
- Ganti SEMUA referensi logo/favicon lama. Hapus file lama hanya jika tidak dipakai lagi.
  Cache busting `?v=filemtime`.

## 3. SECURITY HEADERS — target grade A, TIDAK TERLALU KETAT

Satu middleware global (perbaiki yang ada), diatur dari .env:
- CSP longgar: default-src 'self'; script-src 'self' 'unsafe-inline' + CDN yang dipakai
  (+ 'unsafe-eval' hanya jika Alpine/Vue runtime/library lain butuh); style-src 'self' 'unsafe-inline' https:;
  img-src 'self' data: blob: https:; font-src 'self' data: https:; connect-src 'self' + Reverb ws/wss
  + API/CDN; media-src 'self' data: blob: https:; frame-src 'self' + embed; frame-ancestors 'self';
  base-uri 'self'; form-action 'self'; object-src 'none'. APP_ENV=local: tambah Vite dev server
  (localhost/127.0.0.1:5173, http & ws). Scan blade/js/css untuk domain eksternal + SECURITY_CSP_EXTRA_HOSTS.
  Tanpa nonce/strict-dynamic. SECURITY_CSP_REPORT_ONLY tersedia (default false).
- X-Content-Type-Options nosniff, X-Frame-Options SAMEORIGIN, Referrer-Policy strict-origin-when-cross-origin,
  Permissions-Policy hanya mematikan yang tidak dipakai, HSTS hanya jika SECURITY_HSTS=true DAN HTTPS,
  hapus X-Powered-By (+ catatan expose_php=Off). JANGAN pasang COEP/COOP/CORP ketat.
- Header juga di halaman error & JSON. Jangan blokir /build, /css, /js, /images, /fonts, /storage,
  favicon, manifest, robots.txt, sitemap.xml.

## 4. ANTI THROTTLE BERLEBIHAN

- Limiter bernama dari RATE_LIMIT_* (web, login, password, write, api). Longgar untuk user normal;
  ketat hanya di login & reset password.
- Key per user ID jika login, per IP jika guest, DAN per route (agar satu halaman yang sibuk tidak
  memblokir halaman lain atau seluruh pengguna satu jaringan). Login: per email + IP.
- Aset statis, sitemap, robots, health check, broadcasting/auth, polling internal: tidak kena limiter ketat.
- TrustProxies benar di belakang Cloudflare/nginx. Respon 429 dengan Retry-After dan pesan jelas.

## 5. ANTI INJECTION

- Audit DB::raw/whereRaw/selectRaw/orderByRaw/DB::statement: wajib binding. Kolom sort/filter: whitelist.
- Audit `{!! !!}`. Semua input lewat FormRequest/validate(). Model pakai $fillable.
- Upload: mimes + max, nama acak, simpan di storage, tolak .php/.phtml/.svg/.html, .htaccess anti-eksekusi.
- SECURITY_BLOCK_SUSPICIOUS hanya memeriksa URL/query string, bukan body form.

## 6. ANTI ERROR CSRF (419)

- Semua form non-GET punya @csrf (+@method). Meta csrf-token di semua layout; axios/fetch/jQuery mengirim
  X-CSRF-TOKEN. APP_URL, SESSION_DOMAIN=null, SESSION_SECURE_COOKIE konsisten (peringatkan localhost vs 127.0.0.1).
- Tabel sessions ada. Tangani 419 di AJAX dengan pesan "Sesi kedaluwarsa, silakan muat ulang" + tombol reload.
- Pengecualian CSRF hanya untuk webhook eksternal.

## 7. ANTI SPAM

- Form publik: honeypot + time-trap (< 3 detik ditolak diam-diam) + rate limit.
- Cloudflare Turnstile opsional (TURNSTILE_ENABLED=false default).
- Throttle pengiriman email.

## 8. ANTI DEFACEMENT

- Document root = public/. .env, .git, composer.*, storage/logs tidak bisa diakses. Options -Indexes.
- Semua route ubah data: auth + authorization. Laporkan route yang bisa mengubah data tanpa auth.
- Catatan production di .env.example: APP_DEBUG=false, LOG_LEVEL=error. SRI untuk CDN bila memungkinkan.

## 9. SEO

- config/seo.php (APP_NAME, APP_DESCRIPTION, SEO_KEYWORDS, SEO_OG_IMAGE) + partials/seo.blade.php di semua
  layout publik; override via @section('title'), @section('meta_description'), @section('og_image').
- <html lang="id">, charset, viewport, title "Judul | Nama" (≤60), description (≤155), keywords, author,
  theme-color, canonical tanpa query tracking, Open Graph (og:locale=id_ID), Twitter summary_large_image,
  JSON-LD Organization + WebSite (+ WebApplication / SoftwareApplication).
- robots.txt (Disallow area privat, Sitemap), sitemap.xml dinamis (publik saja, lastmod, dicache, tanpa limiter).
- noindex,nofollow (meta + X-Robots-Tag) untuk auth, admin, error, dan seluruh situs bila APP_ENV != production.
- Satu h1 per halaman, alt gambar, lazy loading, width/height, aset via Vite, preconnect font.
- Buat beranda publik bila belum ada.

## 10. HALAMAN ERROR

- errors/layout.blade.php mandiri (CSS inline, tanpa @vite/DB/auth): logo SVG inline, nama app, kode, judul,
  pesan, tombol Kembali & Beranda, copyright, noindex.
- 400, 401, 403, 404, 405, 408, 413, 419, 422, 429, 500, 502, 503, 504 dengan pesan Indonesia.
  4xx boleh menampilkan pesan abort(); 5xx tidak.
- 422: web → redirect back withInput + @error per field + ringkasan; JSON → {message, errors} status 422.
  lang/id/validation.php lengkap, APP_LOCALE=id, APP_FALLBACK_LOCALE=en, APP_FAKER_LOCALE=id_ID.
- bootstrap/app.php withExceptions(): JSON konsisten {status, message, errors?}.

## 11. KEAMANAN (OWASP Top 10, ASVS L2)

A01 auth + Policy/Gate, anti-IDOR (scope ke tenant/pemilik). A02 cast encrypted untuk data sensitif,
$hidden, password hashed, cookie HttpOnly/SameSite/Secure, SESSION_ENCRYPT=true. A03 lihat bagian 5.
A04 konfirmasi + otorisasi + log untuk aksi berbahaya, signed URL. A05 APP_DEBUG=false, tanpa route debug,
config() di kode, .env tidak ter-commit. A06 composer audit + npm audit --omit=dev. A07 Password::defaults,
regenerate session, pesan login generik, token reset kedaluwarsa. A08 SRI, lock file, verifikasi webhook.
A09 log event keamanan di channel `security` (daily, 30 hari), tanpa data rahasia. A10 validasi URL dari user.
Model::preventSilentlyDiscardingAttributes() di non-production. Dokumentasikan di docs/SECURITY.md.

## 12. STANDAR KODE

- Deteksi stack & versi; ikuti konvensi versi yang dipakai (Laravel 11/12: bootstrap/app.php).
- Pint (preset laravel, commit terpisah "style: apply pint"), Larastan level ≥5, ESLint/Prettier untuk JS.
- Controller tipis, FormRequest, Service/Action, DB::transaction, Policy, Enum, API Resource, Job/Queue,
  eager loading + preventLazyLoading non-production, local scope, Blade component, migration dengan FK + index.
- Type hint, constructor promotion, match, early return. Penamaan sesuai konvensi Laravel.
- Conventional Commits.

## 13. DOKUMENTASI KODE

- PHPDoc Bahasa Indonesia di class & method public. .env.example dengan komentar per key.
- README.md lengkap. docs/: ARCHITECTURE.md, DATABASE.md (ERD Mermaid), SECURITY.md, DEPLOYMENT.md,
  API.md (jika ada routes/api.php), CHANGELOG.md (Keep a Changelog).

## 14. LARAVEL BOOST & PLUGIN CLAUDE

- `composer require laravel/boost --dev`, `php artisan boost:install` (Claude Code). Bila interaktif dan tidak
  bisa dijawab: berhenti, minta pengguna menjalankan manual.
- MCP laravel-boost di .mcp.json. Guidelines kustom di `.ai/guidelines/*.md`, skill di `.ai/skills/<nama>/SKILL.md`,
  lalu `php artisan boost:update`.
- Laporkan plugin yang terpasang/belum (superpowers, example-skills, semgrep, supply-chain-risk-auditor,
  ask-questions-if-underspecified) beserta perintah /plugin. Jangan memasang dari sumber lain tanpa izin.

## 15. CLAUDE.md & SKILL PROJECT

- CLAUDE.md di luar blok <laravel-boost-guidelines>, ±100–150 baris, spesifik project.
- Skill: laravel-feature, code-standards, security-review, validation-and-errors, ui-and-branding,
  seo-page, testing, deployment, project-setup (file ini). Frontmatter name + description wajib.
- `php artisan boost:update`. .gitignore: commit CLAUDE.md, .ai/, .claude/skills/, .claude/settings.json,
  .mcp.json; abaikan .claude/settings.local.json.

## 16. VERIFIKASI (WAJIB SEBELUM SELESAI)

1. composer install, npm install, npm run build tanpa error.
2. optimize:clear → config:cache, route:cache, view:cache → optimize:clear.
3. migrate --pretend dan route:list tanpa error.
4. pint --test lulus; phpstan analyse lulus.
5. composer audit, npm audit --omit=dev: tidak ada high/critical yang tidak dilaporkan.
6. php artisan test: security headers, halaman error, validasi 422 web & JSON, @csrf, honeypot,
   route terproteksi (302/401/403), robots & sitemap 200, meta SEO di beranda.
7. `php artisan serve --port=<port>` lalu `curl -I` halaman, aset, favicon, sitemap.
8. Buka beranda, login, dashboard di browser: tanpa CSP violation / console error.
9. Uji tiap kode error via route sementara (hapus setelahnya).
10. grep ulang: tanpa sisa nama lama, logo lama, atau secret ter-commit.
11. Validasi semua SKILL.md dan link di CLAUDE.md/docs.
12. Laporan akhir: identitas, file per bagian, temuan keamanan, hasil pint/phpstan/audit/test, skill,
    status plugin, tindakan manual tersisa (php.ini, web server, HTTPS, Cloudflare, Search Console).
