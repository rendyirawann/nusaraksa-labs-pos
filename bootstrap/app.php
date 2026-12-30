<?php

use App\Http\Middleware\BlockSuspiciousRequests;
use App\Http\Middleware\CheckMaintenanceMode;
use App\Http\Middleware\EnsureTenantHasAccess;
use App\Http\Middleware\EnsureTenantHasModule;
use App\Http\Middleware\ProtectAgainstSpam;
use App\Http\Middleware\SanitizeInput;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetTenantContext;
use Cog\Laravel\Ban\Http\Middleware\ForbidBannedUser;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'forbid-banned-user' => ForbidBannedUser::class,
            'tenant' => SetTenantContext::class,
            'subscribed' => EnsureTenantHasAccess::class,
            'module' => EnsureTenantHasModule::class,
            'spam' => ProtectAgainstSpam::class,
        ]);

        // Runs on every request, including assets served through PHP:
        // header hardening first, then the URL-signature guard.
        $middleware->prepend([
            SecurityHeaders::class,
            BlockSuspiciousRequests::class,
        ]);

        // Tidak ada throttle global di sini. Setiap kelompok route memasang
        // limiter-nya sendiri (lihat AppServiceProvider::configureRateLimiting)
        // dengan kunci "nama route + user/IP", supaya satu jaringan kantor
        // tidak saling memblokir dan file statis tidak pernah ikut dibatasi.
        $middleware->web(append: [
            // Invalidates other sessions when the password changes and powers
            // "logout other devices".
            AuthenticateSession::class,
            SanitizeInput::class,
            CheckMaintenanceMode::class,
        ]);

        $middleware->api(prepend: [
            SanitizeInput::class,
        ]);

        // CSRF applies to every stateful route. Add a path here only for an
        // endpoint that authenticates by signature instead (e.g. a webhook).
        $middleware->validateCsrfTokens(except: []);

        // Proxy tepercaya (TRUSTED_PROXIES) diatur di AppServiceProvider::configureProxies()
        // lewat config('security.trusted_proxies'), agar tetap terbaca saat config di-cache.

        // Toko aktif harus sudah ditetapkan sebelum route model binding, supaya
        // {order}/{product} selalu dicari di dalam toko yang benar.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: SetTenantContext::class,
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

            if ($e instanceof AuthenticationException) {
                return response()->json(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.'], 401);
            }

            if ($e instanceof AuthorizationException) {
                return response()->json(['status' => 'error', 'message' => 'Anda tidak punya akses untuk tindakan ini.'], 403);
            }

            if ($e instanceof ModelNotFoundException) {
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
