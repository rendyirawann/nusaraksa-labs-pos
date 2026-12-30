---
name: testing
description: Cara menulis dan menjalankan test di Nusaraksa Labs POS (PHPUnit, SQLite memori, ModuleTestCase dengan toko demo, uji isolasi tenant, izin per peran, modul paket, spam guard, header keamanan). Pakai saat menambah fitur, memperbaiki bug, atau meninjau cakupan test.
---

# Testing

## Menjalankan

- `php artisan test` (semua), `php artisan test --filter=ProductManagementTest`, atau `php artisan test tests/Feature/Pos`.
- `phpunit.xml`: SQLite `:memory:`, cache/session `array`, mail `array`, queue `sync`, broadcast `null`, `BCRYPT_ROUNDS=4`.
- Hindari SQL khusus PostgreSQL di jalur yang dites. Untuk pencarian tanpa membedakan huruf besar, pakai pola yang sudah ada: `whereRaw('LOWER(name) LIKE ?', [$like])`.

## Struktur

- `tests/Feature/Pos/*` turunan `ModuleTestCase`: `RefreshDatabase`, seed `RolePermissionSeeder`, `PlanSeeder`, `RoleAccountSeeder`, `SuperAdminSeeder`; `$this->tenant` adalah toko demo `DEMO001`. Throttle dimatikan (`withoutMiddleware(ThrottleRequests::class)`).
- Helper: `$this->account('owner'|'admin'|'kasir'|'kitchen')`, `$this->superadmin()`, `$this->otherTenant()` (toko kedua untuk uji isolasi), `$this->ownerOf($tenant)`. `actingAs()` di sini mengosongkan sesi dulu karena `AuthenticateSession`.
- `MasterDataTestCase` untuk modul katalog; `tests/Feature/Platform` untuk panel Superadmin; `tests/Feature/Security` untuk header, CSRF, URL mencurigakan, halaman error; `tests/Feature/Site/PublicSiteTest.php` untuk landing, pendaftaran, robots, sitemap.
- Nama method `test_<perilaku_dalam_snake_case>()`, satu perilaku per test. PHPDoc kelas Bahasa Indonesia.

## Wajib untuk fitur baru di panel toko

1. Halaman bisa dibuka peran yang berhak (200) dan ditolak peran lain (403), tamu diarahkan ke login (302).
2. Validasi gagal mengembalikan 422 dengan `errors` (pakai `postJson`/`putJson` untuk alur AJAX).
3. **Isolasi tenant**: data milik `otherTenant()` tidak muncul di daftar dan mengembalikan 404 saat dibuka/diubah/dihapus; `exists` ke data toko lain ditolak.
4. **Modul paket**: toko dengan paket tanpa modul itu mendapat 403.
5. **Langganan habis**: rute di balik `subscribed` mengalihkan ke `pos.billing.index` (web) atau 402 (API).
6. Nominal uang dihitung server (cek total, diskon, pajak, layanan sebagai integer).

## Pola lain

Belum ada test khusus API v1 dan idempotensi pesanan; bila menambahkannya, pakai pola berikut.

- Form publik ber-`spam`: kirim `website_url` kosong dan `_form_started` = `Crypt::encryptString((string) now()->subSeconds(10)->getTimestampMs())`.
- API: `Sanctum::actingAs($user)` atau token dari `/api/v1/auth/login`; Superadmin wajib header `X-Tenant-ID`.
- Pesanan idempoten: kirim `client_txn_id` yang sama dua kali, pastikan hanya satu pesanan tersimpan.
- Upload: `UploadedFile::fake()->image('a.jpg')` dengan `Storage::fake('public')`; SVG dan file menyamar harus ditolak.
