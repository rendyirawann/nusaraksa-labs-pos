@extends('backend.layout.app')

@section('title', 'Dashboard platform')

@php($rp = fn ($v) => 'Rp' . number_format((int) $v, 0, ',', '.'))

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-6">
        <div>
            <h1 class="fs-2 fw-semibold text-gray-900 mb-1">Platform {{ $brand['name'] }}</h1>
            <p class="text-muted fs-6 mb-0">{{ now()->translatedFormat('l, d F Y') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if (Route::has('platform.tenants.index'))
                <a href="{{ route('platform.tenants.index') }}" class="btn btn-primary"><i class="ki-outline ki-shop fs-3"></i>Kelola toko</a>
            @endif
            <a href="{{ route('dashboard.activity') }}" class="btn btn-light">Aktivitas sistem</a>
        </div>
    </div>

    <div class="row g-4 mb-6">
        <div class="col-6 col-xl-3"><div class="pos-stat">
            <div class="pos-stat__label">Toko aktif</div>
            <div class="pos-stat__value">{{ $counts['active'] }}</div>
            <div class="pos-stat__hint">{{ $counts['trial'] }} masa coba &middot; {{ $counts['expired'] }} nonaktif</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="pos-stat">
            <div class="pos-stat__label">Pendapatan bulanan (MRR)</div>
            <div class="pos-stat__value">{{ $rp($mrr) }}</div>
            <div class="pos-stat__hint">dari langganan aktif</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="pos-stat">
            <div class="pos-stat__label">Transaksi semua toko hari ini</div>
            <div class="pos-stat__value">{{ $rp($gmvToday) }}</div>
            <div class="pos-stat__hint">{{ $ordersToday }} pesanan lunas</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="pos-stat">
            <div class="pos-stat__label">Toko baru 30 hari</div>
            <div class="pos-stat__value">{{ $counts['new30'] }}</div>
            <div class="pos-stat__hint">total {{ $counts['total'] }} toko</div>
        </div></div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="card-title fs-4 fw-semibold">Menunggu persetujuan</h2>
                    @if (Route::has('platform.subscriptions.index'))
                        <div class="card-toolbar"><a href="{{ route('platform.subscriptions.index') }}" class="btn btn-sm btn-light">Buka</a></div>
                    @endif
                </div>
                <div class="card-body pt-0">
                    @forelse ($pending as $sub)
                        <div class="d-flex justify-content-between gap-3 py-2 {{ ! $loop->last ? 'border-bottom border-gray-200' : '' }}">
                            <div class="min-w-0">
                                <div class="fw-semibold text-gray-800 text-truncate">{{ $sub->tenant?->name }}</div>
                                <div class="text-muted fs-7">{{ $sub->plan?->name }} &middot; {{ $sub->period_months }} bulan</div>
                            </div>
                            <span class="fw-semibold pos-money">{{ $rp($sub->amount) }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Tidak ada pengajuan baru.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-5"><h2 class="card-title fs-4 fw-semibold">Berakhir dalam 7 hari</h2></div>
                <div class="card-body pt-0">
                    @forelse ($expiring as $t)
                        <div class="d-flex justify-content-between gap-3 py-2 {{ ! $loop->last ? 'border-bottom border-gray-200' : '' }}">
                            <div class="min-w-0">
                                <div class="fw-semibold text-gray-800 text-truncate">{{ $t->name }}</div>
                                <div class="text-muted fs-7">{{ $t->status->label() }} &middot; {{ $t->plan?->name ?? 'Tanpa paket' }}</div>
                            </div>
                            <span class="text-warning fs-7 text-nowrap">{{ $t->accessEndsAt()?->translatedFormat('d M') }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Tidak ada toko yang segera berakhir.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-5"><h2 class="card-title fs-4 fw-semibold">Toko terbaru</h2></div>
                <div class="card-body pt-0">
                    @forelse ($latestTenants as $t)
                        <div class="d-flex justify-content-between gap-3 py-2 {{ ! $loop->last ? 'border-bottom border-gray-200' : '' }}">
                            <div class="min-w-0">
                                <div class="fw-semibold text-gray-800 text-truncate">{{ $t->name }}</div>
                                <div class="text-muted fs-7">{{ $t->code }} &middot; {{ $t->city ?: 'Kota belum diisi' }}</div>
                            </div>
                            <span class="badge badge-light fs-8">{{ $t->status->label() }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada toko.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
