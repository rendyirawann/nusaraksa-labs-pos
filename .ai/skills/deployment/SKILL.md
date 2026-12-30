---
name: deployment
description: Langkah rilis Nusaraksa Labs POS ke server produksi (env, composer/npm build, migrate, seed pertama, storage:link, cache, queue worker, scheduler, Reverb opsional, HTTPS dan header, APK Android rilis). Pakai saat menyiapkan atau memperbarui server, atau menyiapkan build aplikasi Android.
---

# Deployment

Rincian lengkap: `docs/DEPLOYMENT.md` dan `docs/SECURITY.md`. Ringkas:

1. **Server**: PHP 8.4 dengan ekstensi standar Laravel + `pdo_pgsql`, PostgreSQL, Composer, Node 20+ untuk build, web server dengan document root `public/`, `expose_php=Off`.
2. **`.env` produksi**: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `SECURITY_HSTS=true` (setelah HTTPS stabil), `TRUSTED_PROXIES` bila di belakang proxy, `CORS_ALLOWED_ORIGINS` sesuai domain, `L5_SWAGGER_CONST_HOST`, kredensial DB/MAIL asli. Turnstile opsional (`TURNSTILE_*`). `SEED_DEMO=false`.
3. **Build**: `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`.
4. **Database**: `php artisan migrate --force` (jangan `migrate:fresh`). `php artisan db:seed --force` hanya sekali saat instalasi pertama, lalu segera ganti kata sandi akun bawaan dan konfirmasi harga paket di menu Paket.
5. **Berkas**: `php artisan storage:link`; pastikan `storage/app/public/.htaccess` ikut (atau aturan setara di Nginx) agar folder upload tidak mengeksekusi PHP.
6. **Cache**: `php artisan config:cache`, `route:cache`, `view:cache`, `event:cache` (atau `php artisan optimize`). Ulangi setiap rilis.
7. **Proses latar**: queue worker `php artisan queue:work --tries=3` lewat Supervisor/systemd; cron `* * * * * php /path/artisan schedule:run` (menjalankan `subscriptions:expire` 00:10). Reverb (`php artisan reverb:start`) hanya bila fitur realtime dipakai.
8. **Swagger**: `php artisan l5-swagger:generate` setelah endpoint berubah.
9. **Verifikasi**: `curl -I https://domain/` (CSP, HSTS, tanpa `X-Powered-By`), `/robots.txt` mengizinkan indeks dan menunjuk sitemap, `/sitemap.xml` 200, `/api/v1/health` 200, login panel berhasil.
10. **Android**: buat keystore rilis + `android/key.properties` (jangan di-commit), lalu `flutter build apk --release --dart-define=API_BASE_URL=https://domain/api/v1` di `nusaraksa-labs-pos-flutter/`.
