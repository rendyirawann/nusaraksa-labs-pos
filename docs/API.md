# API Nusaraksa Labs POS (v1)

API JSON untuk aplikasi Android (`nusaraksa-labs-pos-flutter`) dan integrasi lain.
Dokumentasi interaktif (Swagger UI): **`/api/documentation`**. Spesifikasi OpenAPI
mentah: `/docs/api-docs.json` (dibuat ulang dengan `php artisan l5-swagger:generate`).

## Dasar

| Hal | Nilai |
|---|---|
| Base URL | `{APP_URL}/api/v1` (lokal: `http://127.0.0.1:8881/api/v1`) |
| Autentikasi | Laravel Sanctum, header `Authorization: Bearer {token}` |
| Format | `Accept: application/json`, body JSON |
| Uang | Bilangan bulat rupiah (tanpa desimal). `22000` = Rp22.000 |
| Waktu | ISO 8601 dengan zona waktu aplikasi (`Asia/Jakarta`) |
| Superadmin | Wajib kirim header `X-Tenant-ID: {id toko}` untuk endpoint toko |

### Bentuk respons

Berhasil:

```json
{ "status": "success", "message": "OK", "data": { }, "meta": { } }
```

`meta` hanya ada di daftar berhalaman: `{ "current_page": 1, "last_page": 4, "per_page": 20, "total": 73 }`.

Gagal:

```json
{ "status": "error", "message": "Data yang dikirim belum valid.", "errors": { "email": ["..."] } }
```

| Kode | Arti |
|---|---|
| 401 | Token tidak ada/kedaluwarsa. Arahkan ke login. |
| 402 | Masa aktif toko habis. Tampilkan pesan, jangan logout. |
| 403 | Peran tidak punya izin, atau modul tidak ada di paket. |
| 404 | Data tidak ditemukan (atau milik toko lain). |
| 409 | Superadmin belum memilih toko (`X-Tenant-ID`). |
| 422 | Validasi gagal. Tampilkan `errors` per field. |
| 429 | Terlalu sering. Hormati header `Retry-After` (detik). |

Batas request dihitung **per endpoint per user** (bawaan 120/menit), login 5/menit per email+IP.

## Objek

### User

```json
{ "id": "uuid", "name": "Dimas Saputra", "email": "kasir@gmail.com", "username": "kasir",
  "no_wa": "0812...", "avatar_url": "https://...", "role": "kasir", "role_label": "Kasir",
  "permissions": ["view_kasir", "order.create", "..."] }
```

### Tenant (toko)

```json
{ "id": 1, "code": "DEMO001", "name": "Kedai Senja", "business_type": "cafe", "city": "Bandung",
  "logo_url": null, "tax_percent": 10, "service_percent": 0, "use_tables": true,
  "receipt_header": "...", "receipt_footer": "...", "status": "active",
  "access_ends_at": "2027-12-30T23:59:59+07:00", "has_access": true, "days_left": 365,
  "plan": { "code": "business", "name": "Business", "modules": ["kasir", "kitchen", "..."] } }
```

### Enum `{ "value": "...", "label": "..." }`

- `order_type`: `dine_in` Makan di tempat, `take_away` Bawa pulang, `delivery` Antar
- `status` pesanan: `pending` Baru, `preparing` Diproses, `ready` Siap, `completed` Selesai, `cancelled` Dibatalkan
- `payment_status`: `unpaid` Belum bayar, `paid` Lunas, `void` Dibatalkan (void)
- `payment_method`: `cash` Tunai, `qris` QRIS, `transfer` Transfer bank, `card` Kartu debit/kredit
- `kitchen_status`: `queued` Antre, `cooking` Dimasak, `ready` Siap, `served` Disajikan
- `expense category`: `ingredients` Bahan baku, `salary` Gaji & upah, `utilities` Listrik, air, internet, `rent` Sewa tempat, `supplies` Perlengkapan, `marketing` Promosi, `other` Lain-lain

Daftar lengkap beserta label ada di `GET /meta`.

