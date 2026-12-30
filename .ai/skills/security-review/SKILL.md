---
name: security-review
description: Daftar periksa keamanan untuk perubahan di Nusaraksa Labs POS (isolasi tenant, izin dan modul, CSRF, XSS, injeksi SQL, rate limit per rute, spam, upload, header, error, log keamanan). Pakai saat meninjau PR atau sebelum rilis.
---

# Tinjauan keamanan

Periksa setiap perubahan terhadap daftar ini:

- **Isolasi tenant (paling penting)**: model operasional memakai `BelongsToTenant`; query model tanpa trait (`User`, `Subscription`, `OrderItem`, `ProductAddon`, `DailySequence`) difilter `tenant_id` atau lewat induk (`whereHas('order')`). Tidak ada `withoutGlobalScopes()` di jalur request toko. `tenant_id` tidak pernah dibaca dari input. Aturan `exists`/`unique` dibatasi ke toko aktif. Test isolasi memakai `otherTenant()`.
- **Akses**: rute panel di grup `auth` + `forbid-banned-user`; rute toko memakai `tenant`, `subscribed`, `module:<kode>`, `can:<permission>`. Endpoint API di `auth:sanctum`. Tidak ada rute ubah data tanpa auth.
- **Langganan**: fitur operasional di balik `subscribed` (402 JSON / redirect ke `pos.billing.index`); halaman langganan dan profil toko tetap bisa dibuka.
- **CSRF**: semua form memakai `@csrf`; AJAX lewat `Pos.ajax()` mengirim `X-CSRF-TOKEN`. Daftar pengecualian CSRF di `bootstrap/app.php` tetap kosong kecuali webhook bertanda tangan.
- **XSS**: Blade memakai `{{ }}`; kolom DataTables yang di-render HTML memakai `e()` sebelum `rawColumns`; JS menyusun HTML dengan `Pos.escape()` atau `textContent`.
- **Injeksi SQL**: query builder dengan binding; `DB::raw` hanya untuk ekspresi tetap atau nilai yang sudah di-cast `(int)`. Kolom sort/filter dari request di-whitelist. Wildcard `LIKE` di-escape.
- **Uang dan stok**: nominal dihitung ulang di server (harga dari database, bukan dari klien), dalam `DB::transaction` dengan `lockForUpdate` untuk produk, promo, dan nomor urut.
- **Idempotensi**: endpoint pembuatan pesanan menerima `client_txn_id` dan mengembalikan pesanan lama bila sudah ada.
- **Rate limit**: rute baru punya limiter bernama yang sesuai (`web`, `poll`, `write`, `api`, `form`, `login`, `password`); tidak ada throttle global. Respons 429 membawa `Retry-After`.
- **Spam**: form publik memakai `spam` + `throttle:form` + `<x-honeypot />`.
- **Upload**: whitelist `jpg,jpeg,png,webp`, batas ukuran, disimpan di disk `public` dengan nama acak; tidak ada SVG/HTML/PHP. `storage/app/public/.htaccess` (anti-webshell) tetap ada.
- **Header**: `curl -I` menunjukkan CSP, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `X-Robots-Tag` di `/admin` dan `/api`, tanpa `X-Powered-By`. HSTS hanya bila `SECURITY_HSTS=true` dan HTTPS.
- **Error**: `APP_DEBUG=false` di produksi; JSON error `{status, message, errors?}` tanpa pesan exception.
- **Rahasia**: tidak ada kredensial di kode, seeder produksi, atau commit; `.env` dan `android/key.properties` diabaikan git.
- **Dependensi**: `composer audit` dan `npm audit --omit=dev`.
- **Log**: penolakan spam/URL mencurigakan masuk channel `security`; aktivitas data lewat `ActivityRecorder` tanpa kata sandi/token.
