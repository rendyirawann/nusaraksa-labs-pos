---
name: ui-and-branding
description: Arah desain dan identitas visual Nusaraksa Labs POS (palet laut/kunyit/ink, situs publik Tailwind dengan section berwarna, panel admin Metronic dengan pos.css, Select2 berpencarian, animasi ringan, aksesibilitas). Pakai saat membuat atau mengubah tampilan situs publik, panel admin, atau layar kasir/dapur.
---

# UI dan branding

## Identitas

- Nama produk: Nusaraksa Labs POS, dibuat oleh Nusaraksa Labs. Logo `public/logo.svg`, `public/logo-light.svg` (latar gelap), `public/logo-icon.svg`; favicon set lengkap dan `og-image.png` di `public/`. Identitas yang bisa diubah dari menu Pengaturan dibaca lewat `App\Support\Brand` (`$brand` tersedia di semua view).
- Font: Plus Jakarta Sans.

## Palet (token `@theme` di `resources/css/app.css`, variabel `--pos-*` di `public/assets/css/pos.css`)

laut `#0E6B66` · laut gelap `#0A4F4B` · laut pekat `#08403D` · laut lembut `#E3F0EE` · kunyit `#E3A72F` · kunyit lembut `#FBF1DC` · kertas `#F7F5F1` · ink `#1C1B19` · ink-2 `#57534E` · garis `#E7E3DC` · aksen pendukung clay, sage, slate (masing-masing dengan warna teks pasangannya).

Teks di atas kunyit selalu ink, tidak pernah putih.

## Situs publik (`resources/views/site/*`, layout `layouts/site.blade.php`)

- Halaman disusun dari section penuh lebar dengan warna bergantian, bukan latar putih polos: hero `bg-laut-deep`, pita `bg-ink`, pita `bg-kunyit`, bagian harga di kertas dengan `.dot-grid-ink`, penutup `bg-laut`. Kartu di dalamnya memakai warna lembut (`bg-clay`, `bg-sage`, `bg-slate-soft`, `bg-laut-soft`) agar tidak seragam.
- Komponen: `.container-site`, `.btn-kunyit|.btn-laut|.btn-ghost|.btn-ghost-light`, tepi struk `.zigzag-top|.zigzag-bottom`, tekstur `.dot-grid`, angka bergaris luar `.num-outline`, angka uang `.tabular`.
- Dilarang: gradien warna, glow, teks gradien, glassmorphism/blur, blob, emoji, testimoni, logo klien, angka statistik atau rating karangan, tanda seru, label uppercase berjarak.

## Gerak

- Satu animasi masuk `.rise` (opsional `.rise-delay`) di hero. Hover hanya warna atau naik ≤2px (`.card-lift`). Transisi ≤200 ms.
- Hormati `prefers-reduced-motion` (sudah ada di `app.css`; ikuti pola yang sama di CSS admin).

## Panel admin

- Metronic 8 apa adanya; warna primer dipetakan ke laut di `public/assets/css/pos.css`. Gaya modul di `pos-modules.css`, layar kasir `pos-cashier.css`, layar dapur `pos-kitchen.css`.
- Semua `<select>` jadi Select2 berpencarian lewat `Pos.select2()` (juga di dalam modal). Daftar panjang: `data-ajax-url`. `data-native` hanya bila Select2 memang mengganggu.
- Konfirmasi aksi berbahaya lewat `Pos.confirm()`, notifikasi `Pos.toast()`, angka uang `Pos.rupiah()`.
- Ikon Keenicons (`ki-*`), bukan emoji.

## Aksesibilitas

Kontras WCAG AA, target sentuh ≥44px (tombol situs `min-height: 46px`), fokus terlihat (`:focus-visible` kunyit), satu `<h1>` per halaman, `aria-labelledby` pada section. Uji di lebar 360, 768, dan 1280px; layar kasir juga di tablet.