### Product

```json
{ "id": 3, "category_id": 1, "category_name": "Kopi", "sku": "KOP-003", "name": "Cappuccino",
  "description": null, "price": 26000, "image_url": null, "is_available": true,
  "track_stock": false, "stock": 0, "is_sellable": true,
  "addons": [ { "id": 7, "name": "Extra shot", "price": 6000 } ] }
```

### Order

```json
{ "id": 245, "invoice_no": "INV-261230-0006", "queue_number": 6,
  "order_type": { "value": "dine_in", "label": "Makan di tempat" },
  "status": { "value": "pending", "label": "Baru" },
  "payment_status": { "value": "unpaid", "label": "Belum bayar" },
  "payment_method": null,
  "customer_name": "Rani", "customer": { "id": 2, "name": "Bagas" },
  "table": { "id": 3, "code": "M03" },
  "cashier": { "id": "uuid", "name": "Dimas Saputra" },
  "subtotal": 48000, "discount": 0, "service_charge": 0, "tax": 4800, "total": 52800,
  "paid_amount": 0, "change_amount": 0, "notes": null, "source": "mobile",
  "items": [ { "id": 901, "product_id": 3, "name": "Cappuccino", "unit_price": 26000, "quantity": 1,
               "addons": [ { "id": 7, "name": "Extra shot", "price": 6000 } ], "addons_total": 6000,
               "subtotal": 32000, "notes": "less ice",
               "kitchen_status": { "value": "queued", "label": "Antre" } } ],
  "created_at": "...", "paid_at": null, "completed_at": null }
```

## Endpoint

Kolom **Izin** = permission yang dibutuhkan (Superadmin selalu boleh).

### Umum & autentikasi

| Metode | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/health` | publik | `{ app, version, time }` |
| POST | `/auth/login` | publik | Body `{ email, password, device_name }` → `{ token, token_type, user, tenant }` |
| GET | `/auth/me` | login | `{ user, tenant }` |
| POST | `/auth/logout` | login | Mencabut token yang dipakai |
| GET | `/meta` | login | Semua enum + label |
| PUT | `/profile` | login | `{ name, no_wa }` → user |
| PUT | `/profile/password` | login | `{ current_password, password, password_confirmation }` |

### Dashboard & laporan

| Metode | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/dashboard` | view_dashboard | Ringkasan hari ini, target, 7 hari, produk terlaris, metode bayar |
| GET | `/reports/sales?date_from=&date_to=` | view_report | `{ range, summary, daily[], payment_methods[], hourly[] }` |
| GET | `/reports/items?date_from=&date_to=` | view_report | `[{ product_id, name, quantity, revenue, cost, profit }]` |

`/dashboard` mengembalikan:

```json
{ "today": { "revenue": 1250000, "orders": 42, "avg_ticket": 29762, "items_sold": 88 },
  "target": { "amount": 1200000, "achieved_percent": 104 },
  "running_orders": 3, "low_stock_count": 1,
  "series": [ { "date": "2026-12-24", "revenue": 980000, "orders": 31 } ],
  "top_products": [ { "name": "Kopi susu gula aren", "quantity": 120, "revenue": 2640000 } ],
  "payment_methods": [ { "method": "cash", "label": "Tunai", "total": 500000, "count": 20 } ] }
```

### Katalog

