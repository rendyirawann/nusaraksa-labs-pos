# Arsitektur

Nusaraksa Labs POS adalah satu aplikasi Laravel 12 (monolit) dengan tiga pintu masuk: situs publik,
panel admin berbasis sesi, dan API JSON berbasis token. Semua pintu memakai model, service, dan
database PostgreSQL yang sama.

```mermaid
flowchart LR
    subgraph Klien
        B1[Browser pengunjung]
        B2[Browser staf toko / Superadmin]
        A1[Aplikasi Android Flutter]
    end
    subgraph Laravel
        W1["Situs publik<br/>Frontend/*"]
        W2["Panel admin<br/>Backend/Pos/*, Backend/Platform/*"]
        API["API v1<br/>Api/V1/* (Sanctum)"]
        S["Services<br/>OrderService, ShiftService, StockService,<br/>SequenceService, ReportService, DashboardService,<br/>TenantService"]
        M["Model Eloquent<br/>+ TenantScope"]
    end
    DB[(PostgreSQL)]
    Q[[Queue worker]]
    C[[Scheduler]]

    B1 --> W1
    B2 --> W2
    A1 --> API
    W1 --> S
    W2 --> S
    API --> S
    S --> M --> DB
    Q --> DB
    C -->|subscriptions:expire| S
```

## Lapisan

| Lapisan | Lokasi | Tanggung jawab |
|---|---|---|
| Rute | `routes/web.php`, `routes/auth.php`, `routes/admin/pos.php`, `routes/admin/platform.php`, `routes/api.php` | URL, middleware (auth, tenant, langganan, modul, izin, limiter) |
| Middleware | `app/Http/Middleware`, alias di `bootstrap/app.php` | Header keamanan, filter URL, sanitasi input, toko aktif, langganan, modul, anti-spam |
| FormRequest | `app/Http/Requests/{Pos,Platform,Api,Site,Auth}` | Validasi, pesan Indonesia, sebagian otorisasi aksi (`authorize()` memeriksa permission) |
| Controller | `app/Http/Controllers/{Frontend,Backend,Api/V1,Auth}` | Tipis: ambil input tervalidasi, panggil service, kembalikan view/JSON |
| Service | `app/Services`, `app/Services/Pos` | Aturan bisnis, perhitungan uang, transaksi database, penguncian baris |
| Model | `app/Models` | Relasi, cast enum/tanggal/uang, scope lokal, global scope tenant |
| Enum | `app/Enums` | Status dan jenis (`OrderStatus`, `PaymentMethod`, `Module`, `Role`, dll.) dengan label Indonesia |
| Resource | `app/Http/Resources` | Bentuk data API (`OrderResource`, `ProductResource`, `EnumValue`, ...) |
| Support | `app/Support` | `TenantContext`, `Navigation` (menu), `ActivityRecorder`, `Brand`, `Turnstile` |

## Multi-tenant

Satu database dipakai bersama (shared schema). Setiap tabel operasional punya kolom `tenant_id` yang
mengarah ke `tenants`.

- `App\Support\Tenancy\TenantContext` menyimpan toko aktif per request. Didaftarkan sebagai binding
  `scoped`, sehingga direset tiap request (aman untuk Octane).
- Middleware `tenant` (`SetTenantContext`) menetapkan toko aktif:
  - user toko: selalu `users.tenant_id`; bila tokonya sudah tidak ada, 403;
  - Superadmin di web: toko yang dipilih lewat menu "Operasikan toko" (session `pos_tenant_id`);
    tanpa pilihan diarahkan ke daftar toko;
  - Superadmin di API: header `X-Tenant-ID`; tanpa header, 409.
- Middleware ini didaftarkan sebelum `SubstituteBindings`, jadi parameter rute seperti `{order}` atau
  `{product}` selalu dicari di dalam toko aktif. Data toko lain menghasilkan 404.
- Trait `BelongsToTenant` memasang `TenantScope` (filter `tenant_id`) dan mengisi `tenant_id` otomatis
  saat membuat data. Dipakai oleh `Category`, `Customer`, `DailySalesTarget`, `DiningTable`, `Expense`,
  `Ingredient`, `Order`, `Product`, `Promo`, `Shift`, `StockMovement`.
