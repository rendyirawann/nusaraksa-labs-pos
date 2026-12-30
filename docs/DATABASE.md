# Database

PostgreSQL, satu skema dipakai bersama semua toko (shared schema). Tabel domain dibuat oleh migrasi
`database/migrations/2026_12_30_100000` sampai `2026_12_30_100300`; tabel bawaan (users, sessions,
cache, jobs, permission, activity log, settings, personal access token) berasal dari migrasi lain.

Aturan umum:

- Tabel operasional punya `tenant_id` (FK ke `tenants`, `cascadeOnDelete`). Indeks dan unik selalu
  diawali `tenant_id`, misalnya `unique(tenant_id, invoice_no)`.
- Nominal uang disimpan sebagai bilangan bulat rupiah (`unsignedBigInteger`, `cash_difference` memakai
  `bigInteger` karena bisa negatif). Desimal hanya untuk kuantitas bahan (`decimal(14,3)`) dan harga per
  satuan bahan (`decimal(14,2)`), serta persentase pajak/layanan toko (`decimal(5,2)`).
- `users.id` adalah UUID, jadi semua FK ke users memakai `foreignUuid`.
- Status dan jenis disimpan sebagai string dan di-cast ke enum di `app/Enums`.
- `products` dan `tenants` memakai soft delete.

## ERD

```mermaid
erDiagram
    plans ||--o{ tenants : "paket aktif"
    plans ||--o{ subscriptions : "dipilih"
    tenants ||--o{ users : "staf"
    tenants ||--o{ subscriptions : "riwayat langganan"
    users ||--o{ subscriptions : "requested_by / approved_by"

    tenants ||--o{ categories : ""
    tenants ||--o{ products : ""
    tenants ||--o{ dining_tables : ""
    tenants ||--o{ customers : ""
    tenants ||--o{ promos : ""
    tenants ||--o{ shifts : ""
    tenants ||--o{ daily_sequences : ""
    tenants ||--o{ orders : ""
    tenants ||--o{ expenses : ""
    tenants ||--o{ daily_sales_targets : ""
    tenants ||--o{ ingredients : ""
    tenants ||--o{ stock_movements : ""

    categories ||--o{ products : "mengelompokkan"
    products ||--o{ product_addons : "pilihan tambahan"
    products ||--o{ ingredient_product : "resep"
    ingredients ||--o{ ingredient_product : "dipakai di"

    users ||--o{ shifts : "kasir"
    shifts ||--o{ orders : "uang masuk ke"
    users ||--o{ orders : "dibuat oleh"
    customers ||--o{ orders : "pelanggan"
    dining_tables ||--o{ orders : "meja"
    promos ||--o{ orders : "promo"
    orders ||--|{ order_items : "berisi"
    products ||--o{ order_items : "produk"

    shifts ||--o{ expenses : "dari laci"
    users ||--o{ expenses : "dicatat oleh"

    ingredients ||--o{ stock_movements : "kartu stok"
    users ||--o{ stock_movements : "oleh"
    orders ||--o{ stock_movements : "karena pesanan"

    plans {
        bigint id PK
        string code UK
        string name
        string tagline
        bigint price_monthly "rupiah"
        int max_users
        int max_products
        json modules "kode App Enums Module"
        json features
        boolean is_contact_only
        boolean is_featured
        boolean is_active
        smallint sort_order
    }

    tenants {
        bigint id PK
        string code UK
        string name
        string business_type
        string phone
        string email
        text address
        string city
        string logo
        bigint plan_id FK
        string status "trial active expired suspended"
        timestamp trial_ends_at
        timestamp subscription_ends_at
        decimal tax_percent
        decimal service_percent
        string receipt_header
        string receipt_footer
        boolean use_tables
        timestamp deleted_at
    }

    users {
        uuid id PK
        bigint tenant_id FK "null untuk Superadmin"
        string name
        string username UK
        string email UK
        string no_wa
        string password
        boolean is_active
        timestamp banned_at
    }

    subscriptions {
        bigint id PK
        bigint tenant_id FK
        bigint plan_id FK
        smallint period_months
        bigint amount "rupiah"
        string status "pending active rejected expired"
        timestamp starts_at
        timestamp ends_at
        string payment_method
        string payment_reference
        text notes
        uuid requested_by FK
        uuid approved_by FK
        timestamp approved_at
    }

    categories {
        bigint id PK
        bigint tenant_id FK
        string name
        string slug "unik per tenant"
        smallint sort_order
        boolean is_active
    }

    products {
        bigint id PK
        bigint tenant_id FK
        bigint category_id FK
        string sku "unik per tenant"
        string name
        text description
        bigint price "rupiah"
        bigint cost_price "HPP manual"
        string image
        boolean is_available
        boolean track_stock
        int stock
        smallint sort_order
        timestamp deleted_at
    }

    product_addons {
        bigint id PK
        bigint product_id FK
        string name
        bigint price "rupiah"
        boolean is_active
        smallint sort_order
    }

    dining_tables {
        bigint id PK
        bigint tenant_id FK
        string code "unik per tenant"
        string area
        smallint capacity
        boolean is_active
    }

    customers {
        bigint id PK
        bigint tenant_id FK
        string name
        string phone
        string email
        text notes
        int total_orders
        bigint total_spent "rupiah"
        timestamp last_order_at
    }

    promos {
        bigint id PK
        bigint tenant_id FK
        string name
        string code "unik per tenant"
        string type "percent fixed"
        bigint value "persen atau rupiah"
        bigint min_subtotal
        bigint max_discount
        timestamp starts_at
        timestamp ends_at
        int usage_limit
        int used_count
        boolean is_active
    }

    shifts {
        bigint id PK
        bigint tenant_id FK
        uuid user_id FK
        string status "open closed"
        timestamp opened_at
        timestamp closed_at
        bigint opening_cash
        bigint expected_cash
        bigint actual_cash
        bigint cash_difference "bisa negatif"
        bigint total_sales
        bigint cash_sales
        bigint non_cash_sales
        bigint cash_expenses
        int total_orders
        text notes
    }

    daily_sequences {
        bigint id PK
        bigint tenant_id FK
        date date "unik per tenant"
        int last_number
    }

    orders {
        bigint id PK
        bigint tenant_id FK
        bigint shift_id FK
        uuid user_id FK
        bigint customer_id FK
        bigint dining_table_id FK
        bigint promo_id FK
        string invoice_no "INV-ymd-0001, unik per tenant"
        int queue_number
        string customer_name
        string order_type "dine_in take_away delivery"
        string status "pending preparing ready completed cancelled"
        string payment_status "unpaid paid void"
        string payment_method "cash qris transfer card"
        bigint subtotal
        bigint discount
        bigint tax
        bigint service_charge
        bigint total
        bigint paid_amount
        bigint change_amount
        text notes
        string source "web atau mobile"
        string client_txn_id "kunci idempoten, unik per tenant"
        timestamp paid_at
        timestamp completed_at
        timestamp cancelled_at
        string cancel_reason
    }

    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        string product_name "salinan saat transaksi"
        bigint unit_price
        int quantity
        json addons
        bigint addons_total
        bigint unit_cost
        bigint subtotal
        string notes
        string kitchen_status "queued cooking ready served"
    }

    expenses {
        bigint id PK
        bigint tenant_id FK
        bigint shift_id FK
        uuid user_id FK
        string category
        string description
        bigint amount "rupiah"
        boolean from_cash_drawer
        date spent_at
    }

    daily_sales_targets {
        bigint id PK
        bigint tenant_id FK
        date date "unik per tenant"
        bigint target_amount
    }

    ingredients {
        bigint id PK
        bigint tenant_id FK
        string name "unik per tenant"
        string unit
        decimal stock
        decimal min_stock
        decimal cost_per_unit
        boolean is_active
    }

    ingredient_product {
        bigint id PK
        bigint ingredient_id FK
        bigint product_id FK
        decimal quantity "per porsi"
    }

    stock_movements {
        bigint id PK
        bigint tenant_id FK
        bigint ingredient_id FK
        uuid user_id FK
        string type "purchase usage sale return adjustment waste"
        decimal quantity "positif masuk, negatif keluar"
        decimal unit_cost
        decimal stock_after
        bigint order_id FK
        string notes
    }
```