| Metode | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/categories` | view_kasir | `[{ id, name, slug, products_count }]` |
| GET | `/products?category_id=&search=&available=1&per_page=50` | view_kasir | Daftar berhalaman |
| PATCH | `/products/{id}/availability` | product.manage | `{ is_available }` (tandai habis/tersedia) |
| GET | `/tables` | view_kasir | `[{ id, code, area, capacity, is_occupied }]` |
| GET | `/customers?search=` | view_kasir | `[{ id, name, phone }]` (maks 20) |
| POST | `/customers` | customer.manage | `{ name, phone? }` |

### Pesanan (kasir)

| Metode | Path | Izin | Keterangan |
|---|---|---|---|
| POST | `/orders/preview` | order.create | `{ items[], promo_code? }` → `{ subtotal, discount, service_charge, tax, total, promo }` |
| GET | `/orders?status=running\|completed\|cancelled\|all&date=&search=&page=` | view_orders | Berhalaman, terbaru dulu |
| POST | `/orders` | order.create | Lihat body di bawah → 201 Order |
| GET | `/orders/{id}` | view_orders | Order |
| POST | `/orders/{id}/items` | order.create | `{ items[] }` tambah item ke pesanan belum bayar |
| POST | `/orders/{id}/pay` | order.pay | `{ payment_method, paid_amount? }` (`paid_amount` wajib ≥ total untuk tunai) |
| POST | `/orders/{id}/complete` | order.pay | Tandai selesai (harus sudah lunas) |
| POST | `/orders/{id}/cancel` | order.void | `{ reason }` stok & promo dikembalikan |

Body `POST /orders`:

```json
{ "items": [ { "product_id": 3, "quantity": 1, "addon_ids": [7], "notes": "less ice" } ],
  "order_type": "dine_in", "dining_table_id": 3, "customer_id": null, "customer_name": "Rani",
  "promo_code": null, "notes": null,
  "pay_now": true, "payment_method": "cash", "paid_amount": 60000,
  "client_txn_id": "a3f1c6e2-..." }
```

`client_txn_id` (UUID buatan aplikasi) membuat request **idempoten**: kirim ulang
transaksi yang sama (mis. sinkron offline) tidak membuat pesanan ganda; server
mengembalikan pesanan yang sudah ada. Harga selalu dihitung ulang di server.

### Dapur

| Metode | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/kitchen/orders` | view_kitchen | Pesanan aktif (baru/diproses/siap), item terlama dulu. Polling tiap 10 detik. |
| PATCH | `/kitchen/items/{id}` | view_kitchen | `{ status: queued\|cooking\|ready\|served }` |
| PATCH | `/kitchen/orders/{id}` | view_kitchen | `{ status }` ubah semua item pesanan |

### Shift & pengeluaran

| Metode | Path | Izin | Keterangan |
|---|---|---|---|
| GET | `/shifts/current` | shift.operate | `{ shift, summary }` atau `data: null` |
| POST | `/shifts/open` | shift.operate | `{ opening_cash, notes? }` |
| POST | `/shifts/{id}/close` | shift.operate | `{ actual_cash, notes? }` → shift dengan selisih kas |
| GET | `/expenses?date_from=&date_to=` | view_expense | Berhalaman |
| POST | `/expenses` | expense.manage | `{ category, description, amount, from_cash_drawer }` |

Shift: `{ id, status, opened_at, closed_at, opening_cash, expected_cash, actual_cash, cash_difference, total_sales, cash_sales, non_cash_sales, cash_expenses, total_orders, notes }`.
Summary: `{ total_sales, cash_sales, non_cash_sales, cash_expenses, total_orders, expected_cash, by_method: { cash: 0, qris: 0 } }`.

## Akun uji (seeder)

Semua kata sandi `admin123`: `superadmin@gmail.com`, `owner@gmail.com`, `admin@gmail.com`,
`kasir@gmail.com`, `kitchen@gmail.com` (toko contoh *Kedai Senja*).

## Catatan bentuk data

- `/reports/sales` → `summary`: `{ revenue, orders, average, discount, tax, service, items_sold, cogs, gross_profit, expenses, net_profit }`; `daily`: `[{ date, label, revenue, orders }]`; `payment_methods`: `[{ method, label, total, count }]`; `hourly`: `[{ hour, orders }]` (24 baris).
- `POST /orders` mengembalikan **201** untuk pesanan baru dan **200** bila `client_txn_id` sudah pernah dipakai (pesanan lama dikembalikan).
- Order yang dibayar tetap berstatus `pending/preparing/ready` sampai dapur selesai dan kasir menekan *Selesaikan*.
