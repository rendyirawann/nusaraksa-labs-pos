# Keamanan

Ringkasan kontrol keamanan Nusaraksa Labs POS, disusun mengikuti area OWASP ASVS 4.0 level 2. Dokumen
ini menjelaskan apa yang sudah ada di kode, apa yang harus diatur di server, dan risiko yang masih
diterima. Ini bukan hasil audit pihak ketiga.

## Pengaturan wajib di server

| Pengaturan | Nilai produksi | Alasan |
|---|---|---|
| `APP_ENV` | `production` | Mengaktifkan indeks situs publik, kebijakan sandi ketat, URL HTTPS paksa |
| `APP_DEBUG` | `false` | Detail error dan stack trace tidak boleh tampil ke pengunjung |
| `APP_URL` | `https://domain-anda` | Dipakai `URL::forceRootUrl()` dan tautan email |
| HTTPS | aktif di web server / proxy | Semua lalu lintas terenkripsi; `URL::forceScheme('https')` di production |
| `SESSION_SECURE_COOKIE` | `true` | Cookie sesi hanya dikirim lewat HTTPS |
| `SECURITY_HSTS` | `true` setelah HTTPS stabil | Header HSTS (1 tahun, includeSubDomains); dikirim hanya pada request HTTPS |
| `TRUSTED_PROXIES` | IP proxy, atau `*` bila proxy satu-satunya jalan masuk | Tanpa ini IP klien di belakang proxy salah, rate limit dan log tidak akurat. Kosongkan bila tidak ada proxy. |
| `LOG_LEVEL` | `warning` | Log aplikasi tidak membanjiri disk |
| `CORS_ALLOWED_ORIGINS` | domain resmi saja | API hanya bisa dipanggil browser dari origin yang dikenal |
| `SEED_DEMO` | `false` | Data demo tidak masuk database produksi |
| `expose_php` (php.ini) | `Off` | Menyembunyikan versi PHP; middleware juga menghapus `X-Powered-By` |
| `TURNSTILE_ENABLED`, `TURNSTILE_SITE_KEY`, `TURNSTILE_SECRET_KEY` | opsional | Lapisan ketiga anti-bot di form publik bila spam masih lolos |

Selain itu: document root web server harus `public/`, dotfile (`.env`, `.git`) tidak boleh bisa diakses,
dan kata sandi akun bawaan seeder (`admin123`) wajib diganti setelah instalasi pertama.

## Kontrol per area

### V1 Arsitektur dan V4 kontrol akses

- Isolasi toko: shared schema dengan `tenant_id`, global scope `TenantScope` lewat trait
  `BelongsToTenant`, dan toko aktif dari `TenantContext` (bukan dari input). Middleware `tenant` berjalan
  sebelum route model binding sehingga ID milik toko lain menghasilkan 404 (anti-IDOR).
- Model tanpa global scope (`User`, `Subscription`, `OrderItem`, `ProductAddon`, `DailySequence`)
  difilter `tenant_id` secara eksplisit atau lewat induknya. Aturan validasi `exists`/`unique` dibatasi
  ke toko aktif.
- Otorisasi berbasis permission (spatie/laravel-permission) di setiap rute (`can:<permission>`) dan di
  `authorize()` FormRequest untuk aksi pesanan, shift, dan pengeluaran. Superadmin lolos lewat
  `Gate::before`.
- Akses fitur dibatasi paket (`module:<kode>`) dan masa langganan (`subscribed`, 402 untuk API).
- Akun yang diblokir ditolak oleh `forbid-banned-user`; API menolak login akun nonaktif atau diblokir.
- Test isolasi toko ada di `tests/Feature/Pos/*` (helper `otherTenant()`).

### V2 Autentikasi

- Login web per email/username: limiter `login` (5/menit per email+IP dan 20/menit per IP) ditambah
  penguncian bertingkat setelah gagal ke-3 (10, 15, 20, lalu 60 detik). Login API memakai limiter `login`.
- Pesan gagal login umum; percobaan gagal dicatat ke log `security` dengan identitas tersamar.
- Kebijakan sandi (`Password::defaults`): minimal 8 karakter, huruf dan angka; di production juga huruf
  besar-kecil dan pemeriksaan kebocoran (`uncompromised`).
- Token reset kata sandi kedaluwarsa 60 menit; pengiriman email reset dibatasi limiter `password`.
- Belum ada autentikasi dua faktor.

### V3 Manajemen sesi

- Sesi di database, terenkripsi (`SESSION_ENCRYPT=true`), cookie `HttpOnly`, `SameSite=lax`, `Secure`
  di production.
- `AuthenticateSession` membatalkan sesi lain saat kata sandi berubah; tersedia "keluar dari perangkat
  lain" di menu keamanan akun.
- Token API (Sanctum) dicabut saat logout; ganti kata sandi lewat API mencabut token lain.
  Token tidak punya masa kedaluwarsa bawaan (`sanctum.expiration` = null).
- Halaman yang diakses user login dikirim dengan `Cache-Control: no-store`.

### V5 Validasi, sanitasi, dan encoding

- Semua input lewat FormRequest dengan aturan tipe dan batas. Harga, diskon, pajak, dan total pesanan
  dihitung ulang di server dari database.
- `SanitizeInput` membuang karakter kontrol, tag `<script>`/`<iframe>` dan sejenisnya, atribut event
  inline, dan URL `javascript:` dari input (kecuali field sandi dan token).
- `BlockSuspiciousRequests` menolak URL/query string yang memuat pola SQLi, path traversal, stream
  wrapper PHP, atau XSS (400, dicatat ke log `security`). Isi form tidak diperiksa.
