# Keamanan

- Jangan mencetak nilai `.env` di output, log, atau commit. `.env.example` hanya berisi placeholder.
- Isolasi tenant adalah kontrol akses utama: jangan memakai `withoutGlobalScopes()` di jalur request toko, dan jangan menerima `tenant_id` dari input pengguna.
- Superadmin memilih toko lewat session `pos_tenant_id` (web) atau header `X-Tenant-ID` (API); peran lain selalu terkunci ke `users.tenant_id`.
- Header keamanan dan CSP diatur `App\Http\Middleware\SecurityHeaders`. Origin baru ditambahkan lewat `SECURITY_CSP_EXTRA_HOSTS`, jangan melonggarkan ke `*`.
- `BlockSuspiciousRequests` hanya memeriksa URL/query string. Validasi isi form tetap tugas FormRequest.
- Formulir publik memakai middleware `spam` + `throttle:form` dan komponen `<x-honeypot />`.
- Escape semua data pengguna (`{{ }}`; di JS pakai `Pos.escape()` atau `textContent`). `{!! !!}` hanya untuk HTML buatan sendiri.
- Upload: whitelist `jpg,jpeg,png,webp` (+ `mimetypes` bila bisa), batas ukuran, nama acak dari `store()`. SVG, HTML, dan PHP tidak pernah diterima.
- Error JSON berbentuk `{status, message, errors?}` dan tidak pernah membawa pesan exception atau SQL.
- Event keamanan (spam ditolak, URL mencurigakan) dicatat ke channel `security` (`storage/logs/security-*.log`), tanpa kata sandi atau token.
- `TRUSTED_PROXIES` hanya diisi bila aplikasi benar-benar di belakang reverse proxy.
