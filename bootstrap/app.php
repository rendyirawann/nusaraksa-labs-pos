<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'forbid-banned-user' => \Cog\Laravel\Ban\Http\Middleware\ForbidBannedUser::class,
            'tenant' => \App\Http\Middleware\SetTenantContext::class,
            'subscribed' => \App\Http\Middleware\EnsureTenantHasAccess::class,
            'module' => \App\Http\Middleware\EnsureTenantHasModule::class,
            'spam' => \App\Http\Middleware\ProtectAgainstSpam::class,
        ]);

        // Runs on every request, including assets served through PHP:
        // header hardening first, then the URL-signature guard.
        $middleware->prepend([
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\BlockSuspiciousRequests::class,
        ]);

        // Tidak ada throttle global di sini. Setiap kelompok route memasang
        // limiter-nya sendiri (lihat AppServiceProvider::configureRateLimiting)
        // dengan kunci "nama route + user/IP", supaya satu jaringan kantor
        // tidak saling memblokir dan file statis tidak pernah ikut dibatasi.
        $middleware->web(append: [
            // Invalidates other sessions when the password changes and powers
            // "logout other devices".
            \Illuminate\Session\Middleware\AuthenticateSession::class,
            \App\Http\Middleware\SanitizeInput::class,
            \App\Http\Middleware\CheckMaintenanceMode::class,
        ]);

        $middleware->api(prepend: [
            \App\Http\Middleware\SanitizeInput::class,
        ]);

        // CSRF applies to every stateful route. Add a path here only for an
        // endpoint that authenticates by signature instead (e.g. a webhook).
        $middleware->validateCsrfTokens(except: []);

        // Only trust a reverse proxy when one is actually configured —
        // trusting "*" without a proxy would let a client spoof its own IP
        // through X-Forwarded-For and defeat the rate limiter.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : explode(',', $proxies));
        }

        // Toko aktif harus sudah ditetapkan sebelum route model binding, supaya
        // {order}/{product} selalu dicari di dalam toko yang benar.
        $middleware->prependToPriorityList(
            before: \Illuminate\Routing\Middleware\SubstituteBindings::class,
            prepend: \App\Http\Middleware\SetTenantContext::class,
        );

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $wantsJson = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        // Form login/registrasi yang salah bukan insiden; jangan penuhi log.
        $exceptions->dontReport([]);

        // Kirim JSON yang konsisten untuk API & AJAX: {status, message, errors?}.
        // Tidak pernah membawa stack trace atau SQL, apa pun nilai APP_DEBUG.
        $exceptions->render(function (ValidationException $e, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Data yang dikirim belum valid.',
                'errors' => $e->errors(),
            ], $e->status);
        });

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Sesi halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.',
            ], 419);
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($wantsJson) {
            $retry = (int) ($e->getHeaders()['Retry-After'] ?? 60);
            $message = "Terlalu banyak permintaan. Coba lagi dalam {$retry} detik.";

            if ($wantsJson($request)) {
                return response()->json(['status' => 'error', 'message' => $message], 429, $e->getHeaders());
            }

            return response()->view('errors.429', ['retryAfter' => $retry, 'message' => $message], 429, $e->getHeaders());
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
            }

            if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                return response()->json(['status' => 'error', 'message' => 'Anda tidak punya akses untuk tindakan ini.'], 403);
            }

            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);
            }

            if ($e instanceof HttpExceptionInterface) {
                $status = $e->getStatusCode();
                $message = $e->getMessage() !== '' ? $e->getMessage() : match ($status) {
                    403 => 'Anda tidak punya akses untuk tindakan ini.',
                    404 => 'Alamat tidak ditemukan.',
                    405 => 'Metode request tidak didukung.',
                    default => 'Permintaan tidak dapat diproses.',
                };

                return response()->json(['status' => 'error', 'message' => $message], $status, $e->getHeaders());
            }

            if (config('app.debug')) {
                return null;
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan di server. Coba lagi beberapa saat lagi.',
            ], 500);
        });
    })->create();
