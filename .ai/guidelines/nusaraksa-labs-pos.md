# Konvensi Nusaraksa Labs POS

- Aplikasi kasir SaaS multi-tenant (Laravel 12, PHP 8.4, PostgreSQL). Satu database dipakai bersama; tabel operasional punya `tenant_id`.
- Model operasional memakai trait `App\Models\Concerns\BelongsToTenant` (global scope `TenantScope` + `tenant_id` terisi otomatis). Toko aktif dibaca dari `App\Support\Tenancy\TenantContext`, jangan dari input request.
- Model tanpa trait (`User`, `Subscription`, `DailySequence`, `OrderItem`, `ProductAddon`) wajib difilter manual: `where('tenant_id', $context->id())` atau lewat induknya (`OrderItem::whereHas('order')`).
- Rute toko memakai middleware `tenant`, lalu `subscribed`, lalu `module:<kode>` sesuai `App\Enums\Module`, dan `can:<permission>` dari `RolePermissionSeeder`.
- Uang selalu bilangan bulat rupiah (`unsignedBigInteger`, cast `integer`). Jangan pakai float atau desimal untuk nominal. Hanya kuantitas bahan dan harga per satuan bahan yang desimal.
- Pesanan idempoten lewat `client_txn_id` (unik per tenant). Nomor nota `INV-ymd-%04d` dan nomor antrian berasal dari `SequenceService::next()` yang mengunci `daily_sequences`; panggil di dalam `DB::transaction`.
- Logika bisnis di `app/Services` (`Pos/OrderService`, `ShiftService`, `StockService`, `ReportService`, `DashboardService`, `TenantService`); controller tipis, validasi di FormRequest dengan pesan Indonesia.
- Rate limit dipasang per rute (`throttle:web|public|poll|write|api|form|login|password`), kuncinya `nama route|user id atau IP`. Jangan menambah throttle global.
- Panel admin: Metronic 8 + jQuery + DataTables + Select2. Setiap `<select>` otomatis jadi Select2 berpencarian lewat `Pos.select2()` di `public/assets/js/pos.js`; `data-native` hanya untuk kasus khusus.
- Teks UI, pesan validasi, PHPDoc, dan komentar memakai Bahasa Indonesia yang wajar, sentence case, tanpa tanda seru.
- Animasi ringan saja (transisi warna/posisi ≤200 ms, satu animasi masuk di hero) dan hormati `prefers-reduced-motion`.
- Situs publik (Tailwind v4, `resources/css/app.css`): section penuh warna yang bergantian (laut, ink, kunyit, kertas, clay/sage), bukan halaman putih polos. Dilarang gradien warna, glow, emoji, testimoni atau angka statistik karangan.
- Test berjalan di SQLite memori: hindari SQL khusus PostgreSQL (`ILIKE`, `::cast`) di jalur yang dites.
