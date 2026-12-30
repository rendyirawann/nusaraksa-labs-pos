# Nusaraksa Labs POS

Aplikasi kasir (point of sale) SaaS multi-tenant untuk kafe, resto, bakery, dan toko. Satu instalasi
melayani banyak toko; tiap toko punya paket langganan yang membuka modul tertentu. Project ini berisi
situs produk publik + pendaftaran toko, panel admin (toko dan platform), dan API v1 untuk aplikasi
Android (Flutter, folder `nusaraksa-labs-pos-flutter/`, punya README sendiri).

## Stack

- Laravel 12, PHP 8.4, PostgreSQL (lokal 127.0.0.1:5433). Test memakai SQLite `:memory:`.
- Situs publik: Blade + Tailwind CSS v4 lewat Vite (`resources/css/app.css`, `resources/js/site.js`).
- Panel admin: Metronic 8 (Bootstrap 5) + jQuery + yajra DataTables + Select2 + SweetAlert2,
  aset statis di `public/assets` (`pos.css`, `pos-modules.css`, `pos.js`, `pos-modules.js`).
- spatie/laravel-permission, spatie/laravel-activitylog (`App\Support\ActivityRecorder`),
  cybercog/laravel-ban, Sanctum (API), darkaonline/l5-swagger, Reverb (opsional).

## Perintah

```bash
start-dev.bat                 # Windows Terminal: web :8881, queue, log, Flutter web :5174, shell
start-dev.bat --fresh         # migrate:fresh --seed dulu (semua data lokal hilang)
start-dev.bat --no-mobile     # tanpa tab Flutter
php artisan serve --host=127.0.0.1 --port=8881
php artisan db:seed-if-empty  # seed hanya bila tabel users kosong
npm run dev | npm run build   # aset situs publik
php artisan test              # PHPUnit, SQLite memori
vendor/bin/pint               # format (preset laravel)
vendor/bin/phpstan analyse    # Larastan level 5 + baseline
php artisan l5-swagger:generate   # perbarui /api/documentation
```

Akun seed lokal (kata sandi `admin123`): `superadmin@gmail.com`, `owner@gmail.com`, `admin@gmail.com`,
`kasir@gmail.com`, `kitchen@gmail.com`. Toko demo "Kedai Senja" (kode `DEMO001`).

## Peta kode

| Area | Lokasi |
|---|---|
| Rute | `routes/web.php` (publik, akun, pengguna), `routes/auth.php`, `routes/admin/pos.php` (panel toko, nama `pos.*`), `routes/admin/platform.php` (Superadmin, `platform.*`), `routes/api.php` (`/api/v1`, `api.v1.*`), `routes/console.php` (scheduler) |
| Middleware & error JSON | `bootstrap/app.php` (alias `tenant`, `subscribed`, `module`, `spam`; render exception) |
| Multi-tenant | `app/Support/Tenancy/TenantContext.php`, `app/Models/Scopes/TenantScope.php`, `app/Models/Concerns/BelongsToTenant.php`, `app/Http/Middleware/SetTenantContext.php`, `EnsureTenantHasAccess.php`, `EnsureTenantHasModule.php` |
| Logika bisnis | `app/Services/Pos/{Order,Shift,Stock,Sequence,Report,Dashboard}Service.php`, `app/Services/TenantService.php` |
| Peran, izin, paket | `app/Enums/Role.php`, `app/Enums/Module.php`, `database/seeders/RolePermissionSeeder.php`, `PlanSeeder.php` |
| Controller | `Backend/Pos/*`, `Backend/Platform/*`, `Api/V1/*` (OpenAPI di `Api/V1/OpenApi/`), `Frontend/*` (landing, daftar, robots, sitemap) |
| Validasi & resource | `app/Http/Requests/{Pos,Platform,Api,Site}`, `app/Http/Resources` |
| Menu admin | `app/Support/Navigation.php` (permission + modul) |
| View | `resources/views/site/*` + `layouts/site.blade.php`, `backend/pos/*`, `backend/platform/*`, `errors/*` |
| Keamanan | `SecurityHeaders`, `BlockSuspiciousRequests`, `ProtectAgainstSpam`, `SanitizeInput`, `config/security.php`, rate limiter di `AppServiceProvider::configureRateLimiting()` |
| Dokumentasi | `README.md`, `docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/API.md`, `docs/SECURITY.md`, `docs/DEPLOYMENT.md` |

## Aturan multi-tenant

1. Shared schema: tabel operasional punya `tenant_id`. Model operasional memakai `BelongsToTenant`
   (global scope + isi `tenant_id` otomatis dari `TenantContext`).
2. Toko aktif hanya dari `TenantContext` (scoped binding, aman untuk Octane). User toko terkunci ke
   `users.tenant_id`; Superadmin memilih toko lewat session `pos_tenant_id` (web) atau header `X-Tenant-ID` (API).
3. Middleware `tenant` dijalankan sebelum `SubstituteBindings`, jadi `{order}`/`{product}` selalu dicari di toko aktif.
4. Model tanpa trait (`User`, `Subscription`, `DailySequence`, `OrderItem`, `ProductAddon`) difilter manual
   atau lewat induk (`OrderItem::whereHas('order')`). Aturan `exists`/`unique` dibatasi `tenant_id`.
5. Urutan middleware rute toko: `tenant` → `subscribed` (402 JSON / redirect `pos.billing.index`) →
   `module:<kode>` → `can:<permission>` → `throttle:<limiter>`.
6. Jangan `withoutGlobalScopes()` di jalur request toko; jangan menerima `tenant_id` dari input.

## Konvensi

