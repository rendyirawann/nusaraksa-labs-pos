---
name: validation-and-errors
description: Pola validasi FormRequest dengan pesan Indonesia, aturan exists/unique per tenant, format error JSON {status, message, errors?} untuk panel dan API, respons form AJAX, dan halaman error mandiri 400-504 di Nusaraksa Labs POS. Pakai saat menambah formulir, endpoint JSON, atau kode error.
---

# Validasi dan error

## Validasi

- Selalu FormRequest (`app/Http/Requests/{Pos,Platform,Api,Site}`). `attributes()` memberi nama field Indonesia, `messages()` untuk pesan khusus. Terjemahan umum di `lang/id/validation.php`.
- `exists`/`unique` pada tabel milik toko wajib dibatasi: `Rule::exists('categories', 'id')->where('tenant_id', app(TenantContext::class)->id())`.
- Nominal uang: `integer`, `min:0`, batas atas wajar (mis. `max:999999999`). Jangan menerima total/harga dari klien untuk pesanan; server menghitung dari database.
- Aturan item pesanan dipakai bersama web dan API lewat `App\Http\Requests\Pos\OrderItemsRule`.
- Kesalahan bisnis di service dilempar sebagai `ValidationException::withMessages(['field' => 'pesan Indonesia'])` agar tampil di field yang tepat (contoh: uang tunai kurang, shift masih berjalan).

## Respons JSON

Diatur di `bootstrap/app.php` (`withExceptions`) untuk `api/*` dan request yang `expectsJson()`:

```json
{ "status": "error", "message": "Data yang dikirim belum valid.", "errors": { "price": ["..."] } }
```

| Kasus | Status | Pesan |
|---|---|---|
| Validasi | 422 | `Data yang dikirim belum valid.` + `errors` |
| Belum login | 401 | `Silakan login terlebih dahulu.` |
| Tanpa izin / modul tidak termasuk paket | 403 | pesan `abort()` atau bawaan |
| Data tidak ada | 404 | `Data tidak ditemukan.` |
| Masa langganan habis | 402 | dari `EnsureTenantHasAccess` |
| Superadmin belum memilih toko | 409 | `... header X-Tenant-ID.` |
| Sesi kedaluwarsa | 419 | pesan muat ulang halaman |
| Terlalu banyak request | 429 | `Terlalu banyak permintaan. Coba lagi dalam N detik.` + `Retry-After` |
| Lainnya (produksi) | 500 | pesan umum, tanpa detail exception |

Respons sukses: API memakai `RespondsWithJson` (`{status: "success", message, data, meta?}`); form panel memakai `RespondsToForms::done()` (`{status, message, redirect?}` untuk AJAX, redirect + flash untuk form biasa). Di JS panel, `Pos.showErrors(form, errors)` menandai field dari objek `errors`.

## Halaman error HTML

- `resources/views/errors/<kode>.blade.php` memperluas `errors/layout.blade.php`: mandiri (CSS dan logo inline, tanpa Vite, tanpa query DB), `noindex`.
- Kode tersedia: 400, 401, 402, 403, 404, 405, 408, 413, 419, 422, 429, 500, 502, 503, 504. Pesan `abort(4xx, '...')` boleh tampil; 5xx selalu pesan umum.
- Menguji tampilan: rute sementara `abort(<kode>)`, buka, lalu hapus rutenya. Test otomatis ada di `tests/Feature/Security/ErrorPagesTest.php`.
