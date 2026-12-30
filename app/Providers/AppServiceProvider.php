<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Setting;
use App\Support\Brand;
use App\Support\Tenancy\TenantContext;
use App\View\Composers\NotificationComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Resolved once per request (and reset between Octane requests).
        $this->app->scoped(Brand::KEY, fn () => Brand::compute());

        // Toko aktif per request; dipakai TenantScope di semua model operasional.
        $this->app->scoped(TenantContext::class);
    }

    /**
     * Percayai reverse proxy hanya bila TRUSTED_PROXIES diisi. Memercayai "*"
     * tanpa proxy membuat klien bisa memalsukan IP lewat X-Forwarded-For dan
     * mengakali rate limiter.
     */
    private function configureProxies(): void
    {
        $proxies = trim((string) config('security.trusted_proxies'));

        if ($proxies === '') {
            return;
        }

        TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
    }

    public function boot(): void
    {
        $this->configureUrls();
        $this->configureProxies();
        $this->configureAuthorization();
        $this->configurePasswordPolicy();
        $this->configureRateLimiting();
        $this->shareBranding();

        // Catat N+1 (lazy loading) di luar production tanpa mematahkan halaman lama.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation): void {
            Log::warning('Lazy loading '.$model::class."::{$relation}");
        });
    }

    /** Force canonical absolute URLs behind TLS in production. */
    private function configureUrls(): void
    {
        if (config('app.env') === 'production') {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme('https');
        }
    }

    private function configureAuthorization(): void
    {
        // Superadmin implicitly holds every permission.
        Gate::before(function ($user, $ability) {
            return $user->hasRole(Role::Superadmin->value) ? true : null;
        });
    }

    /** One password policy for registration, reset and change-password. */
    private function configurePasswordPolicy(): void
    {
        Password::defaults(function () {
            $rule = Password::min(8)->letters()->numbers();

            return $this->app->isProduction()
                ? $rule->mixedCase()->uncompromised()
                : $rule;
        });
    }

    /**
     * Limiter bernama untuk web.php, auth.php, dan api.php.
     *
     * Kunci selalu "nama route|user id" (atau IP untuk tamu), sehingga kuota
     * dihitung per route: membuka dashboard tidak mengurangi kuota kasir, dan
     * beberapa kasir di belakang satu NAT tidak saling memblokir. File statis
     * dilayani web server/Vite dan tidak pernah melewati limiter.
     */
    private function configureRateLimiting(): void
    {
        $limits = config('security.rate_limits');

        $key = static fn (Request $request): string => ($request->route()?->getName() ?? $request->path())
            .'|'.($request->user()?->getAuthIdentifier() ?: $request->ip());

        foreach (['web', 'public', 'poll', 'write', 'api'] as $name) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($limits[$name])->by($key($request)));
        }

        // Form publik: ketat per IP agar bot tidak membanjiri pendaftaran/kontak.
        RateLimiter::for('form', fn (Request $request) => Limit::perMinute($limits['form'])
            ->by($key($request)));

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute($limits['login'])
                ->by(strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute($limits['login'] * 4)->by('login|'.$request->ip()),
        ]);

        RateLimiter::for('password', fn (Request $request) => Limit::perMinute($limits['password'])
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
    }

    /** Expose settings + resolved brand identity to every view. */
    private function shareBranding(): void
    {
        View::composer('*', function ($view) {
            $view->with('brand', Brand::all());

            // Kept for backwards compatibility with existing templates.
            $view->with('appSettings', $this->legacySettings());
        });

        View::composer('backend.layout.navbar', NotificationComposer::class);
    }

    /** @return array<string,string> */
    private function legacySettings(): array
    {
        try {
            return Setting::allCached();
        } catch (\Throwable) {
            return [];
        }
    }
}