- **Controller tipis**; validasi di **FormRequest** (pesan dan `attributes()` Indonesia); logika di **Service**
  dengan `DB::transaction` dan `lockForUpdate` untuk stok, promo, dan nomor urut.
- **Uang** selalu integer rupiah (`unsignedBigInteger`, cast `integer`). Pajak dihitung setelah diskon dan biaya layanan.
- **Pesanan** idempoten lewat `client_txn_id`; nomor nota `INV-ymd-%04d` dari `SequenceService` (baris `daily_sequences` dikunci).
- **Otorisasi**: permission spatie di route (`can:<permission>`), Superadmin lolos lewat `Gate::before`.
  Belum ada kelas Policy; tambahkan Policy bila aturan bergantung pada data record.
- **Enum** untuk status/jenis (`app/Enums`, dengan `label()` Indonesia); **API Resource** untuk semua respons API
  dalam amplop `{status, message, data, meta?}` (`Api\Concerns\RespondsWithJson`).
- Form panel merespons lewat `Backend\Concerns\RespondsToForms` (JSON untuk AJAX, redirect + flash untuk form biasa).
- Perubahan data dicatat dengan `ActivityRecorder::created|updated|deleted|log`.
- **PHPDoc dan komentar Bahasa Indonesia**; teks UI sentence case, tanpa tanda seru.
- Setiap `<select>` di admin otomatis Select2 berpencarian (`Pos.select2()`); daftar panjang pakai `data-ajax-url`.
- Rate limit per rute: `web` 600, `public` 240, `poll` 240, `write` 120, `api` 120, `form` 10, `login` 5,
  `password` 5 per menit, kunci `nama route|user id atau IP`. Tidak ada throttle global.
- Situs publik: section penuh warna bergantian (laut, ink, kunyit, kertas, clay/sage), satu animasi masuk di hero,
  hormati `prefers-reduced-motion`. Tanpa gradien, glow, emoji, testimoni, atau angka karangan.
- Test di SQLite: hindari SQL khusus PostgreSQL di jalur yang dites (pakai `LOWER(kolom) LIKE ?`).

## Keamanan

- Header (CSP longgar untuk Metronic, nosniff, SAMEORIGIN, Referrer-Policy, Permissions-Policy, HSTS bila
  `SECURITY_HSTS=true` dan HTTPS) dari `SecurityHeaders`. `/admin`, `/api`, dan semua lingkungan non-production
  mendapat `X-Robots-Tag: noindex`.
- `BlockSuspiciousRequests` hanya memeriksa URL/query, bukan isi form. Log keamanan di `storage/logs/security-*.log`.
- Form publik (`/daftar`, login, lupa sandi) memakai `spam` (honeypot + time-trap, Turnstile opsional) + limiter.
- Upload hanya `jpg/jpeg/png/webp` dengan batas ukuran; SVG dan PHP ditolak. `storage/app/public/.htaccess` mencegah eksekusi PHP.
- Error JSON `{status, message, errors?}` tanpa detail exception; halaman error HTML mandiri 400–504 tanpa DB.
- `TRUSTED_PROXIES` hanya bila memang di belakang proxy (`config('security.trusted_proxies')`).

## Jangan

- Jangan mencetak atau meng-commit isi `.env`, kunci API, atau `android/key.properties`.
- Jangan menambah throttle global, mematikan CSRF, atau melonggarkan CSP ke `*`.
- Jangan menyimpan uang sebagai float/decimal atau menerima total harga dari klien.
- Jangan membuat nomor nota di luar `SequenceService`, atau pesanan tanpa dukungan `client_txn_id` di API.
- Jangan memakai `migrate:fresh` di server; seeder produksi hanya sekali saat instalasi pertama.
- Jangan mengubah harga paket di `PlanSeeder` tanpa konfirmasi pemilik (harga saat ini bawaan sementara).
- Jangan mencampur Tailwind situs publik dengan aset Metronic panel admin.
- Jangan menambah dependensi tanpa persetujuan, dan jangan mengubah folder Flutter dari tugas backend kecuali diminta.
- `resources/views/partials/_rt.blade.php` (dimuat di layout situs, auth, dan admin) berisi skrip terenkode yang
  hanya menampilkan dialog kredit pengembang lewat Ctrl+Shift+Alt+R, tanpa akses jaringan atau data; biarkan apa adanya.

## Sebelum selesai

```bash
vendor/bin/pint --test && vendor/bin/phpstan analyse && php artisan test && npm run build
```

Buka halaman yang diubah di browser (360px dan 1280px), pastikan tanpa error konsol atau pelanggaran CSP.
Commit memakai Conventional Commits dan stage file secara eksplisit.

## Skill project

`.ai/skills/*` (disalin Boost ke `.claude/skills/` lewat `php artisan boost:update`): `project-setup`,
`laravel-feature`, `code-standards`, `security-review`, `validation-and-errors`, `ui-and-branding`,
`seo-page`, `testing`, `deployment`. Guideline tambahan di `.ai/guidelines/`.

===

<laravel-boost-guidelines>
=== .ai/nusaraksa-labs-pos rules ===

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

=== .ai/security rules ===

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

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v12 rules ===

# Laravel 12

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel 12 allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== laravel-octane/core rules ===

# Laravel Octane

This application uses Laravel Octane, a long-running PHP server. The application bootstraps once and handles many requests within the same process.

- Never store request-specific state in singletons or static properties, because it can leak across requests.
- Use `config('octane.server')` to detect the active driver (`swoole`, `roadrunner`, or `frankenphp`).
- Prefer scoped bindings (`$this->app->scoped()`) over singletons for per-request services.

When working on Octane-specific features (concurrency, shared tables, memory, driver configuration, testing), invoke `octane-development` for detailed rules.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