Semua tabel di atas juga punya `created_at` dan `updated_at` (tidak digambar agar ERD ringkas).

## Catatan per tabel

| Tabel | Catatan |
|---|---|
| `plans` | Diisi `PlanSeeder` (basic, business, custom). `modules` berisi kode `App\Enums\Module`; `is_contact_only` untuk paket tanpa harga tetap. |
| `tenants` | Satu baris per toko. `status` + `trial_ends_at`/`subscription_ends_at` menentukan akses (`Tenant::hasAccess()`). Kode toko dibuat otomatis dari nama. |
| `users` | `tenant_id` null untuk Superadmin; FK ke toko `cascadeOnDelete`. Peran lewat tabel spatie (`model_has_roles`). |
| `subscriptions` | Pengajuan dan riwayat langganan. Disetujui/ditolak Superadmin. |
| `products` | `price` harga jual; `cost_price` HPP manual bila tanpa resep. `track_stock` + `stock` untuk barang jadi. |
| `daily_sequences` | Penghitung nomor antrian/nota per toko per hari. Dibaca dengan `SELECT ... FOR UPDATE` di `SequenceService`. |
| `orders` | Nilai uang final hasil hitung server. `client_txn_id` mencegah duplikasi saat aplikasi mobile menyinkron ulang. |
| `order_items` | Menyimpan salinan nama, harga, add-on, dan HPP saat transaksi agar laporan tidak berubah ketika produk diedit. |
| `expenses` | `from_cash_drawer` = uang diambil dari laci shift yang berjalan (mengurangi kas yang diharapkan). |
| `stock_movements` | Kartu stok bahan; `stock_after` menyimpan saldo setelah mutasi. |

## Tabel pendukung

- `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`
- `personal_access_tokens` (Sanctum, `tokenable_id` UUID)
- `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (spatie)
- `activity_log` (spatie/laravel-activitylog, diisi lewat `App\Support\ActivityRecorder`)
- `settings` (identitas situs dan branding yang bisa diubah dari menu Pengaturan)
- `bans` (cybercog/laravel-ban)

## Perintah

```bash
php artisan migrate              # terapkan migrasi
php artisan migrate:fresh --seed # lokal saja: hapus semua tabel lalu seed ulang
php artisan db:seed-if-empty     # seed hanya bila tabel users kosong
```