- Model tanpa trait difilter manual: `User` (staf toko), `Subscription`, `DailySequence`, serta tabel
  anak `OrderItem` dan `ProductAddon` yang diakses lewat induknya.
- Bila tidak ada toko aktif yang eksplisit, `TenantContext` memakai `tenant_id` milik user yang login.
  Rute yang lupa memasang middleware `tenant` tetap terkunci ke toko user itu.

## Peran, izin, dan paket

- Peran (`App\Enums\Role`): `Superadmin` (platform, tanpa toko), `owner`, `admin`, `kasir`, `kitchen`.
- Permission dan matriksnya ada di `RolePermissionSeeder` (spatie/laravel-permission). Superadmin lolos
  semua pemeriksaan lewat `Gate::before`. Owner mendapat semua permission kecuali permission platform.
- Paket (`plans.modules`) membuka modul dari `App\Enums\Module`: `kasir`, `kitchen`, `data_master`,
  `tables`, `promo`, `customers`, `inventory`, `expenses`, `report_sales`, `report_items`, `staff`,
  `mobile_app`. Rute memeriksa modul lewat `module:<kode>`, menu lewat `App\Support\Navigation`.
- Masa aktif: toko baru berstatus `trial` 14 hari (`TenantService::TRIAL_DAYS`). Middleware `subscribed`
  menahan fitur operasional bila status bukan `trial`/`active` atau masa aktif lewat; halaman langganan
  dan profil toko tetap bisa dibuka.

Urutan middleware rute toko: `auth` → `forbid-banned-user` → `tenant` → `subscribed` → `module:<kode>` →
`can:<permission>` → `throttle:<limiter>`.

## Alur utama

### Pendaftaran toko

`POST /daftar` (middleware `guest`, `spam`, `throttle:form`) → `TenantService::register()` membuat toko,
akun owner, dan status trial dalam satu transaksi → owner langsung login dan diarahkan ke dashboard.
Superadmin juga bisa membuat toko dari panel platform.

### Langganan

1. Owner mengajukan paket dan periode di `admin/toko/langganan` → baris `subscriptions` berstatus
   `pending` (hanya satu pengajuan pending per toko).
2. Superadmin menyetujui atau menolak di `admin/platform/langganan`. Persetujuan memanggil
   `TenantService::activate()`: masa aktif diperpanjang dari akhir masa sebelumnya (atau dari hari ini).
3. Scheduler menjalankan `subscriptions:expire` setiap hari pukul 00:10 untuk menandai toko yang masa
   coba/langganannya lewat sebagai `expired`.

Pembayaran langganan dikonfirmasi manual; belum ada gerbang pembayaran otomatis.

### Pesanan

```mermaid
stateDiagram-v2
    [*] --> pending: create()
    pending --> preparing: item mulai dimasak
    preparing --> ready: semua item siap
    ready --> preparing: item ditambah
    pending --> completed: complete() (harus lunas)
    preparing --> completed
    ready --> completed
    pending --> cancelled: cancel()
    preparing --> cancelled
    ready --> cancelled
```

- `OrderService::create()` berjalan dalam `DB::transaction`: harga produk dan add-on dibaca ulang dari
  database dengan `lockForUpdate`, promo divalidasi dan dikunci, nomor antrian diambil dari
  `SequenceService::next()` (baris `daily_sequences` per toko per hari dikunci), nomor nota
  `INV-ymd-%04d`, item disimpan dengan salinan nama dan harga, stok dikurangi.
- Idempotensi: bila `client_txn_id` sudah ada, pesanan lama dikembalikan. Dua sinkronisasi bersamaan
  ditangani lewat indeks unik `(tenant_id, client_txn_id)`.
- Total: `subtotal − diskon`, lalu biaya layanan dari dasar itu, lalu pajak dari (dasar + layanan).
  Semua nilai integer rupiah.
