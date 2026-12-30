@extends('layouts.site')

@section('title', 'Aplikasi kasir cloud untuk kafe, resto, dan toko')
@section('meta_description', 'Nusaraksa Labs POS: kasir di HP, tablet, atau laptop. Pesanan langsung ke dapur, stok bahan berkurang otomatis, shift kasir tercatat, laporan penjualan siap tiap hari. Coba gratis 14 hari.')

@php
    $rp = fn ($v) => 'Rp' . number_format((int) $v, 0, ',', '.');
    $kontak = rtrim(config('seo.organization.url'), '/') . '/kontak';
@endphp

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')

    {{-- ============================================================ HERO --}}
    <section class="relative overflow-hidden bg-laut-deep text-white">
        <div class="dot-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>

        <div class="container-site relative grid grid-cols-1 items-center gap-12 pb-20 pt-12 sm:pt-16 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] lg:gap-16 lg:pb-28 lg:pt-20">
            <div class="rise min-w-0">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-sm text-white/85 ring-1 ring-white/15">
                    <span class="size-1.5 rounded-full bg-kunyit" aria-hidden="true"></span>
                    Untuk kafe, resto, bakery, dan toko
                </p>
                <h1 class="mt-6 text-[2.35rem] font-semibold leading-[1.08] sm:text-5xl xl:text-[3.75rem]">
                    Kasir yang tetap tenang waktu kedai lagi ramai.
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/75">
                    Catat pesanan dari HP atau tablet, dapur langsung tahu apa yang harus dimasak, dan uang di laci cocok dengan laporan waktu tutup shift.
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('signup') }}" class="btn btn-kunyit">
                        Coba gratis 14 hari
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3 8h10m-4-4 4 4-4 4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                    <a href="#cara-kerja" class="btn btn-ghost-light">Lihat cara kerjanya</a>
                </div>
                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-white/65">
                    @foreach (['Tanpa kartu kredit', 'Browser dan Android', 'Struk 58 dan 80 mm'] as $point)
                        <li class="flex items-center gap-2">
                            <svg class="size-4 text-kunyit" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="m3.5 8.5 2.8 2.7L12.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Ilustrasi + badge melayang (contoh kejadian di aplikasi, bukan angka statistik) --}}
            <div class="rise rise-delay relative mx-auto w-full min-w-0 max-w-[640px] px-2 sm:px-6">
                <x-site.illus.counter />

                <div class="float-badge bob left-0 top-[16%] sm:-left-2" aria-hidden="true">
                    <span class="float-badge__icon bg-laut-soft text-laut">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M4 7a4 4 0 0 1 8 0v3l1.2 1.8H2.8L4 10V7Zm2.5 6.5a1.6 1.6 0 0 0 3 0" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
                    </span>
                    <span><span class="block text-[11px] text-muted">Dapur</span>Pesanan M05 masuk</span>
                </div>

                <div class="float-badge bob bob-d2 right-0 top-0 sm:-right-2" aria-hidden="true">
                    <span class="float-badge__icon bg-kunyit text-on-kunyit">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="m3.5 8.5 2.8 2.7L12.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </span>
                    <span><span class="block text-[11px] text-muted">QRIS diterima</span><span class="tabular font-semibold">Rp78.000</span></span>
                </div>

                <div class="float-badge bob bob-d3 bottom-[1%] left-[4%] hidden sm:flex" aria-hidden="true">
                    <span class="float-badge__icon bg-sage text-sage-ink">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M5.5 2h5M6 2v3.2L3.6 11A2.2 2.2 0 0 0 5.6 14h4.8a2.2 2.2 0 0 0 2-3L10 5.2V2" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
                    </span>
                    <span><span class="block text-[11px] text-muted">Stok bahan</span>Susu berkurang 200 ml</span>
                </div>
            </div>
        </div>

        <div class="zigzag-top h-4 bg-kunyit" aria-hidden="true"></div>
    </section>

    {{-- ===================================================== PITA FITUR (berjalan) --}}
    <div class="overflow-hidden bg-kunyit py-4 text-on-kunyit" aria-label="Ringkasan fitur">
        <div class="marquee flex w-max">
            @foreach ([false, true] as $duplicate)
                <ul class="flex shrink-0 items-center" @if ($duplicate) aria-hidden="true" @endif>
                    @foreach (['Kasir satu layar', 'Layar dapur', 'Stok bahan & HPP', 'Shift kasir', 'Laporan harian', 'Promo & diskon', 'QRIS, tunai, kartu', 'Struk 58/80 mm', 'Aplikasi Android', 'Banyak peran staf'] as $item)
                        <li class="flex items-center gap-6 whitespace-nowrap pr-6 text-[15px] font-semibold">
                            {{ $item }}
                            <svg class="size-3.5 opacity-60" viewBox="0 0 14 14" fill="currentColor" aria-hidden="true"><path d="M7 0l1.6 5.4L14 7l-5.4 1.6L7 14l-1.6-5.4L0 7l5.4-1.6L7 0Z"/></svg>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>

    {{-- ===================================================== UNTUK SIAPA --}}
    <section class="py-16 sm:py-24" aria-labelledby="untuk-siapa">
        <div class="container-site">
            <div class="reveal flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <h2 id="untuk-siapa" class="max-w-2xl text-2xl font-semibold sm:text-4xl">Dibuat untuk usaha yang melayani pesanan setiap hari.</h2>
                <p class="max-w-md text-ink-2">Satu aplikasi yang sama, diatur sesuai cara kerja tempat Anda.</p>
            </div>
            <div class="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 lg:gap-4">
                @foreach ([
                    ['Kafe & kedai kopi', 'Tambahan seperti extra shot dan susu oat tercatat rapi.', 'bg-kunyit-soft text-kunyit-ink', 'M7 9h10v5a5 5 0 0 1-10 0V9Zm10 1h1.5a2 2 0 0 1 0 4H17M8 4v2m4-2v2m4-2v2'],
                    ['Restoran', 'Nomor meja, antrean dapur, dan bayar di akhir.', 'bg-laut-soft text-laut dark:text-laut-bright', 'M5 3v8a2 2 0 0 0 2 2v8M9 3v8M7 3v4m10-4c-1.7 0-3 2-3 5s1.3 4 3 4v9'],
                    ['Bakery', 'Stok produk jadi berkurang setiap terjual.', 'bg-clay text-clay-ink', 'M4 13a8 5 0 0 1 16 0v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3Zm4-2v7m4-8v8m4-7v7'],
                    ['Toko & retail', 'Cari barang lewat nama atau SKU dalam hitungan detik.', 'bg-sage text-sage-ink', 'M4 8h16l-1 12H5L4 8Zm4 0a4 4 0 0 1 8 0'],
                    ['Food court & booth', 'Satu kasir, satu HP, langsung jalan.', 'bg-slate-soft text-slate-ink', 'M4 10h16M6 10V6h12v4m-12 0v10h12V10M10 14h4'],
                ] as $i => [$title, $desc, $tone, $path])
                    <div class="reveal reveal-d{{ min($i, 3) }} card-lift {{ $tone }} rounded-[var(--radius-card)] p-5 sm:p-6 {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }}">
                        <span class="inline-flex size-11 items-center justify-center rounded-xl bg-surface/70">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                        </span>
                        <h3 class="mt-5 font-semibold text-ink">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-2">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ======================================================= CARA KERJA --}}
    <section id="cara-kerja" class="relative overflow-hidden bg-night py-20 text-white sm:py-28 dark:bg-laut-deep/50" aria-labelledby="cara-kerja-judul">
        <div class="dot-grid pointer-events-none absolute inset-0 opacity-60" aria-hidden="true"></div>
        <div class="container-site relative">
            <div class="reveal grid gap-6 lg:grid-cols-[1fr_1.2fr] lg:items-end">
                <h2 id="cara-kerja-judul" class="text-3xl font-semibold sm:text-4xl">Satu alur dari pesanan masuk sampai laci ditutup.</h2>
                <p class="max-w-xl text-lg leading-relaxed text-white/70 lg:justify-self-end">Tidak ada catatan yang dipindah manual. Setiap langkah di kasir langsung terlihat di dapur, stok, dan laporan.</p>
            </div>

            <ol class="mt-14 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Catat pesanan', 'Ketuk menu, pilih tambahan, tulis catatan. Bisa bayar sekarang atau nanti.', 'M5 4h14v16H5zM9 8h6M9 12h6M9 16h3'],
                    ['Dapur langsung tahu', 'Pesanan muncul di layar dapur. Item yang siap tinggal diketuk.', 'M6 10a6 6 0 0 1 12 0v4l2 3H4l2-3v-4Zm4 10a2 2 0 0 0 4 0'],
                    ['Terima pembayaran', 'Tunai dengan hitung kembalian, QRIS, transfer, atau kartu.', 'M3 7h18v10H3zM3 11h18M7 15h3'],
                    ['Tutup shift', 'Sistem menghitung uang yang seharusnya ada. Selisih langsung kelihatan.', 'M4 9h16v10H4zM8 9V6h8v3M10 13h4'],
                ] as $i => [$title, $desc, $path])
                    <li class="reveal reveal-d{{ $i }} card-lift relative rounded-[var(--radius-card)] bg-white/[0.04] p-7 ring-1 ring-white/10">
                        <div class="flex items-center justify-between">
                            <span class="num-outline text-6xl font-bold leading-none text-kunyit" aria-hidden="true">{{ $i + 1 }}</span>
                            <span class="inline-flex size-12 items-center justify-center rounded-2xl bg-laut text-white">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                            </span>
                        </div>
                        <h3 class="mt-6 text-lg font-semibold">{{ $title }}</h3>
                        <p class="mt-2 leading-relaxed text-white/65">{{ $desc }}</p>
                        @unless ($loop->last)
                            <svg class="absolute -right-5 top-1/2 hidden size-6 -translate-y-1/2 text-kunyit lg:block" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        @endunless
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ========================================================== FITUR (bento) --}}
    <section id="fitur" class="py-20 sm:py-28" aria-labelledby="fitur-judul">
        <div class="container-site">
            <h2 id="fitur-judul" class="reveal max-w-2xl text-3xl font-semibold sm:text-4xl">Yang biasanya butuh tiga aplikasi, ada di satu tempat.</h2>

            <div class="mt-12 grid gap-4 md:grid-cols-6">
                {{-- Kasir --}}
                <article class="reveal card-lift relative overflow-hidden rounded-[var(--radius-card)] bg-laut p-7 text-white md:col-span-4 md:row-span-2 lg:p-9">
                    <div class="dot-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
                    <div class="relative">
                        <h3 class="text-2xl font-semibold">Kasir satu layar</h3>
                        <p class="mt-3 max-w-md leading-relaxed text-white/75">Menu, keranjang, dan pembayaran dalam satu halaman. Di HP, keranjang turun ke bawah supaya jempol tetap sampai.</p>
                        <ul class="mt-6 grid gap-2.5 text-[15px] sm:grid-cols-2">
                            @foreach (['Pencarian menu dan SKU', 'Tambahan & catatan per item', 'Bayar sekarang atau nanti', 'Promo dengan syarat minimal belanja', 'Nomor antrean otomatis', 'Struk 58 mm dan 80 mm'] as $f)
                                <li class="flex items-start gap-2.5"><span class="mt-2 size-1.5 shrink-0 rounded-full bg-kunyit" aria-hidden="true"></span>{{ $f }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="relative mt-8 grid max-w-md grid-cols-3 gap-2" aria-hidden="true">
                        @foreach ([['Uang pas', false], ['Rp80.000', true], ['Rp100.000', false]] as [$label, $on])
                            <span class="rounded-lg px-3 py-2 text-center text-sm {{ $on ? 'bg-kunyit font-semibold text-on-kunyit' : 'bg-white/10 ring-1 ring-white/15' }}">{{ $label }}</span>
                        @endforeach
                    </div>
                    {{-- Ponsel kecil di pojok --}}
                    <svg class="bob-slow pointer-events-none absolute -bottom-6 right-6 hidden w-36 sm:block lg:w-44" viewBox="0 0 160 220" fill="none" aria-hidden="true">
                        <rect x="10" y="4" width="140" height="232" rx="22" fill="#1C1B19"/>
                        <rect x="18" y="14" width="124" height="212" rx="15" fill="#F7F5F1"/>
                        <rect x="58" y="20" width="44" height="6" rx="3" fill="#1C1B19"/>
                        <rect x="28" y="38" width="50" height="40" rx="7" fill="#FBF1DC"/>
                        <rect x="84" y="38" width="48" height="40" rx="7" fill="#E3F0EE"/>
                        <rect x="28" y="84" width="50" height="40" rx="7" fill="#F4E4DC"/>
                        <rect x="84" y="84" width="48" height="40" rx="7" fill="#E6ECDF"/>
                        <rect x="28" y="134" width="104" height="54" rx="8" fill="#FFFFFF" stroke="#E7E3DC"/>
                        <rect x="36" y="144" width="40" height="5" rx="2.5" fill="#1C1B19"/>
                        <rect x="36" y="156" width="60" height="4" rx="2" fill="#8A857D"/>
                        <rect x="36" y="166" width="48" height="4" rx="2" fill="#8A857D"/>
                        <rect x="28" y="196" width="104" height="18" rx="6" fill="#E3A72F"/>
                    </svg>
                </article>

                <article class="reveal reveal-d1 card-lift overflow-hidden rounded-[var(--radius-card)] bg-kunyit-soft p-7 md:col-span-2">
                    <div class="flex items-start justify-between gap-4">
                        <h3 class="text-xl font-semibold">Layar dapur</h3>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-surface px-2.5 py-1 text-xs font-semibold text-kunyit-ink"><span class="blink size-1.5 rounded-full bg-[#C2410C]" aria-hidden="true"></span>Baru</span>
                    </div>
                    <p class="mt-2 leading-relaxed text-ink-2">Pesanan baru berbunyi, yang menunggu lebih dari 15 menit diberi tanda merah.</p>
                    <div class="mt-5 flex gap-2" aria-hidden="true">
                        @foreach ([['M02', '4 mnt'], ['M05', '9 mnt'], ['M07', '17 mnt']] as [$meja, $menit])
                            <div class="zigzag-bottom flex-1 bg-surface px-2.5 pt-2 text-[11px] {{ $loop->last ? 'text-[#C2410C]' : 'text-ink-2' }}">
                                <div class="font-semibold text-ink">{{ $meja }}</div>
                                <div class="tabular">{{ $menit }}</div>
                            </div>
                        @endforeach
                    </div>
                </article>

                <article class="reveal reveal-d2 card-lift rounded-[var(--radius-card)] bg-sage p-7 md:col-span-2">
                    <h3 class="text-xl font-semibold">Stok bahan & HPP</h3>
                    <p class="mt-2 leading-relaxed text-ink-2">Atur resep per menu. Setiap terjual, gram kopi dan ml susu berkurang sendiri.</p>
                    <div class="mt-5 space-y-2.5 text-xs text-sage-ink" aria-hidden="true">
                        @foreach ([['Biji kopi', 'w-3/4'], ['Susu segar', 'w-2/5'], ['Gula aren', 'w-3/5']] as [$bahan, $w])
                            <div class="grid grid-cols-[72px_1fr] items-center gap-3">
                                <span>{{ $bahan }}</span>
                                <span class="h-2 overflow-hidden rounded-full bg-surface/80"><span class="block h-full {{ $w }} rounded-full bg-sage-ink"></span></span>
                            </div>
                        @endforeach
                    </div>
                </article>

                <article class="reveal card-lift rounded-[var(--radius-card)] bg-clay p-7 md:col-span-2">
                    <h3 class="text-xl font-semibold">Shift kasir</h3>
                    <p class="mt-2 leading-relaxed text-ink-2">Modal awal, penjualan tunai, kas kecil, dan selisih tercatat per kasir.</p>
                    <svg class="mt-5 h-16 w-auto text-clay-ink" viewBox="0 0 120 64" fill="none" aria-hidden="true">
                        <rect x="4" y="24" width="112" height="36" rx="6" stroke="currentColor" stroke-width="2"/>
                        <path d="M4 36h112M50 46h20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        <rect class="bob" x="24" y="4" width="40" height="22" rx="3" fill="currentColor" opacity=".18" stroke="currentColor" stroke-width="1.5"/>
                        <circle cx="44" cy="15" r="5" stroke="currentColor" stroke-width="1.5"/>
                    </svg>
                </article>

                <article class="reveal reveal-d1 card-lift rounded-[var(--radius-card)] bg-slate-soft p-7 md:col-span-2">
                    <h3 class="text-xl font-semibold">Laporan harian</h3>
                    <p class="mt-2 leading-relaxed text-ink-2">Omzet, laba kotor, jam tersibuk, dan menu terlaris. Bisa diunduh ke Excel.</p>
                    <div class="mt-5 flex h-16 items-end gap-1.5" aria-hidden="true">
                        @foreach ([30, 45, 38, 62, 80, 70, 55, 92, 74, 48] as $h)
                            <span class="flex-1 rounded-t-md {{ $h > 85 ? 'bg-kunyit' : 'bg-slate-ink/70' }}" style="height: {{ $h }}%"></span>
                        @endforeach
                    </div>
                </article>

                <article class="reveal reveal-d2 card-lift relative overflow-hidden rounded-[var(--radius-card)] bg-night p-7 text-white md:col-span-2 dark:ring-1 dark:ring-white/10">
                    <h3 class="text-xl font-semibold">Aplikasi Android</h3>
                    <p class="mt-2 leading-relaxed text-white/70">Kasir, dapur, dan laporan di HP. Transaksi yang terkirim ulang tidak membuat pesanan dobel.</p>
                    <span class="mt-5 inline-flex items-center gap-2 text-sm text-kunyit"><span class="size-1.5 rounded-full bg-kunyit" aria-hidden="true"></span>Data sama dengan versi web</span>
                </article>
            </div>
        </div>
    </section>

    {{-- ======================================================== PERAN --}}
    <section class="relative overflow-hidden bg-kunyit py-16 text-on-kunyit sm:py-24" aria-labelledby="peran-judul">
        <div class="container-site relative grid gap-10 lg:grid-cols-[1fr_1.4fr] lg:items-center">
            <div class="reveal">
                <h2 id="peran-judul" class="text-3xl font-semibold sm:text-4xl">Setiap orang melihat yang perlu dia lihat.</h2>
                <p class="mt-4 max-w-md text-lg leading-relaxed text-on-kunyit/75">Kasir tidak bisa membatalkan transaksi yang sudah dibayar. Dapur tidak melihat omzet. Pemilik bisa melihat semuanya, dari mana saja.</p>
            </div>
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ([
                    ['Pemilik', 'Laporan, staf, langganan, dan semua pengaturan toko.', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 8a7 7 0 0 1 14 0'],
                    ['Admin toko', 'Menu, stok, promo, dan pembatalan pesanan.', 'M4 6h16M4 12h16M4 18h10'],
                    ['Kasir', 'Terima pesanan, pembayaran, dan buka-tutup shift.', 'M3 7h18v10H3zM3 11h18'],
                    ['Dapur', 'Hanya layar dapur. Ketuk item yang sudah siap.', 'M6 10a6 6 0 0 1 12 0v4l2 3H4l2-3v-4Z'],
                ] as $i => [$role, $desc, $path])
                    <div class="reveal reveal-d{{ $i }} rounded-2xl bg-white/55 p-5 ring-1 ring-black/10">
                        <dt class="flex items-center gap-3 font-semibold">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                            {{ $role }}
                        </dt>
                        <dd class="mt-1.5 text-[15px] leading-relaxed text-on-kunyit/75">{{ $desc }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ========================================================== HARGA --}}
    <section id="harga" class="dot-grid-ink py-20 sm:py-28" aria-labelledby="harga-judul">
        <div class="container-site">
            <div class="reveal max-w-2xl">
                <h2 id="harga-judul" class="text-3xl font-semibold sm:text-4xl">Harga bulanan, tanpa biaya per transaksi.</h2>
                <p class="mt-4 text-lg text-ink-2">Mulai dengan masa coba 14 hari. Ganti paket kapan saja dari menu Langganan.</p>
            </div>

            <div class="mt-12 grid gap-5 lg:grid-cols-3">
                @forelse ($plans as $plan)
                    @php($featured = $plan->is_featured)
                    <article class="reveal reveal-d{{ min($loop->index, 3) }} card-lift relative flex flex-col rounded-[var(--radius-card)] p-7 lg:p-8 {{ $featured ? 'bg-laut-deep text-white shadow-[0_30px_60px_-30px_rgb(8_64_61/0.7)]' : 'bg-surface ring-1 ring-line' }}">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-xl font-semibold">{{ $plan->name }}</h3>
                            @if ($featured)
                                <span class="rounded-full bg-kunyit px-2.5 py-1 text-xs font-semibold text-on-kunyit">Paling sering dipilih</span>
                            @endif
                        </div>
                        <p class="mt-2 {{ $featured ? 'text-white/70' : 'text-ink-2' }}">{{ $plan->tagline }}</p>
                        <p class="mt-6">
                            @if ($plan->is_contact_only)
                                <span class="text-3xl font-semibold">Sesuai kebutuhan</span>
                            @else
                                <span class="tabular text-4xl font-semibold">{{ $rp($plan->price_monthly) }}</span>
                                <span class="{{ $featured ? 'text-white/65' : 'text-ink-2' }}">/bulan</span>
                            @endif
                        </p>
                        <ul class="mt-6 space-y-3 text-[15px]">
                            @foreach ($plan->features ?? [] as $feature)
                                <li class="flex gap-3">
                                    <svg class="mt-0.5 size-5 shrink-0 {{ $featured ? 'text-kunyit' : 'text-laut dark:text-laut-bright' }}" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 10.5 3.2 3L15 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-auto pt-8">
                            @if ($plan->is_contact_only)
                                <a href="{{ $kontak }}" class="btn btn-ghost w-full">Hubungi kami</a>
                            @else
                                <a href="{{ route('signup', ['paket' => $plan->code]) }}" class="btn w-full {{ $featured ? 'btn-kunyit' : 'btn-laut' }}">Coba {{ $plan->name }} 14 hari</a>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="text-ink-2">Paket sedang disiapkan. Hubungi kami untuk informasi harga.</p>
                @endforelse
            </div>
            <p class="mt-6 text-sm text-muted">Harga belum termasuk PPN bila berlaku. Pembayaran langganan lewat transfer atau QRIS, dikonfirmasi tim kami.</p>
        </div>
    </section>

    {{-- ============================================================ FAQ --}}
    <section id="tanya" class="bg-surface py-20 sm:py-28" aria-labelledby="tanya-judul">
        <div class="container-site grid gap-12 lg:grid-cols-[1fr_1.6fr]">
            <div class="reveal">
                <h2 id="tanya-judul" class="text-3xl font-semibold sm:text-4xl">Pertanyaan yang sering masuk</h2>
                <p class="mt-4 text-ink-2">Belum terjawab? <a class="font-medium text-laut underline underline-offset-4 dark:text-laut-bright" href="{{ $kontak }}">Kirim pertanyaan</a>.</p>
            </div>
            <div class="reveal reveal-d1 divide-y divide-line border-y border-line">
                @foreach ($faqs as [$q, $a])
                    <details class="faq group py-5">
                        <summary class="flex items-start justify-between gap-6 text-lg font-medium">
                            {{ $q }}
                            <span class="faq-icon mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-laut-soft text-laut dark:text-laut-bright">
                                <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                            </span>
                        </summary>
                        <p class="mt-3 max-w-2xl leading-relaxed text-ink-2">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============================================================ CTA --}}
    <section class="relative overflow-hidden bg-laut text-white">
        <div class="dot-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="container-site relative grid items-center gap-10 py-16 sm:py-20 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">
            <div class="reveal">
                <h2 class="max-w-xl text-3xl font-semibold sm:text-4xl">Pasang hari ini, pakai untuk pesanan pertama besok pagi.</h2>
                <p class="mt-3 text-white/75">Masukkan menu, undang kasir, buka shift. Itu saja.</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('signup') }}" class="btn btn-kunyit">Daftarkan toko</a>
                    <a href="{{ route('login') }}" class="btn btn-ghost-light">Sudah punya akun</a>
                </div>
            </div>
            <div class="reveal reveal-d1 relative mx-auto w-full max-w-[420px]">
                <x-site.illus.storefront />
                <div class="float-badge bob bob-d1 -left-2 top-[8%] sm:-left-8" aria-hidden="true">
                    <span class="float-badge__icon bg-laut-soft text-laut dark:text-laut-bright">
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><rect x="2.5" y="3" width="11" height="10.5" rx="1.5" stroke="currentColor" stroke-width="1.5"/><path d="M2.5 6.5h11M5.5 1.5v3m5-3v3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
                    </span>
                    <span><span class="block text-[11px] text-muted">Masa coba</span>14 hari dimulai</span>
                </div>
            </div>
        </div>
    </section>
@endsection
