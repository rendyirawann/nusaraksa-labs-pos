<?php

return [

    /*
    | Proxy tepercaya. Kosongkan bila aplikasi tidak berada di belakang reverse
    | proxy. Isi daftar IP dipisah koma, atau "*" bila proxy satu-satunya jalan
    | masuk (mis. Cloudflare Tunnel / load balancer).
    */
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    /*
    |--------------------------------------------------------------------------
    | Content Security Policy
    |--------------------------------------------------------------------------
    |
    | The shipped policy is deliberately permissive: the Metronic theme relies
    | on inline scripts/styles and a few CDN plugins. It still blocks framing,
    | plugin objects and cross-origin form posts. Set SECURITY_CSP_ENABLED=false
    | if a third-party integration needs to be unblocked temporarily, or use
    | report-only mode while tightening `extra_hosts`.
    |
    */

    'csp' => [
        'enabled' => env('SECURITY_CSP_ENABLED', true),
        'report_only' => env('SECURITY_CSP_REPORT_ONLY', false),
        'upgrade_insecure' => env('SECURITY_CSP_UPGRADE_INSECURE', false),

        // Extra origins appended to script-src / style-src / connect-src.
        // e.g. SECURITY_CSP_EXTRA_HOSTS="https://maps.googleapis.com https://tiles.example.com"
        'extra_hosts' => array_filter(explode(' ', (string) env('SECURITY_CSP_EXTRA_HOSTS', ''))),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Strict Transport Security
    |--------------------------------------------------------------------------
    |
    | Only sent over HTTPS. Keep this off until the production certificate is
    | confirmed working — the header is sticky in browsers for a full year.
    |
    */

    'hsts' => env('SECURITY_HSTS', false),

    /*
    |--------------------------------------------------------------------------
    | Suspicious Request Blocking
    |--------------------------------------------------------------------------
    |
    | Rejects URLs carrying unmistakable SQLi / traversal / XSS signatures.
    | Form bodies are never inspected, so normal content is unaffected.
    |
    */

    'block_suspicious' => env('SECURITY_BLOCK_SUSPICIOUS', true),

    /*
    |--------------------------------------------------------------------------
    | Rate Limits (requests per minute)
    |--------------------------------------------------------------------------
    */

    'rate_limits' => [
        // Semua limiter dihitung PER ROUTE (nama route + user id, atau IP untuk
        // tamu). Jadi membuka banyak halaman tidak menghabiskan satu kuota
        // bersama, dan satu jaringan kantor tidak saling memblokir.

        // Halaman web biasa (GET) per route.
        'web' => (int) env('RATE_LIMIT_WEB', 600),

        // Halaman publik (landing, sitemap, robots) per route per IP.
        'public' => (int) env('RATE_LIMIT_PUBLIC', 240),

        // Polling layar dapur / pesanan berjalan dan pencarian dropdown.
        'poll' => (int) env('RATE_LIMIT_POLL', 240),

        // Form publik yang mengirim data (kontak, registrasi toko).
        'form' => (int) env('RATE_LIMIT_FORM', 10),

        // Login attempts per IP+username, on top of the per-account lockout.
        'login' => (int) env('RATE_LIMIT_LOGIN', 5),

        // Password reset / verification e-mail sending.
        'password' => (int) env('RATE_LIMIT_PASSWORD', 5),

        // Write operations (POST/PUT/PATCH/DELETE) per authenticated user.
        'write' => (int) env('RATE_LIMIT_WRITE', 120),

        // JSON API surface.
        'api' => (int) env('RATE_LIMIT_API', 120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Anti-spam form publik
    |--------------------------------------------------------------------------
    | Honeypot (field tersembunyi yang tidak boleh diisi) + time-trap (form
    | yang terkirim lebih cepat dari min_seconds dianggap bot). Turnstile
    | opsional: aktif hanya bila TURNSTILE_ENABLED=true dan key terisi.
    */
    "spam" => [
        "honeypot_field" => "website_url",
        "timestamp_field" => "_form_started",
        "min_seconds" => (int) env("SPAM_MIN_SECONDS", 2),
        "max_minutes" => (int) env("SPAM_MAX_MINUTES", 120),
    ],

    "turnstile" => [
        "enabled" => (bool) env("TURNSTILE_ENABLED", false),
        "site_key" => env("TURNSTILE_SITE_KEY"),
        "secret_key" => env("TURNSTILE_SECRET_KEY"),
    ],

];
