{{--
    Layout halaman error mandiri: CSS inline, logo SVG inline, tanpa @vite,
    tanpa query database, tanpa sesi. Tetap tampil walau build aset, database,
    atau cache sedang bermasalah.

    Section: title, code, heading, message, (opsional) action.
--}}
@php
    $appName = config('app.name', 'Nusaraksa Labs POS');
    $home = url('/');
    $previous = url()->previous();
    $back = $previous !== url()->current() ? $previous : $home;
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="theme-color" content="#08403D" />
    <title>@yield('title') | {{ $appName }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any" />
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}" />
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html {
            -webkit-text-size-adjust: 100%;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            background: #F7F5F1;
            color: #1C1B19;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            font-size: 16px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        main {
            flex: 1;
            display: flex;
            align-items: center;
            padding: 48px 20px;
        }

        .wrap {
            width: 100%;
            max-width: 560px;
            margin: 0 auto;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            color: #1C1B19;
            text-decoration: none;
            font-weight: 600;
            font-size: 17px;
            min-height: 44px;
        }

        .brand svg {
            width: 36px;
            height: 36px;
            flex-shrink: 0;
        }

        .code {
            margin: 40px 0 0;
            color: #57534E;
            font-size: 15px;
            font-variant-numeric: tabular-nums;
        }

        h1 {
            margin: 8px 0 0;
            font-size: 32px;
            line-height: 1.15;
            font-weight: 500;
            letter-spacing: -0.02em;
            text-wrap: balance;
        }

        p.msg {
            margin: 16px 0 0;
            color: #57534E;
            font-size: 17px;
            max-width: 32rem;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 32px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 0 20px;
            border-radius: 10px;
            font: inherit;
            font-size: 15px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            border: 0;
            transition: background-color 150ms cubic-bezier(.22, 1, .36, 1);
        }

        .btn-primary {
            background: #08403D;
            color: #fff;
        }

        .btn-primary:hover {
            background: #1C4543;
        }

        .btn-secondary {
            background: #FDFCFA;
            color: #1C1B19;
            box-shadow: inset 0 0 0 1px rgba(28, 27, 25, .14);
        }

        .btn-secondary:hover {
            background: #EFEBE4;
        }

        a:focus-visible,
        button:focus-visible {
            outline: 2px solid #0E6B66;
            outline-offset: 2px;
        }

        footer {
            padding: 24px 20px;
            border-top: 1px solid rgba(28, 27, 25, .08);
            color: #57534E;
            font-size: 14px;
            text-align: center;
        }

        @media (min-width: 768px) {
            h1 {
                font-size: 40px;
            }
        }

        ::selection {
            background: rgba(14, 107, 102, .18);
        }
    </style>
</head>

<body>
    <main>
        <div class="wrap">
            <a href="{{ $home }}" class="brand" aria-label="{{ $appName }}, ke beranda">
                <svg viewBox="0 0 512 512" aria-hidden="true" focusable="false">
                    <rect width="512" height="512" rx="116" fill="#0E6B66"/><path d="M178 104H334Q356 104 356 126V400L331 380L306 400L281 380L256 400L231 380L206 400L181 380L156 400V126Q156 104 178 104Z" fill="#FFFFFF"/><rect x="192" y="150" width="128" height="22" rx="11" fill="#0E6B66" fill-opacity=".9"/><rect x="192" y="196" width="88" height="22" rx="11" fill="#0E6B66" fill-opacity=".45"/><rect x="192" y="242" width="104" height="22" rx="11" fill="#0E6B66" fill-opacity=".45"/><rect x="192" y="306" width="72" height="26" rx="13" fill="#0E6B66"/><circle cx="303" cy="319" r="19" fill="#E3A72F"/>
                </svg>
                <span>{{ $appName }}</span>
            </a>

            <p class="code">Kode @yield('code')</p>
            <h1>@yield('heading')</h1>
            <p class="msg">@yield('message')</p>

            <div class="actions">
                @hasSection('action')
                    @yield('action')
                @else
                    <a href="{{ $home }}" class="btn btn-primary">Ke beranda</a>
                @endif
                <a href="{{ $back }}" class="btn btn-secondary" onclick="if (history.length > 1) { history.back(); return false; }">Kembali</a>
            </div>
        </div>
    </main>

    <footer>&copy; {{ now()->year }} {{ config('app.name', 'Nusaraksa Labs POS') }} &middot; Nusaraksa Labs</footer>
</body>

</html>
