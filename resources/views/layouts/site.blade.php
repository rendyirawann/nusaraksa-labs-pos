<!DOCTYPE html>
<html lang="id" class="scroll-pt-20">

<head>
    @include('partials.seo')

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" />

    @vite(['resources/css/app.css', 'resources/js/site.js'])
</head>

<body class="min-h-dvh font-sans">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-2">Lompat ke konten</a>

    <header class="@yield('header_class', 'bg-laut-deep text-white') relative z-30">
        <div class="container-site flex h-[72px] items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3" aria-label="{{ config('app.name') }}, ke beranda">
                <img src="{{ asset('logo-icon.svg') }}" alt="" width="36" height="36" class="size-9 rounded-[10px]">
                <span class="text-[17px] font-semibold tracking-tight">Nusaraksa <span class="font-medium opacity-70">POS</span></span>
            </a>

            <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                <a href="{{ route('home') }}#fitur" class="rounded-lg px-3 py-2 text-[15px] opacity-85 hover:opacity-100">Fitur</a>
                <a href="{{ route('home') }}#cara-kerja" class="rounded-lg px-3 py-2 text-[15px] opacity-85 hover:opacity-100">Cara kerja</a>
                <a href="{{ route('home') }}#harga" class="rounded-lg px-3 py-2 text-[15px] opacity-85 hover:opacity-100">Harga</a>
                <a href="{{ route('home') }}#tanya" class="rounded-lg px-3 py-2 text-[15px] opacity-85 hover:opacity-100">Tanya jawab</a>
            </nav>

            <div class="hidden items-center gap-2 md:flex">
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 text-[15px] font-medium opacity-90 hover:opacity-100">Masuk</a>
                <a href="{{ route('signup') }}" class="btn btn-kunyit !py-2.5">Coba 14 hari</a>
            </div>

            <button type="button" class="inline-flex size-11 items-center justify-center rounded-xl ring-1 ring-current/20 md:hidden" data-nav-toggle aria-expanded="false" aria-controls="menu-hp" aria-label="Buka menu">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M3 6h14M3 10h14M3 14h14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
            </button>
        </div>

        <div id="menu-hp" class="hidden border-t border-current/10 md:hidden" data-nav-menu>
            <nav class="container-site flex flex-col gap-1 py-4" aria-label="Navigasi HP">
                <a href="{{ route('home') }}#fitur" class="rounded-lg px-2 py-3">Fitur</a>
                <a href="{{ route('home') }}#cara-kerja" class="rounded-lg px-2 py-3">Cara kerja</a>
                <a href="{{ route('home') }}#harga" class="rounded-lg px-2 py-3">Harga</a>
                <a href="{{ route('home') }}#tanya" class="rounded-lg px-2 py-3">Tanya jawab</a>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    <a href="{{ route('login') }}" class="btn btn-ghost-light">Masuk</a>
                    <a href="{{ route('signup') }}" class="btn btn-kunyit">Coba 14 hari</a>
                </div>
            </nav>
        </div>
    </header>

    <main id="konten">
        @yield('content')
    </main>

    <footer class="bg-ink text-white/80">
        <div class="container-site grid gap-10 py-14 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div class="max-w-sm">
                <a href="{{ route('home') }}" class="flex items-center gap-3 text-white">
                    <img src="{{ asset('logo-icon.svg') }}" alt="" width="36" height="36" class="size-9 rounded-[10px]">
                    <span class="text-[17px] font-semibold">Nusaraksa POS</span>
                </a>
                <p class="mt-4 text-[15px] leading-relaxed text-white/65">{{ config('app.description') }}</p>
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Produk</h2>
                <ul class="mt-4 space-y-2.5 text-[15px]">
                    <li><a href="{{ route('home') }}#fitur" class="hover:text-white">Fitur</a></li>
                    <li><a href="{{ route('home') }}#harga" class="hover:text-white">Harga</a></li>
                    <li><a href="{{ url('/api/documentation') }}" class="hover:text-white">Dokumentasi API</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Akun</h2>
                <ul class="mt-4 space-y-2.5 text-[15px]">
                    <li><a href="{{ route('signup') }}" class="hover:text-white">Daftar toko</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-white">Masuk</a></li>
                </ul>
            </div>
            <div>
                <h2 class="text-sm font-semibold text-white">Perusahaan</h2>
                <ul class="mt-4 space-y-2.5 text-[15px]">
                    <li><a href="{{ config('seo.organization.url') }}" class="hover:text-white" rel="noopener">Nusaraksa Labs</a></li>
                    <li><a href="{{ rtrim(config('seo.organization.url'), '/') }}/kontak" class="hover:text-white" rel="noopener">Kontak</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="container-site flex flex-col gap-2 py-6 text-sm text-white/55 sm:flex-row sm:items-center sm:justify-between">
                <p>&copy; {{ now()->year }} {{ config('app.name') }}</p>
                <p class="flex items-center gap-2"><span class="inline-block size-1.5 rounded-full bg-kunyit" aria-hidden="true"></span>Dibuat di Indonesia oleh Nusaraksa Labs</p>
            </div>
        </div>
    </footer>

    @include('partials._rt')
</body>

</html>
