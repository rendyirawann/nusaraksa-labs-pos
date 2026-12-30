{{-- Pita konteks: toko yang dioperasikan Superadmin, atau masa aktif toko yang hampir/sudah habis. --}}
@auth
    @php
        $ctxUser = auth()->user();
        $ctxTenant = $ctxUser->isSuperadmin()
            ? (session('pos_tenant_id') ? \App\Models\Tenant::find(session('pos_tenant_id')) : null)
            : $ctxUser->tenant;
    @endphp

    @if ($ctxUser->isSuperadmin() && $ctxTenant)
        <div class="pos-context-bar" role="status">
            <span class="pos-dot" aria-hidden="true"></span>
            <span>Anda sedang mengoperasikan <strong>{{ $ctxTenant->name }}</strong> ({{ $ctxTenant->code }}).</span>
            @if (Route::has('platform.tenants.leave'))
                <form method="POST" action="{{ route('platform.tenants.leave') }}" class="ms-auto">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-light">Kembali ke platform</button>
                </form>
            @endif
        </div>
    @elseif (! $ctxUser->isSuperadmin() && $ctxTenant)
        @php($daysLeft = $ctxTenant->daysLeft())
        @if (! $ctxTenant->hasAccess())
            <div class="pos-context-bar pos-context-bar--warn" role="alert">
                <span class="pos-dot" aria-hidden="true"></span>
                <span>Masa aktif {{ $ctxTenant->name }} sudah berakhir. Kasir dan laporan dikunci sampai langganan diperpanjang.</span>
                @if (Route::has('pos.billing.index') && $ctxUser->can('view_billing'))
                    <a href="{{ route('pos.billing.index') }}" class="btn btn-sm btn-primary ms-auto">Perpanjang</a>
                @endif
            </div>
        @elseif ($daysLeft !== null && $daysLeft <= 7)
            <div class="pos-context-bar pos-context-bar--warn" role="status">
                <span class="pos-dot" aria-hidden="true"></span>
                <span>
                    {{ $ctxTenant->status === \App\Enums\TenantStatus::Trial ? 'Masa coba' : 'Langganan' }}
                    {{ $ctxTenant->name }} berakhir {{ $daysLeft === 0 ? 'hari ini' : "dalam {$daysLeft} hari" }}.
                </span>
                @if (Route::has('pos.billing.index') && $ctxUser->can('view_billing'))
                    <a href="{{ route('pos.billing.index') }}" class="btn btn-sm btn-light ms-auto">Lihat paket</a>
                @endif
            </div>
        @endif
    @endif
@endauth
