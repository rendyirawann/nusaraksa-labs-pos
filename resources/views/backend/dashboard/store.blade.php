@extends('backend.layout.app')

@section('title', 'Dashboard toko')

@php
    $rp = fn ($v) => 'Rp' . number_format((int) $v, 0, ',', '.');
    $delta = function (int $now, int $before) {
        if ($before === 0) {
            return null;
        }
        return (int) round(($now - $before) * 100 / $before);
    };
    $revDelta = $delta($summary['revenue'], $previous['revenue']);
    $user = auth()->user();
    $peakHour = collect($hourly)->sortDesc()->keys()->first();
@endphp

@section('content')
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-6">
        <div class="min-w-0">
            <h1 class="fs-2 fw-semibold text-gray-900 mb-1">{{ $tenant->name }}</h1>
            <p class="text-muted fs-6 mb-0">{{ now()->translatedFormat('l, d F Y') }} &middot; Halo, {{ Str::before($user->name, ' ') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('view_kasir')
                @if (Route::has('pos.cashier') && $tenant->hasModule('kasir'))
                    <a href="{{ route('pos.cashier') }}" class="btn btn-primary"><i class="ki-outline ki-handcart fs-3"></i>Buka kasir</a>
                @endif
            @endcan
            @can('view_report')
                @if (Route::has('pos.reports.sales'))
                    <a href="{{ route('pos.reports.sales') }}" class="btn btn-light">Laporan</a>
                @endif
            @endcan
        </div>
    </div>

    <div class="row g-4 mb-6">
        <div class="col-6 col-xl-3">
            <div class="pos-stat">
                <div class="pos-stat__label">Omzet hari ini</div>
                <div class="pos-stat__value">{{ $rp($summary['revenue']) }}</div>
                <div class="pos-stat__hint">
                    @if ($revDelta !== null)
                        <span class="{{ $revDelta >= 0 ? 'text-success' : 'text-danger' }}">{{ $revDelta >= 0 ? '+' : '' }}{{ $revDelta }}%</span> dari kemarin
                    @else
                        Kemarin belum ada penjualan
                    @endif
                </div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="pos-stat">
                <div class="pos-stat__label">Pesanan lunas</div>
                <div class="pos-stat__value">{{ number_format($summary['orders'], 0, ',', '.') }}</div>
                <div class="pos-stat__hint">{{ $runningCount }} masih berjalan</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="pos-stat">
                <div class="pos-stat__label">Rata-rata per pesanan</div>
                <div class="pos-stat__value">{{ $rp($summary['average']) }}</div>
                <div class="pos-stat__hint">{{ $summary['items_sold'] }} item terjual</div>
            </div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="pos-stat">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="pos-stat__label">Target hari ini</div>
                    @can('sales.target')
                        <button type="button" class="btn btn-sm btn-link p-0 fs-7" data-bs-toggle="modal" data-bs-target="#modal-target">Atur</button>
                    @endcan
                </div>
                @if ($target > 0)
                    <div class="pos-stat__value">{{ $targetPercent }}%</div>
                    <div class="pos-progress my-2" role="progressbar" aria-valuenow="{{ $targetPercent }}" aria-valuemin="0" aria-valuemax="100"><span style="width: {{ $targetPercent }}%"></span></div>
                    <div class="pos-stat__hint">dari {{ $rp($target) }}</div>
                @else
                    <div class="pos-stat__value text-gray-500">&mdash;</div>
                    <div class="pos-stat__hint">Belum ada target</div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-4 mb-6">
        <div class="col-12 col-xl-8">
            <div class="card h-100">
                <div class="card-header border-0 pt-5">
                    <div class="card-title flex-column">
                        <h2 class="fs-4 fw-semibold mb-1">Omzet 14 hari</h2>
                        <span class="text-muted fs-7">Total {{ $rp(collect($series)->sum('revenue')) }} dari {{ collect($series)->sum('orders') }} pesanan</span>
                    </div>
                </div>
                <div class="card-body pt-0">
                    <div id="chart-sales" style="min-height: 280px" aria-label="Grafik omzet 14 hari"></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="card-title fs-4 fw-semibold">Metode bayar hari ini</h2>
                </div>
                <div class="card-body pt-0">
                    @php($methodTotal = max(1, collect($methods)->sum('amount')))
                    @forelse ($methods as $m)
                        <div class="mb-4">
                            <div class="d-flex justify-content-between fs-6 mb-1">
                                <span>{{ $m['label'] }} <span class="text-muted fs-7">&middot; {{ $m['orders'] }}x</span></span>
                                <span class="fw-semibold pos-money">{{ $rp($m['amount']) }}</span>
                            </div>
                            <div class="pos-progress"><span style="width: {{ round($m['amount'] * 100 / $methodTotal) }}%"></span></div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada pembayaran hari ini.</p>
                    @endforelse

                    @if ($peakHour !== null && ($hourly[$peakHour] ?? 0) > 0)
                        <div class="separator my-5"></div>
                        <p class="mb-0 fs-6 text-gray-700">Jam tersibuk hari ini: <strong>{{ sprintf('%02d.00', $peakHour) }}</strong> ({{ $hourly[$peakHour] }} pesanan).</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-6 col-xl-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-5"><h2 class="card-title fs-4 fw-semibold">Terlaris 7 hari</h2></div>
                <div class="card-body pt-0">
                    @forelse ($topProducts as $i => $p)
                        <div class="d-flex align-items-center gap-3 py-2 {{ ! $loop->last ? 'border-bottom border-gray-200' : '' }}">
                            <span class="w-25px text-muted fw-semibold pos-num">{{ $i + 1 }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-gray-800 text-truncate">{{ $p['name'] }}</div>
                                <div class="text-muted fs-7">{{ $p['quantity'] }} terjual</div>
                            </div>
                            <span class="fw-semibold pos-money">{{ $rp($p['revenue']) }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada penjualan minggu ini.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6 col-xl-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="card-title fs-4 fw-semibold">Pesanan terbaru</h2>
                    @if (Route::has('pos.orders.index'))
                        @can('view_orders')
                            <div class="card-toolbar"><a href="{{ route('pos.orders.index') }}" class="btn btn-sm btn-light">Semua</a></div>
                        @endcan
                    @endif
                </div>
                <div class="card-body pt-0">
                    @forelse ($recentOrders as $order)
                        <div class="d-flex align-items-center gap-3 py-2 {{ ! $loop->last ? 'border-bottom border-gray-200' : '' }}">
                            <span class="badge badge-light-primary fs-7 pos-num">#{{ $order->queue_number }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-gray-800 text-truncate">{{ $order->customer_name ?: $order->order_type->label() }}{{ $order->diningTable ? ' · ' . $order->diningTable->code : '' }}</div>
                                <div class="text-muted fs-7">{{ $order->created_at->format('H.i') }} &middot; {{ $order->status->label() }}</div>
                            </div>
                            <span class="fw-semibold pos-money {{ $order->isPaid() ? '' : 'text-warning' }}">{{ $rp($order->total) }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Belum ada pesanan.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="card-title fs-4 fw-semibold">Stok menipis</h2>
                    @if ($tenant->hasModule('inventory') && Route::has('pos.ingredients.index'))
                        @can('view_inventory')
                            <div class="card-toolbar"><a href="{{ route('pos.ingredients.index') }}" class="btn btn-sm btn-light">Kelola</a></div>
                        @endcan
                    @endif
                </div>
                <div class="card-body pt-0">
                    @if (! $tenant->hasModule('inventory'))
                        <p class="text-muted mb-0">Stok bahan & resep tersedia di paket Business.</p>
                    @else
                        @forelse ($lowStock as $ing)
                            <div class="d-flex justify-content-between py-2 {{ ! $loop->last ? 'border-bottom border-gray-200' : '' }}">
                                <span class="fw-semibold text-gray-800">{{ $ing->name }}</span>
                                <span class="text-danger pos-num">{{ rtrim(rtrim(number_format((float) $ing->stock, 3, ',', '.'), '0'), ',') }} {{ $ing->unit }}</span>
                            </div>
                        @empty
                            <p class="text-muted mb-0">Semua bahan masih di atas batas minimum.</p>
                        @endforelse
                    @endif
                </div>
            </div>
        </div>
    </div>

    @can('sales.target')
        @if (Route::has('pos.reports.target'))
            <div class="modal fade" id="modal-target" tabindex="-1" aria-labelledby="modal-target-title" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="POST" action="{{ route('pos.reports.target') }}">
                        @csrf
                        <div class="modal-header">
                            <h3 class="modal-title fs-4" id="modal-target-title">Target omzet harian</h3>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label" for="target_date">Tanggal</label>
                            <input type="date" class="form-control mb-4" id="target_date" name="date" value="{{ today()->toDateString() }}" required>
                            <label class="form-label" for="target_amount">Target (Rp)</label>
                            <input type="text" inputmode="numeric" data-money class="form-control" id="target_amount" name="target_amount" value="{{ $target ? number_format($target, 0, ',', '.') : '' }}" required>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary">Simpan target</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endcan
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('chart-sales');
            if (!el || !window.ApexCharts) { return; }
            var series = @json($series);
            var styles = getComputedStyle(document.documentElement);
            new ApexCharts(el, {
                chart: { type: 'bar', height: 280, toolbar: { show: false }, fontFamily: 'inherit', animations: { enabled: false } },
                series: [{ name: 'Omzet', data: series.map(function (d) { return d.revenue; }) }],
                xaxis: { categories: series.map(function (d) { return d.label; }), labels: { rotate: 0, hideOverlappingLabels: true, style: { colors: styles.getPropertyValue('--bs-gray-500') } }, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { formatter: function (v) { return v >= 1e6 ? (v / 1e6).toFixed(1).replace('.', ',') + ' jt' : Math.round(v / 1e3) + ' rb'; }, style: { colors: styles.getPropertyValue('--bs-gray-500') } } },
                plotOptions: { bar: { borderRadius: 4, columnWidth: '55%' } },
                colors: [styles.getPropertyValue('--bs-primary').trim() || '#0E6B66'],
                dataLabels: { enabled: false },
                grid: { borderColor: styles.getPropertyValue('--bs-gray-200'), strokeDashArray: 4 },
                tooltip: { y: { formatter: function (v, o) { return Pos.rupiah(v) + ' · ' + series[o.dataPointIndex].orders + ' pesanan'; } } }
            }).render();
        });
    </script>
@endpush
