@extends('layouts.site')

@section('title', 'Aplikasi kasir cloud untuk kafe, resto, dan toko')
@section('meta_description', 'Nusaraksa Labs POS: kasir di HP, tablet, atau laptop. Pesanan langsung ke dapur, stok bahan berkurang otomatis, shift kasir tercatat, laporan penjualan siap tiap hari. Coba gratis 14 hari.')

@php
    $rp = fn ($v) => 'Rp' . number_format((int) $v, 0, ',', '.');
@endphp

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')

    {{-- ============================================================ HERO --}}
    <section class="relative overflow-hidden bg-laut-deep text-white">
        <div class="dot-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-40 -top-40 size-[520px] rounded-full bg-laut/60 blur-0" aria-hidden="true"></div>

        <div class="container-site relative grid grid-cols-1 items-center gap-14 pb-28 pt-12 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] lg:pb-32 lg:pt-20">
            <div class="rise min-w-0">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1.5 text-sm text-white/85 ring-1 ring-white/15">
                    <span class="size-1.5 rounded-full bg-kunyit" aria-hidden="true"></span>
                    Untuk kafe, resto, bakery, dan toko
                </p>
                <h1 class="mt-6 text-[2.35rem] font-semibold leading-[1.08] sm:text-5xl lg:text-[3.6rem]">
                    Kasir yang tetap tenang waktu kedai lagi ramai.
                </h1>
                <p class="mt-6 max-w-xl text-lg leading-relaxed text-white/75">
                    Catat pesanan dari HP atau tablet, dapur langsung tahu apa yang harus dimasak, dan uang di laci cocok dengan laporan waktu tutup shift.
                </p>
                <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                    <a href="{{ route('signup') }}" class="btn btn-kunyit">Coba gratis 14 hari</a>
                    <a href="#cara-kerja" class="btn btn-ghost-light">Lihat cara kerjanya</a>
                </div>
                <p class="mt-5 text-sm text-white/60">Tanpa kartu kredit. Jalan di browser dan aplikasi Android.</p>
            </div>

            {{-- Mockup produk: layar kasir + struk --}}
            <div class="rise rise-delay relative mx-auto w-full min-w-0 max-w-[520px]" aria-hidden="true">
                <div class="rounded-[22px] bg-paper p-3 text-ink shadow-[0_30px_80px_-20px_rgb(0_0_0/0.45)]">
                    <div class="flex items-center justify-between px-2 pb-3 pt-1">
                        <span class="text-sm font-semibold">Kasir · Kedai Senja</span>
                        <span class="rounded-full bg-laut-soft px-2.5 py-1 text-xs font-medium text-laut-dark">Shift berjalan</span>
                    </div>
                    <div class="grid grid-cols-[minmax(0,1fr)_128px] gap-2 sm:grid-cols-[minmax(0,1fr)_180px] sm:gap-3">
                        <div>
                            <div class="mb-2 flex gap-1.5 overflow-hidden whitespace-nowrap text-xs">
                                <span class="rounded-full bg-laut px-2.5 py-1 font-medium text-white">Kopi</span>
                                <span class="rounded-full bg-white px-2.5 py-1 ring-1 ring-line">Non-kopi</span>
                                <span class="rounded-full bg-white px-2.5 py-1 ring-1 ring-line">Makanan</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ([['Kopi susu', '22.000', 'bg-kunyit-soft text-[#8A5A0B]', 'KS'], ['Cappuccino', '26.000', 'bg-laut-soft text-laut', 'CP'], ['Croissant', '28.000', 'bg-clay text-clay-ink', 'CR'], ['Matcha latte', '28.000', 'bg-sage text-sage-ink', 'ML']] as [$n, $p, $tone, $ini])
                                    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-line">
                                        <div class="{{ $tone }} flex h-12 items-center justify-center text-sm font-semibold sm:h-14">{{ $ini }}</div>
                                        <div class="px-2.5 py-2"><div class="truncate text-[13px] font-medium">{{ $n }}</div><div class="tabular text-xs text-ink-2">Rp{{ $p }}</div></div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex flex-col rounded-xl bg-white p-3 ring-1 ring-line">
                            <div class="text-xs font-semibold">Pesanan baru</div>
                            <div class="mt-2 space-y-1.5 text-[12px]">
                                <div class="flex justify-between"><span>2× Kopi susu</span><span class="tabular">44.000</span></div>
                                <div class="flex justify-between"><span>1× Croissant</span><span class="tabular">28.000</span></div>
                                <div class="flex justify-between text-ink-2"><span>+ Extra shot</span><span class="tabular">6.000</span></div>
                            </div>
                            <div class="mt-auto border-t border-dashed border-line pt-2">
                                <div class="flex justify-between text-[13px] font-semibold"><span>Total</span><span class="tabular">Rp78.000</span></div>
                                <div class="mt-2 rounded-lg bg-laut py-1.5 text-center text-xs font-semibold text-white">Bayar</div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center justify-end gap-3 rounded-xl bg-white px-3 py-2.5 text-xs ring-1 ring-line sm:justify-between sm:pl-52">
                        <span class="hidden text-ink-2 sm:inline">3 pesanan berjalan</span>
                        <span class="flex gap-1.5"><span class="rounded-md bg-kunyit-soft px-1.5 py-0.5 font-medium">M02</span><span class="rounded-md bg-laut-soft px-1.5 py-0.5 font-medium">M05</span><span class="rounded-md bg-clay px-1.5 py-0.5 font-medium">M07</span></span>
                    </div>
                </div>

                {{-- Struk thermal --}}
                <div class="zigzag-bottom absolute -bottom-24 -left-3 w-44 rotate-[-4deg] bg-white px-4 pt-4 font-mono text-[11px] text-ink shadow-[0_18px_40px_-12px_rgb(0_0_0/0.4)] sm:-left-10 sm:w-48">
                    <div class="text-center font-sans text-xs font-semibold">KEDAI SENJA</div>
                    <div class="mt-1 text-center text-[10px] text-ink-2">INV-261230-0027</div>
                    <div class="my-2 border-t border-dashed border-ink/30"></div>
                    <div class="flex justify-between"><span>Antrean</span><span class="font-sans text-base font-bold">#027</span></div>
                    <div class="flex justify-between"><span>QRIS</span><span>Lunas</span></div>
                    <div class="my-2 border-t border-dashed border-ink/30"></div>
                    <div class="flex justify-between pb-2 font-semibold"><span>TOTAL</span><span>78.000</span></div>
                </div>
            </div>
        </div>

        {{-- Tepi bergerigi ke section berikutnya --}}
        <div class="zigzag-top h-4 bg-paper" aria-hidden="true"></div>
    </section>

    {{-- ===================================================== UNTUK SIAPA --}}
    <section class="py-16 sm:py-20" aria-labelledby="untuk-siapa">
        <div class="container-site">
            <h2 id="untuk-siapa" class="max-w-2xl text-2xl font-semibold sm:text-3xl">Dibuat untuk usaha yang melayani pesanan setiap hari.</h2>
            <div class="mt-10 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ([
                    ['Kafe & kedai kopi', 'Tambahan seperti extra shot dan susu oat tercatat rapi.', 'bg-kunyit-soft', 'M7 9h10v5a5 5 0 0 1-10 0V9Zm10 1h1.5a2 2 0 0 1 0 4H17M8 4v2m4-2v2m4-2v2'],
                    ['Restoran', 'Nomor meja, antrean dapur, dan bayar di akhir.', 'bg-laut-soft', 'M5 3v8a2 2 0 0 0 2 2v8M9 3v8M7 3v4m10-4c-1.7 0-3 2-3 5s1.3 4 3 4v9'],
                    ['Bakery', 'Stok produk jadi berkurang setiap terjual.', 'bg-clay', 'M4 13a8 5 0 0 1 16 0v3a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-3Zm4-2v7m4-8v8m4-7v7'],
                    ['Toko & retail', 'Cari barang lewat nama atau SKU dalam hitungan detik.', 'bg-sage', 'M4 8h16l-1 12H5L4 8Zm4 0a4 4 0 0 1 8 0'],
                    ['Food court & booth', 'Satu kasir, satu HP, langsung jalan.', 'bg-slate-soft', 'M4 10h16M6 10V6h12v4m-12 0v10h12V10M10 14h4'],
                ] as [$title, $desc, $tone, $path])
                    <div class="{{ $tone }} rounded-[var(--radius-card)] p-5 {{ $loop->last ? 'col-span-2 sm:col-span-1' : '' }}">
                        <svg class="size-7 text-ink" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $path }}"/></svg>
                        <h3 class="mt-4 font-semibold">{{ $title }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-ink-2">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ======================================================= CARA KERJA --}}
    <section id="cara-kerja" class="bg-ink py-20 text-white sm:py-24" aria-labelledby="cara-kerja-judul">
        <div class="container-site">
            <div class="grid gap-6 lg:grid-cols-[1fr_1.2fr] lg:items-end">
                <h2 id="cara-kerja-judul" class="text-3xl font-semibold sm:text-4xl">Satu alur dari pesanan masuk sampai laci ditutup.</h2>
                <p class="max-w-xl text-lg leading-relaxed text-white/70 lg:justify-self-end">Tidak ada catatan yang dipindah manual. Setiap langkah di kasir langsung terlihat di dapur, stok, dan laporan.</p>
            </div>

            <ol class="mt-14 grid gap-px overflow-hidden rounded-[var(--radius-card)] bg-white/10 ring-1 ring-white/10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Catat pesanan', 'Ketuk menu, pilih tambahan, tulis catatan. Bisa bayar sekarang atau nanti.'],
                    ['Dapur langsung tahu', 'Pesanan muncul di layar dapur. Item yang siap tinggal diketuk.'],
                    ['Terima pembayaran', 'Tunai dengan hitung kembalian, QRIS, transfer, atau kartu.'],
                    ['Tutup shift', 'Sistem menghitung uang yang seharusnya ada. Selisih langsung kelihatan.'],
                ] as $i => [$title, $desc])
                    <li class="bg-ink p-7">
                        <span class="num-outline block text-6xl font-bold text-kunyit" aria-hidden="true">{{ $i + 1 }}</span>
                        <h3 class="mt-5 text-lg font-semibold">{{ $title }}</h3>
                        <p class="mt-2 leading-relaxed text-white/65">{{ $desc }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- ========================================================== FITUR (bento) --}}
    <section id="fitur" class="py-20 sm:py-24" aria-labelledby="fitur-judul">
        <div class="container-site">
            <h2 id="fitur-judul" class="max-w-2xl text-3xl font-semibold sm:text-4xl">Yang biasanya butuh tiga aplikasi, ada di satu tempat.</h2>

            <div class="mt-12 grid gap-4 md:grid-cols-6">
                {{-- Kasir --}}
                <article class="card-lift relative overflow-hidden rounded-[var(--radius-card)] bg-laut p-7 text-white md:col-span-4 md:row-span-2">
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
                            <span class="rounded-lg px-3 py-2 text-center text-sm {{ $on ? 'bg-kunyit font-semibold text-ink' : 'bg-white/10 ring-1 ring-white/15' }}">{{ $label }}</span>
                        @endforeach
                    </div>
                </article>

                <article class="card-lift rounded-[var(--radius-card)] bg-kunyit-soft p-7 md:col-span-2">
                    <h3 class="text-xl font-semibold">Layar dapur</h3>
                    <p class="mt-2 leading-relaxed text-ink-2">Pesanan baru berbunyi, yang menunggu lebih dari 15 menit diberi tanda merah.</p>
                </article>

                <article class="card-lift rounded-[var(--radius-card)] bg-sage p-7 md:col-span-2">
                    <h3 class="text-xl font-semibold">Stok bahan & HPP</h3>
                    <p class="mt-2 leading-relaxed text-ink-2">Atur resep per menu. Setiap terjual, gram kopi dan ml susu berkurang sendiri.</p>
                </article>

                <article class="card-lift rounded-[var(--radius-card)] bg-clay p-7 md:col-span-2">
                    <h3 class="text-xl font-semibold">Shift kasir</h3>
                    <p class="mt-2 leading-relaxed text-ink-2">Modal awal, penjualan tunai, kas kecil, dan selisih tercatat per kasir.</p>
                </article>

                <article class="card-lift rounded-[var(--radius-card)] bg-slate-soft p-7 md:col-span-2">
                    <h3 class="text-xl font-semibold">Laporan harian</h3>
                    <p class="mt-2 leading-relaxed text-ink-2">Omzet, laba kotor, jam tersibuk, dan menu terlaris. Bisa diunduh ke Excel.</p>
                </article>

                <article class="card-lift relative overflow-hidden rounded-[var(--radius-card)] bg-ink p-7 text-white md:col-span-2">
                    <h3 class="text-xl font-semibold">Aplikasi Android</h3>
                    <p class="mt-2 leading-relaxed text-white/70">Kasir, dapur, dan laporan di HP. Transaksi yang terkirim ulang tidak membuat pesanan dobel.</p>
                    <span class="mt-5 inline-flex items-center gap-2 text-sm text-kunyit"><span class="size-1.5 rounded-full bg-kunyit" aria-hidden="true"></span>Data sama dengan versi web</span>
                </article>
            </div>
        </div>
    </section>

    {{-- ======================================================== PERAN --}}
    <section class="bg-kunyit py-16 text-ink sm:py-20" aria-labelledby="peran-judul">
        <div class="container-site grid gap-10 lg:grid-cols-[1fr_1.4fr] lg:items-center">
            <div>
                <h2 id="peran-judul" class="text-3xl font-semibold sm:text-4xl">Setiap orang melihat yang perlu dia lihat.</h2>
                <p class="mt-4 max-w-md text-lg leading-relaxed text-ink/75">Kasir tidak bisa membatalkan transaksi yang sudah dibayar. Dapur tidak melihat omzet. Pemilik bisa melihat semuanya, dari mana saja.</p>
            </div>
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach ([
                    ['Pemilik', 'Laporan, staf, langganan, dan semua pengaturan toko.'],
                    ['Admin toko', 'Menu, stok, promo, dan pembatalan pesanan.'],
                    ['Kasir', 'Terima pesanan, pembayaran, dan buka-tutup shift.'],
                    ['Dapur', 'Hanya layar dapur. Ketuk item yang sudah siap.'],
                ] as [$role, $desc])
                    <div class="rounded-2xl bg-white/55 p-5 ring-1 ring-ink/10">
                        <dt class="font-semibold">{{ $role }}</dt>
                        <dd class="mt-1 text-[15px] leading-relaxed text-ink/75">{{ $desc }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    {{-- ========================================================== HARGA --}}
    <section id="harga" class="dot-grid-ink py-20 sm:py-24" aria-labelledby="harga-judul">
        <div class="container-site">
            <div class="max-w-2xl">
                <h2 id="harga-judul" class="text-3xl font-semibold sm:text-4xl">Harga bulanan, tanpa biaya per transaksi.</h2>
                <p class="mt-4 text-lg text-ink-2">Mulai dengan masa coba 14 hari. Ganti paket kapan saja dari menu Langganan.</p>
            </div>

            <div class="mt-12 grid gap-5 lg:grid-cols-3">
                @forelse ($plans as $plan)
                    @php($featured = $plan->is_featured)
                    <article class="card-lift flex flex-col rounded-[var(--radius-card)] p-7 {{ $featured ? 'bg-laut-deep text-white shadow-[0_30px_60px_-30px_rgb(8_64_61/0.7)]' : 'bg-white ring-1 ring-line' }}">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-xl font-semibold">{{ $plan->name }}</h3>
                            @if ($featured)
                                <span class="rounded-full bg-kunyit px-2.5 py-1 text-xs font-semibold text-ink">Paling sering dipilih</span>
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
                                    <svg class="mt-0.5 size-5 shrink-0 {{ $featured ? 'text-kunyit' : 'text-laut' }}" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m5 10.5 3.2 3L15 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <span>{{ $feature }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-auto pt-8">
                            @if ($plan->is_contact_only)
                                <a href="{{ rtrim(config('seo.organization.url'), '/') }}/kontak" class="btn btn-ghost w-full">Hubungi kami</a>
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
    <section id="tanya" class="bg-white py-20 sm:py-24" aria-labelledby="tanya-judul">
        <div class="container-site grid gap-12 lg:grid-cols-[1fr_1.6fr]">
            <div>
                <h2 id="tanya-judul" class="text-3xl font-semibold sm:text-4xl">Pertanyaan yang sering masuk</h2>
                <p class="mt-4 text-ink-2">Belum terjawab? <a class="font-medium text-laut underline underline-offset-4" href="{{ rtrim(config('seo.organization.url'), '/') }}/kontak">Kirim pertanyaan</a>.</p>
            </div>
            <div class="divide-y divide-line border-y border-line">
                @foreach ($faqs as [$q, $a])
                    <details class="faq group py-5">
                        <summary class="flex items-start justify-between gap-6 text-lg font-medium">
                            {{ $q }}
                            <svg class="faq-icon mt-1 size-5 shrink-0 text-laut" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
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
        <div class="container-site relative flex flex-col items-start gap-8 py-16 sm:py-20 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <h2 class="max-w-xl text-3xl font-semibold sm:text-4xl">Pasang hari ini, pakai untuk pesanan pertama besok pagi.</h2>
                <p class="mt-3 text-white/75">Masukkan menu, undang kasir, buka shift. Itu saja.</p>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('signup') }}" class="btn btn-kunyit">Daftarkan toko</a>
                <a href="{{ route('login') }}" class="btn btn-ghost-light">Sudah punya akun</a>
            </div>
        </div>
    </section>
@endsection
