# Deployment

Panduan memasang Nusaraksa Labs POS di server Linux (VPS) dengan Nginx atau Apache + PHP-FPM.
Pengaturan keamanan yang wajib dijelaskan lebih rinci di [SECURITY.md](SECURITY.md).

## Kebutuhan server

- PHP 8.4 (FPM) dengan ekstensi standar Laravel dan `pdo_pgsql`
- PostgreSQL
- Composer 2
- Node.js 20+ dan npm (hanya untuk build aset; bisa juga build di mesin CI lalu salin `public/build`)
- Supervisor atau systemd untuk queue worker
- Cron
- Sertifikat TLS (Let's Encrypt atau dari proxy seperti Cloudflare)

Aplikasi sudah aman untuk Octane (state per request memakai binding `scoped`), tetapi panduan ini
memakai PHP-FPM biasa.

## Instalasi pertama

```bash
git clone <repo> /var/www/nusaraksa-labs-pos
cd /var/www/nusaraksa-labs-pos

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

Isi `.env` (jangan salin `.env` dari mesin lain):

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda
LOG_LEVEL=warning

DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=nusaraksa_labs_pos
DB_USERNAME=...
DB_PASSWORD=...

SESSION_SECURE_COOKIE=true
SECURITY_HSTS=true            # setelah HTTPS dipastikan berjalan
TRUSTED_PROXIES=              # isi bila di belakang reverse proxy / Cloudflare
CORS_ALLOWED_ORIGINS=https://domain-anda
L5_SWAGGER_CONST_HOST="${APP_URL}/api/v1"
SEED_DEMO=false

MAIL_MAILER=smtp              # isi kredensial SMTP asli
# TURNSTILE_ENABLED=true      # opsional, isi TURNSTILE_SITE_KEY dan TURNSTILE_SECRET_KEY
```

Lalu:

```bash
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force          # SEKALI saja, saat instalasi pertama
php artisan storage:link
php artisan l5-swagger:generate
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

Setelah seed pertama:

1. Login sebagai `superadmin@gmail.com` dan ganti kata sandinya (bawaan `admin123`).
2. Hapus atau ganti kata sandi akun contoh toko (`owner@`, `admin@`, `kasir@`, `kitchen@gmail.com`)
   dan toko "Kedai Senja" bila tidak dipakai. Data transaksi demo tidak diisi di production kecuali
   `SEED_DEMO=true`.
3. Periksa harga paket di menu Paket. Nilai di `PlanSeeder` adalah bawaan yang perlu dikonfirmasi pemilik.

Hak akses folder: `storage/` dan `bootstrap/cache/` harus bisa ditulis user PHP-FPM (mis. `www-data`).

## Rilis berikutnya

```bash
cd /var/www/nusaraksa-labs-pos
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force           # jangan pernah migrate:fresh di server
php artisan l5-swagger:generate       # bila endpoint API berubah
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan event:cache
php artisan queue:restart
php artisan up
```

Bila `RolePermissionSeeder` atau `PlanSeeder` berubah, jalankan seeder itu saja (keduanya idempoten):

```bash
php artisan db:seed --class=RolePermissionSeeder --force
```

## Web server

Document root harus `public/`.

### Nginx

```nginx
server {
    listen 443 ssl http2;
    server_name domain-anda;
    root /var/www/nusaraksa-labs-pos/public;
    index index.php;

    client_max_body_size 4m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Folder unggahan tidak boleh menjalankan PHP.
    location ^~ /storage/ {
        location ~ \.(php|phtml|phar)$ { deny all; }
        try_files $uri =404;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }

    location ~ /\.(?!well-known) { deny all; }

    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### Apache

`public/.htaccess` bawaan Laravel sudah menangani rewrite. `storage/app/public/.htaccess` (anti-webshell)
ikut terlayani lewat `public/storage`, jadi pastikan `AllowOverride All` untuk folder itu.

### PHP

Di `php.ini`: `expose_php = Off`, `display_errors = Off`, `upload_max_filesize` dan `post_max_size`
minimal 4M (batas upload aplikasi 2 MB untuk gambar).

## Proses latar

### Queue worker (Supervisor)

```ini
[program:nusaraksa-pos-queue]
command=php /var/www/nusaraksa-labs-pos/artisan queue:work --tries=3 --max-time=3600
user=www-data
numprocs=1
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/nusaraksa-labs-pos/storage/logs/queue.log
```

### Scheduler (cron)

```cron
* * * * * cd /var/www/nusaraksa-labs-pos && php artisan schedule:run >> /dev/null 2>&1
```

Jadwal yang terdaftar (`routes/console.php`): `subscriptions:expire` setiap hari pukul 00:10, menandai
toko yang masa coba atau langganannya habis.

### Reverb (opsional)

Hanya bila fitur realtime dipakai. Isi `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET` dengan nilai
acak baru, set `BROADCAST_CONNECTION=reverb`, lalu jalankan `php artisan reverb:start` lewat Supervisor dan
teruskan WebSocket dari Nginx. Bila tidak dipakai, set `BROADCAST_CONNECTION=log`.

## Verifikasi setelah rilis

```bash
curl -I https://domain-anda/                 # CSP, HSTS, X-Content-Type-Options; tanpa X-Powered-By
curl https://domain-anda/robots.txt          # Allow + Sitemap (hanya di production)
curl -I https://domain-anda/sitemap.xml      # 200
curl https://domain-anda/api/v1/health       # status success
curl -I https://domain-anda/admin/login      # X-Robots-Tag: noindex
```

Lalu login ke panel, buka kasir, buat satu pesanan uji, dan periksa `storage/logs/laravel-*.log` serta
`storage/logs/security-*.log`.

## Aplikasi Android

Build dilakukan di folder `nusaraksa-labs-pos-flutter/` (detail di
[README aplikasi](../nusaraksa-labs-pos-flutter/README.md)).

1. Buat keystore rilis (sekali, simpan di luar repo dan cadangkan):

   ```bash
   keytool -genkey -v -keystore upload-keystore.jks -keyalg RSA -keysize 2048 -validity 10000 -alias upload
   ```

2. Tulis `android/key.properties` (jangan di-commit):

   ```properties
   storePassword=...
   keyPassword=...
   keyAlias=upload
   storeFile=/path/ke/upload-keystore.jks
   ```

   Bila berkas ini ada, `android/app/build.gradle.kts` memakai kunci rilis; bila tidak, APK
   ditandatangani kunci debug.

3. Build dengan alamat API produksi:

   ```bash
   flutter build apk --release --dart-define=API_BASE_URL=https://domain-anda/api/v1
   ```

   Hasil: `build/app/outputs/flutter-apk/app-release.apk`. Pengguna juga bisa mengganti alamat server
   dari layar masuk aplikasi.

## Checklist singkat

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS
- [ ] HTTPS aktif, lalu `SECURITY_HSTS=true` dan `SESSION_SECURE_COOKIE=true`
- [ ] `TRUSTED_PROXIES` sesuai topologi
- [ ] `expose_php=Off`, document root `public/`, dotfile ditolak
- [ ] `migrate --force`, seed sekali, kata sandi akun bawaan diganti
- [ ] `storage:link`, upload tidak bisa menjalankan PHP
- [ ] config/route/view/event cache
- [ ] queue worker dan cron scheduler berjalan
- [ ] Swagger dibuat ulang
- [ ] `composer audit` dan `npm audit --omit=dev` bersih atau dicatat
