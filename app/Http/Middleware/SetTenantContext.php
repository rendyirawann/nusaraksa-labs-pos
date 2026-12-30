<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menetapkan toko aktif untuk area POS.
 *
 * - User toko: selalu toko miliknya.
 * - Superadmin: toko yang dipilih lewat menu "Operasikan toko" (session web)
 *   atau header X-Tenant-ID (API). Tanpa pilihan, diarahkan ke daftar toko.
 */
class SetTenantContext
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if ($user->tenant_id !== null) {
            $tenant = Tenant::find($user->tenant_id);

            if ($tenant === null) {
                abort(403, 'Toko Anda sudah tidak aktif. Hubungi pengelola platform.');
            }

            $this->context->set($tenant);

            return $next($request);
        }

        $tenantId = $request->expectsJson() || $request->is('api/*')
            ? $request->header('X-Tenant-ID')
            : $request->session()->get('pos_tenant_id');

        $tenant = $tenantId ? Tenant::find((int) $tenantId) : null;

        if ($tenant === null) {
            if ($request->expectsJson() || $request->is('api/*')) {
                abort(409, 'Superadmin perlu memilih toko lewat header X-Tenant-ID.');
            }

            return redirect()->route('platform.tenants.index')
                ->with('warning', 'Pilih toko yang ingin dioperasikan terlebih dahulu.');
        }

        $this->context->set($tenant);

        return $next($request);
    }
}
