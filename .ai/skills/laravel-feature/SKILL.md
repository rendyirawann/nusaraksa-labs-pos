---
name: laravel-feature
description: Menambah fitur baru di Nusaraksa Labs POS (migration ber-tenant_id, model BelongsToTenant, FormRequest, service, rute dengan tenant/subscribed/module/can/throttle, view Metronic, endpoint API v1, test). Pakai saat diminta membuat modul toko, layar admin, endpoint API, atau fitur platform baru.
---

# Menambah fitur

Tentukan dulu area fiturnya:

| Area | Rute | Controller | View |
|---|---|---|---|
| Panel toko | `routes/admin/pos.php` (prefix `admin`, nama `pos.`) | `Backend/Pos/*` | `resources/views/backend/pos/<modul>/` |
| Platform (Superadmin) | `routes/admin/platform.php` (prefix `admin/platform`, nama `platform.`) | `Backend/Platform/*` | `resources/views/backend/platform/<modul>/` |
| API mobile | `routes/api.php` (prefix `/api/v1`, nama `api.v1.`) | `Api/V1/*` | API Resource di `app/Http/Resources` |
| Situs publik | `routes/web.php` grup `throttle:public` | `Frontend/*` | `resources/views/site/*` (lihat skill `seo-page`) |

## Langkah

1. **Migration**: tabel milik toko wajib `foreignId('tenant_id')->constrained()->cascadeOnDelete()` dan index gabungan yang diawali `tenant_id` (mis. `['tenant_id', 'created_at']`). Unik juga per tenant (`unique(['tenant_id', 'code'])`). Relasi ke `users` memakai `foreignUuid`. Uang: `unsignedBigInteger` rupiah.
2. **Model**: `use BelongsToTenant`, `$fillable` eksplisit (tanpa `tenant_id` kecuali memang perlu), `casts()` untuk enum, tanggal, dan nominal `integer`. Relasi bertipe dengan PHPDoc generik (`@return BelongsTo<Category, $this>`).
3. **Enum** status/jenis di `app/Enums` dengan `label()` Indonesia. Fitur yang dijual per paket: tambah case di `App\Enums\Module` lalu masukkan ke paket yang tepat di `PlanSeeder`.
4. **Permission**: tambahkan ke `RolePermissionSeeder::PERMISSIONS` dan `matrix()` untuk peran yang butuh (owner otomatis dapat semua kecuali permission platform). Superadmin lolos semua Gate lewat `Gate::before`.
5. **FormRequest** di `app/Http/Requests/Pos/...` atau `Platform/...`: `rules()`, `attributes()`, `messages()` Indonesia. Aturan `exists`/`unique` harus dibatasi ke toko aktif, mis. `Rule::exists('categories', 'id')->where('tenant_id', app(TenantContext::class)->id())`.
6. **Service** di `app/Services/Pos` bila logikanya lebih dari simpan satu baris: hitung uang di sini, bungkus banyak tabel dengan `DB::transaction`, kunci baris yang dihitung ulang (`lockForUpdate`). Nomor urut harian selalu lewat `SequenceService`.
7. **Controller** tipis. Panel memakai trait `Backend\Concerns\RespondsToForms` (`done()`/`failed()`) agar form biasa dan AJAX sama-sama jalan. Catat perubahan lewat `ActivityRecorder::created|updated|deleted`.
8. **Rute panel toko** di dalam grup `tenant` → `subscribed`, lalu `module:<kode>` dan `can:<permission>`. GET memakai `throttle:web`, polling/pencarian `throttle:poll`, POST/PUT/PATCH/DELETE `throttle:write`. Nama rute titik (`pos.ingredients.index`), URL bahasa Indonesia kebab-case (`mutasi-stok`).
9. **Rute API**: di grup `auth:sanctum` + `throttle:api` + `tenant` + `subscribed`, respons lewat trait `Api\Concerns\RespondsWithJson` (`ok()`, `paginated()`), data lewat API Resource. Tambahkan atribut OpenAPI lalu `php artisan l5-swagger:generate`, dan perbarui `docs/API.md`.
10. **View panel**: `@extends('backend.layout.app')`, tabel DataTables server-side + modal form memakai `Pos.crud({...})` dari `public/assets/js/pos.js`. Select otomatis berpencarian; daftar panjang pakai `data-ajax-url`. CSS tambahan di `public/assets/css/pos-modules.css`.
11. **Menu**: tambah item di `App\Support\Navigation` (label, route, ikon `ki-*`, permission, module, pola aktif). Item otomatis tersembunyi bila route/izin/modul tidak cocok.
12. **Test** di `tests/Feature/Pos` (turunan `ModuleTestCase`), termasuk uji isolasi dengan `otherTenant()`. Lihat skill `testing`.
13. Jalankan `vendor/bin/pint`, `vendor/bin/phpstan analyse`, `php artisan test`.
