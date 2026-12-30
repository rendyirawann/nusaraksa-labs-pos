# Nusaraksa Labs POS

Aplikasi kasir (point of sale) berbasis cloud untuk kafe, resto, bakery, dan toko. Satu instalasi
melayani banyak toko (multi-tenant). Setiap toko memilih paket langganan yang membuka modul tertentu:
kasir, layar dapur, katalog, meja, promo, pelanggan, stok bahan, pengeluaran, laporan, dan staf.

Isi repositori:

- **Situs produk** di `/`: halaman produk, harga paket, dan pendaftaran toko di `/daftar`
  (masa coba 14 hari).
- **Panel admin** di `/admin`: panel toko (kasir, dapur, pesanan, shift, katalog, stok, laporan,
  langganan) dan panel platform untuk Superadmin (toko, paket, pengajuan langganan, pengguna).
- **API v1** di `/api/v1` (Sanctum) untuk aplikasi Android, dengan Swagger di `/api/documentation`.
- **Aplikasi Android** (Flutter) di [`nusaraksa-labs-pos-flutter/`](nusaraksa-labs-pos-flutter/README.md).

## Kebutuhan

- PHP 8.4 dengan ekstensi `pdo_pgsql` (minimal PHP 8.2 menurut `composer.json`)
- Composer 2
- PostgreSQL
- Node.js 20+ dan npm
- Opsional: Flutter (untuk tab aplikasi mobile di `start-dev.bat`), Windows Terminal

## Mulai cepat (Windows)

```bat
start-dev.bat
```

Skrip ini memeriksa PHP, Composer, npm, dan PostgreSQL, menyalin `.env.example` ke `.env` bila belum
ada, menjalankan `composer install`, membangun aset bila `public/build` belum ada, membuat
`public/storage`, menjalankan migrasi, lalu seed hanya bila database masih kosong
(`php artisan db:seed-if-empty`). Setelah itu dibuka beberapa tab: web (`http://127.0.0.1:8881`),
queue worker, log, aplikasi Flutter versi web (`http://127.0.0.1:5174`), dan shell.

| Opsi | Fungsi |
|---|---|
| `--fresh` | `migrate:fresh --seed`: semua tabel dihapus dan data demo dibuat ulang |
| `--no-mobile` | tanpa tab Flutter |

Bila `.env` baru dibuat, isi `DB_PASSWORD` (dan `DB_PORT` bila PostgreSQL tidak di 5432), lalu jalankan
ulang skripnya.

## Langkah manual

```bash
composer install
cp .env.example .env
php artisan key:generate
# isi DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env, lalu buat database-nya
php artisan migrate
php artisan db:seed
php artisan storage:link
npm install
npm run build            # atau: npm run dev (Vite) saat mengubah situs publik
php artisan serve --host=127.0.0.1 --port=8881
php artisan queue:work --tries=3   # terminal terpisah
```

`.env.example` memakai port 5432 dan database `nusaraksa_labs_pos`; sesuaikan dengan PostgreSQL Anda.

## Akun bawaan (seeder)

Semua kata sandi `admin123`. Hanya untuk lokal; di server ganti segera setelah seed pertama.

| Email | Peran | Keterangan |
|---|---|---|
| `superadmin@gmail.com` | Superadmin | Pengelola platform, bisa mengoperasikan toko mana pun |
| `owner@gmail.com` | owner | Pemilik toko demo "Kedai Senja" (kode `DEMO001`) |
| `admin@gmail.com` | admin | Admin toko |
| `kasir@gmail.com` | kasir | Kasir |
| `kitchen@gmail.com` | kitchen | Layar dapur |

Di luar production, seeder juga mengisi katalog dan riwayat transaksi demo (`DemoDataSeeder`).
Harga paket di `PlanSeeder` (Basic Rp149.000, Business Rp299.000, Custom berdasarkan permintaan) adalah nilai awal
yang masih perlu dikonfirmasi pemilik produk.

## Perintah harian

```bash
php artisan test                  # 90 test, SQLite memori
vendor/bin/pint                   # format kode (preset laravel)
vendor/bin/phpstan analyse        # Larastan level 5
php artisan l5-swagger:generate   # perbarui dokumentasi Swagger
php artisan subscriptions:expire  # tandai toko yang masa aktifnya habis (dijadwalkan 00:10)
```

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | Lapisan aplikasi, multi-tenant, alur pesanan, shift, stok, langganan |
| [docs/DATABASE.md](docs/DATABASE.md) | ERD dan penjelasan tabel domain |
| [docs/API.md](docs/API.md) | Kontrak API v1 untuk aplikasi Android |
| [docs/SECURITY.md](docs/SECURITY.md) | Kontrol keamanan dan pengaturan wajib di server |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Langkah rilis ke server dan build APK |
| [CHANGELOG.md](CHANGELOG.md) | Riwayat perubahan |
| [CLAUDE.md](CLAUDE.md) | Aturan project untuk asisten AI (Claude Code + Laravel Boost) |

## Lisensi

Proprietary. Hak cipta Nusaraksa Labs.
