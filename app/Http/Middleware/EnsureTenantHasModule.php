<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi route ke modul yang termasuk paket toko. Contoh: `module:inventory`.
 */
class EnsureTenantHasModule
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        $tenant = $this->context->tenant();

        if ($tenant === null || $tenant->hasModule($module)) {
            return $next($request);
        }

        abort(403, 'Fitur ini tidak termasuk paket langganan toko Anda. Lihat menu Langganan untuk upgrade.');
    }
}
