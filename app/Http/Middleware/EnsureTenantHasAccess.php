<?php

namespace App\Http\Middleware;

use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menahan akses fitur operasional bila masa coba/langganan toko habis.
 * Halaman langganan tetap bisa dibuka agar pemilik dapat memperpanjang.
 */
class EnsureTenantHasAccess
{
    public function __construct(private readonly TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $this->context->tenant();

        if ($tenant === null || $tenant->hasAccess() || $request->user()?->isSuperadmin()) {
            return $next($request);
        }

        $message = 'Masa aktif toko sudah berakhir. Perpanjang langganan untuk melanjutkan.';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['status' => 'error', 'message' => $message], 402);
        }

        return redirect()->route('store.billing.index')->with('warning', $message);
    }
}
