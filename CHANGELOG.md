# Changelog

Semua perubahan penting pada project ini dicatat di sini. Format mengikuti
[Keep a Changelog](https://keepachangelog.com/id-ID/1.1.0/) dan penomoran versi mengikuti
[Semantic Versioning](https://semver.org/lang/id/).

## [0.1.0] - belum dirilis

Versi pertama Nusaraksa Labs POS, dibangun dari base project Laravel internal.

### Ditambahkan

- Skema POS multi-tenant: paket, toko, langganan, kategori, produk + add-on, meja, pelanggan, promo,
  shift, pesanan + item, nomor urut harian, pengeluaran, target harian, bahan baku, resep, dan mutasi
  stok. `TenantScope` menjaga setiap query operasional tetap di toko aktif.
- Service domain: pesanan (idempoten lewat `client_txn_id`, nomor nota dari `daily_sequences` yang
  dikunci), shift, stok, laporan, dashboard, dan pendaftaran/aktivasi toko.
- Seeder peran dan permission, paket Basic/Business/Custom, Superadmin, satu akun per peran untuk toko
  demo "Kedai Senja", dan 14 hari data penjualan demo (di luar production).
- API v1 dengan Sanctum untuk aplikasi Android: autentikasi, meta, profil, dashboard, laporan, katalog,
  pesanan, layar dapur, shift, dan pengeluaran. Amplop `{status, message, data, meta?}`, Swagger UI di
  `/api/documentation`, kontrak di `docs/API.md`.
- Panel admin: menu tunggal yang menyaring izin dan modul paket, dashboard toko dan platform, layar
  kasir (bayar sekarang/belakangan, uang cepat tunai, pesanan berjalan), dan layar dapur dengan polling.
- Modul panel toko: produk (add-on, resep/HPP, foto), meja, promo, pelanggan, bahan baku dan mutasi stok,
  pengeluaran, riwayat pesanan + struk 58/80 mm, shift, laporan penjualan dan produk + CSV, target
  harian, profil toko, staf, dan langganan.
- Panel platform Superadmin: kelola toko (operasikan, aktivasi, status), paket, dan pengajuan langganan.
- Perintah `subscriptions:expire` terjadwal setiap hari pukul 00:10.
- Situs produk berwarna di `/` (harga dari tabel `plans`, FAQ, JSON-LD), pendaftaran toko di `/daftar`
  dengan masa coba 14 hari, serta `robots.txt` dan `sitemap.xml` dinamis.
- Halaman login yang ringan sesuai merek.
- Halaman error mandiri 400–504 berbahasa Indonesia (termasuk 402 untuk masa aktif toko yang habis).
- Aplikasi Android (Flutter) di `nusaraksa-labs-pos-flutter/`: kasir, pesanan, dapur, shift,
  pengeluaran, laporan, dan profil sesuai peran.
- `start-dev.bat` (web, queue, log, Flutter web) dan perintah `db:seed-if-empty`; `.env.example`
  berkomentar tanpa secret.
- Pint (preset laravel) dan Larastan level 5 dengan baseline untuk temuan lama.
- Dokumentasi: `README.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/SECURITY.md`,
  `docs/DEPLOYMENT.md`, dan changelog ini.
- Laravel Boost untuk Claude Code: `CLAUDE.md`, `boost.json`, `.mcp.json`, guideline di `.ai/guidelines`,
  dan skill project di `.ai/skills` (disalin ke `.claude/skills`).

### Diubah

- Nama project menjadi Nusaraksa Labs POS beserta aset merek (logo, favicon, gambar OG).
- Rate limit global diganti limiter bernama per rute dengan kunci `nama route|user/IP`.
- Panel admin memakai palet merek (laut dan kunyit) di atas Metronic; setiap select memakai Select2
  berpencarian.
- Format kode diseragamkan dengan Pint.

### Diperbaiki

- Redirect `EnsureTenantHasAccess` ke halaman langganan toko.
- Kolom morph `activity_log` dan `bans` untuk user ber-UUID.
- Rute resource profil, keamanan, pengguna, dan peran yang menunjuk method tidak ada (sebelumnya 500).
- Kartu statistik admin melebar di layar HP (utilitas `min-w-0`).

### Keamanan

- Header keamanan dirapikan: CSP mengizinkan Vite hanya di lokal, `X-Robots-Tag: noindex` untuk admin,
  API, dan lingkungan non-production.
- Anti-spam honeypot + time-trap (+ Turnstile opsional) untuk login, lupa sandi, registrasi, dan
  pendaftaran toko; log channel `security` untuk login dan penolakan.
- Escape data di tabel pengguna (stored XSS), penolakan upload SVG, dan `TRUSTED_PROXIES` dibaca lewat
  config agar tetap berlaku saat config di-cache.
- `.htaccess` anti-webshell di `storage/app/public`.
- Dependensi npm yang rentan diperbarui (14 kerentanan, 3 kritis, menjadi 0).