- Query memakai query builder/Eloquent dengan binding; pencarian `LIKE` memakai parameter.
- Output Blade di-escape (`{{ }}`); JS panel menyusun HTML dengan `Pos.escape()`.
- CSRF aktif untuk semua rute web, tanpa pengecualian. Permintaan AJAX mengirim `X-CSRF-TOKEN`.

### V7 Error dan log

- Error JSON seragam `{status, message, errors?}` tanpa stack trace atau SQL, apa pun nilai `APP_DEBUG`
  (kecuali 500 saat debug menyala di lokal).
- Halaman error HTML 400–504 mandiri: CSS inline, tanpa Vite dan tanpa query database, `noindex`.
- Channel log `security` (harian, 30 hari, `storage/logs/security-*.log`): login gagal, spam ditolak,
  URL mencurigakan, kegagalan Turnstile. Tidak menyimpan kata sandi atau token.
- Jejak aktivitas data (spatie/activitylog lewat `ActivityRecorder`) dengan penyaringan field sensitif.

### V8 Perlindungan data

- Kata sandi di-hash bcrypt; atribut sensitif disembunyikan dari serialisasi model.
- `.env` tidak di-commit; `.env.example` hanya berisi placeholder.
- Situs non-production dan area `/admin`, `/api` mendapat `X-Robots-Tag: noindex, nofollow`.

### V9 Komunikasi

- HTTPS dipaksa lewat `URL::forceScheme('https')` di production; HSTS opsional lewat `SECURITY_HSTS`.
- Proxy hanya dipercaya bila `TRUSTED_PROXIES` diisi.

### V11 Logika bisnis dan V13 API

- Rate limit bernama per rute (tanpa throttle global), kunci `nama route|user id atau IP`:

  | Limiter | Per menit | Dipakai untuk |
  |---|---|---|
  | `web` | 600 | halaman panel (GET) |
  | `public` | 240 | situs publik, robots, sitemap, health API |
  | `poll` | 240 | polling dapur, pesanan berjalan, pencarian dropdown |
  | `write` | 120 | POST/PUT/PATCH/DELETE panel |
  | `api` | 120 | API v1 terautentikasi |
  | `form` | 10 | pendaftaran toko |
  | `login` | 5 | login web dan API |
  | `password` | 5 | lupa/reset/konfirmasi sandi, registrasi |

  Respons 429 membawa `Retry-After`.
- Nomor nota dan antrian diambil dari baris `daily_sequences` yang dikunci; produk dan promo dikunci
  selama transaksi pesanan. Pesanan idempoten lewat `client_txn_id`.
- Form publik dilindungi honeypot + time-trap (`spam`), Turnstile opsional.
- CORS hanya untuk jalur API dengan origin dari `CORS_ALLOWED_ORIGINS`.

### V12 Berkas

- Upload gambar produk, logo toko, avatar, dan aset branding hanya menerima JPG/PNG/WEBP (favicon juga
  ICO), dengan batas ukuran. SVG ditolak karena bisa memuat skrip.
- Berkas disimpan dengan nama acak di disk `public`. `storage/app/public/.htaccess` mencegah eksekusi
  PHP di folder unggahan (untuk Nginx pasang aturan setara, lihat [DEPLOYMENT.md](DEPLOYMENT.md)).

### V14 Konfigurasi

Header dari `SecurityHeaders` di semua respons:

- `Content-Security-Policy` (sengaja longgar untuk Metronic: `'unsafe-inline'` dan `'unsafe-eval'`
  untuk skrip, CDN tertentu, `frame-ancestors 'self'`, `object-src 'none'`, `form-action 'self'`).
  Tambah origin lewat `SECURITY_CSP_EXTRA_HOSTS`; mode uji lewat `SECURITY_CSP_REPORT_ONLY`.
- `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
  `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy` (kamera, mikrofon, lokasi,
  pembayaran, dll. dimatikan), `X-Permitted-Cross-Domain-Policies: none`.
- `X-Powered-By` dan `Server` dihapus bila PHP mengizinkan.
- Dependensi dikunci `composer.lock` dan `package-lock.json`; jalankan `composer audit` dan
  `npm audit --omit=dev` sebelum rilis.

## Risiko yang diterima

- CSP mengizinkan skrip inline dan `eval` karena tema Metronic membutuhkannya. XSS tetap dicegah di
  lapisan input dan output, tetapi CSP bukan pertahanan kedua yang kuat.
- Token API tidak kedaluwarsa otomatis. Pertimbangkan mengisi `sanctum.expiration` bila aplikasi
  Android sudah mendukung login ulang.
- Belum ada 2FA untuk Superadmin dan owner.
- Layout situs, auth, dan admin memuat `resources/views/partials/_rt.blade.php`, skrip terenkode
  (base64 terbalik) yang hanya menampilkan dialog kredit pengembang lewat Ctrl+Shift+Alt+R. Skrip ini
  sudah diperiksa: tidak melakukan request jaringan dan tidak membaca cookie atau storage.

## Melaporkan celah

Laporkan dugaan celah keamanan langsung ke tim Nusaraksa Labs secara privat, jangan lewat issue publik.
Sertakan langkah reproduksi dan dampaknya.

## Tes terkait

- `tests/Feature/Security/SecurityBaselineTest.php`: header, CSRF, akses tamu, filter URL, bentuk 422.
- `tests/Feature/Security/ErrorPagesTest.php`: halaman error.
- `tests/Feature/Site/PublicSiteTest.php`: honeypot dan time-trap pendaftaran.
- `tests/Feature/Pos/*`: isolasi toko, izin per peran, modul paket, penolakan upload SVG.