- Pembayaran (`pay()`): tunai harus ≥ total (kembalian disimpan), non-tunai dianggap pas. Uang masuk ke
  shift terbuka milik penerima pembayaran. Status pembayaran `unpaid` → `paid`.
- Pesanan bisa ditambah item selama belum lunas (pola bayar belakangan).
- Pembatalan (`cancel()`): stok dan kuota promo dikembalikan; pesanan yang sudah lunas menjadi `void`
  dan tidak dihitung sebagai omzet.
- Layar dapur mengubah `order_items.kitchen_status` (`queued` → `cooking` → `ready` → `served`) dan status
  pesanan disesuaikan otomatis.

### Shift kasir

`ShiftService::open()` mencatat modal awal (satu shift terbuka per kasir). Saat tutup, sistem menghitung
kas yang diharapkan = modal awal + penjualan tunai − pengeluaran yang diambil dari laci, lalu menyimpan
selisih terhadap kas aktual.

### Stok

Produk bisa melacak stok jadi (`products.track_stock`) dan/atau resep bahan (`ingredient_product`).
`StockService` mengurangi stok saat pesanan dibuat, mengembalikannya saat batal, dan mencatat setiap
perubahan di `stock_movements` (kartu stok) beserta stok sesudahnya.

### Laporan dan dashboard

`ReportService` menghitung ringkasan, penjualan harian, produk terlaris, metode pembayaran, dan
penjualan per jam untuk rentang tanggal; laporan bisa diunduh CSV. `DashboardService` menyusun dashboard
toko (termasuk target harian di `daily_sales_targets`) dan dashboard platform untuk Superadmin.

## Antarmuka

### Situs publik

Blade + Tailwind CSS v4 lewat Vite (`resources/css/app.css`, `resources/js/site.js`), layout
`resources/views/layouts/site.blade.php`, halaman `resources/views/site/*`. Meta SEO dari
`partials/seo.blade.php` + `partials/meta.blade.php`; `robots.txt` dan `sitemap.xml` dibuat dinamis oleh
`Frontend\SeoController`.

### Panel admin

Metronic 8 (Bootstrap 5, jQuery) dengan aset statis di `public/assets`. Lapisan tipis proyek:

- `public/assets/css/pos.css` memetakan warna Metronic ke palet merek; `pos-modules.css`,
  `pos-cashier.css`, `pos-kitchen.css` untuk layar tertentu.
- `public/assets/js/pos.js` menyediakan `window.Pos`: `ajax()` (dengan CSRF), `crud()` (DataTables
  server-side + modal form), `select2()` (semua select berpencarian), `confirm()`, `toast()`,
  `rupiah()`, `escape()`, `showErrors()`.
- Menu dibangun dari `App\Support\Navigation`, yang menyembunyikan item bila rute tidak ada, user tidak
  punya izin, atau modul tidak termasuk paket.

### API v1

`/api/v1`, token Sanctum (`POST /api/v1/auth/login`), amplop `{status, message, data, meta?}`, 32 endpoint.
Kontrak lengkap di [API.md](API.md); Swagger UI di `/api/documentation` (atribut OpenAPI di
`app/Http/Controllers/Api/V1/OpenApi/`).

### Aplikasi Android

Flutter di `nusaraksa-labs-pos-flutter/`, memakai API v1. Lihat
[README aplikasi](../nusaraksa-labs-pos-flutter/README.md).

## Proses latar

| Proses | Perintah | Kegunaan |
|---|---|---|
| Queue worker | `php artisan queue:work --tries=3` | Email (reset kata sandi, verifikasi) dan job lain; driver `database` |
| Scheduler | `php artisan schedule:run` tiap menit | `subscriptions:expire` harian 00:10 |
| Reverb (opsional) | `php artisan reverb:start` | Kanal realtime (presence `online-users`, notifikasi pribadi) |

## Lingkungan pengembangan

`start-dev.bat` menjalankan server web di `127.0.0.1:8881`, queue worker, pemantau log, dan Flutter web
di `127.0.0.1:5174`. Test memakai SQLite memori (`phpunit.xml`), sehingga kode di jalur yang dites
harus portabel antara PostgreSQL dan SQLite.
