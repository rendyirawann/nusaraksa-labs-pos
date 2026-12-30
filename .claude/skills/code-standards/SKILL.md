---
name: code-standards
description: Standar kode Nusaraksa Labs POS (Pint preset laravel, Larastan level 5 dengan baseline, PHPDoc Indonesia, penamaan rute/kelas, uang integer, Conventional Commits). Pakai sebelum commit atau saat merapikan kode.
---

# Standar kode

- **Format**: `vendor/bin/pint` (preset laravel, `pint.json`; folder Flutter, `public`, `storage` dikecualikan). Perubahan format murni di-commit terpisah: `style: ...`.
- **Analisis statis**: `vendor/bin/phpstan analyse` (Larastan level 5, `phpstan.neon`). `phpstan-baseline.neon` hanya untuk temuan lama; kode baru harus bersih tanpa menambah baseline.
- **PHP**: type hint parameter dan return, constructor promotion `private readonly`, `match`, early return, enum alih-alih string ajaib. `env()` hanya di `config/`.
- **PHPDoc** Bahasa Indonesia pada class dan method publik. Jelaskan alasan atau aturan bisnis, bukan mengulang nama method. Shape array ditulis (`@param array{name:string, price:int} $data`) agar Larastan bisa memeriksa.
- **Uang**: `int` rupiah di PHP, `unsignedBigInteger` di database, format tampilan `Rp` + titik ribuan (`number_format($n, 0, ',', '.')`, JS `Pos.rupiah()`).
- **Penamaan**: controller `<Benda>Controller`, request `<Benda>Request` atau `Store<Benda>Request`, service `<Domain>Service`, enum `<Benda>Status`/`<Benda>Type`. URL Indonesia kebab-case (`toko/staf`), nama rute bertitik (`pos.staff.index`, `api.v1.orders.pay`).
- **Query**: eager loading (`with()`), pilih kolom seperlunya untuk relasi (`plan:id,name`), tanpa query di Blade. Lazy loading dicatat ke log di luar production (`Model::preventLazyLoading`).
- **Blade admin**: Metronic; logika tampilan sederhana saja, data disiapkan controller/service. JS modul di `public/assets/js/pos-modules.js` atau file layar (`pos-cashier.js`, `pos-kitchen.js`), jQuery + helper `window.Pos`.
- **Situs publik**: Tailwind v4 (`resources/css/app.css`), JS vanilla kecil di `resources/js/site.js`. Jangan mencampur aset admin dan situs.
- **Commit**: Conventional Commits, ringkasan Bahasa Indonesia boleh (`feat(pos): ...`, `fix(security): ...`, `chore(db): ...`, `test: ...`, `docs: ...`). Stage file secara eksplisit, jangan `git add -A`.
