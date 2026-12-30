<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    @include('partials.theme-boot')

    <script>
        // Click-jacking backstop for browsers that ignore X-Frame-Options.
        if (window.top !== window.self) {
            window.top.location.replace(window.self.location.href);
        }
    </script>

    @include('partials.meta')

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family={{ str_replace(' ', '+', $brand['font']) }}:wght@300;400;500;600;700;800&display=swap" />

    <link href="{{ asset('assets/plugins/global/plugins.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/style.bundle.css') }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/app-auth.css') }}?v={{ filemtime(public_path('assets/css/app-auth.css')) }}" rel="stylesheet" type="text/css" />
    <link href="{{ asset('assets/css/pos-auth.css') }}?v={{ filemtime(public_path('assets/css/pos-auth.css')) }}" rel="stylesheet" type="text/css" />

    <style>
        :root {
            --bs-font-sans-serif: '{{ $brand['font'] }}', system-ui, sans-serif;
        }

        body,
        .auth-card,
        .auth-story {
            font-family: '{{ $brand['font'] }}', system-ui, -apple-system, 'Segoe UI', sans-serif;
        }
    </style>

    @stack('stylesheets')
</head>

<body class="auth-body">

    <div class="auth-shell">

        <!--begin::Story panel-->
        <section class="auth-story">
            <a href="{{ url('/') }}" class="auth-story__brand text-decoration-none">
                <img src="{{ $brand['logo_url'] }}" alt="" class="auth-story__logo" width="52" height="52" />
                <span>
                    <span class="auth-story__name d-block">{{ $brand['name'] }}</span>
                    <span class="auth-story__tagline">{{ $brand['tagline'] }}</span>
                </span>
            </a>

            <div>
                <h1 class="auth-story__headline">Buka shift, terima pesanan, tutup laci dengan tenang.</h1>
                <p class="auth-story__lead">Kasir, dapur, stok, dan laporan toko Anda dalam satu akun.</p>

                <ul class="auth-story__points">
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                        Pesanan langsung muncul di layar dapur
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                        Stok bahan berkurang otomatis sesuai resep
                    </li>
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>
                        Selisih kas per shift langsung kelihatan
                    </li>
                </ul>

                <div class="auth-story__stats" aria-hidden="true">
                    <div><b>Tunai</b><span>hitung kembalian</span></div>
                    <div><b>QRIS</b><span>dan transfer</span></div>
                    <div><b>58/80 mm</b><span>struk thermal</span></div>
                </div>
            </div>

            <p class="auth-story__foot mb-0">
                &copy; {{ now()->year }} {{ $brand['owner'] }} &middot; {{ $brand['name'] }}
            </p>
        </section>
        <!--end::Story panel-->

        <!--begin::Form panel-->
        <main class="auth-panel">
            @yield('content')
        </main>
        <!--end::Form panel-->
    </div>

    <!--begin::Sign-in progress overlay-->
    <div id="auth-progress" role="status" aria-live="polite" aria-hidden="true">
        <div class="auth-progress__ring" aria-hidden="true"></div>
        <p class="auth-progress__step" data-progress-step>Memverifikasi kredensial</p>
        <div class="auth-progress__dots" data-progress-dots aria-hidden="true">
            <i></i><i></i><i></i>
        </div>
    </div>
    <!--end::Sign-in progress overlay-->

    <script src="{{ asset('assets/plugins/global/plugins.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/scripts.bundle.js') }}"></script>
    <script src="{{ asset('assets/js/app-auth.js') }}"></script>
    @stack('scripts')

    @include('partials._rt')
</body>

</html>
