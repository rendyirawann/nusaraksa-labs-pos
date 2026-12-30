@extends('backend.layout.app')

@section('title', 'Laporan penjualan')

@include('backend.pos.partials.module-assets')

@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
    $num = fn ($v) => number_format((int) $v, 0, ',', '.');
    $fromLabel = \Illuminate\Support\Carbon::parse($from)->translatedFormat('d M Y');
    $toLabel = \Illuminate\Support\Carbon::parse($to)->translatedFormat('d M Y');
    $peakHour = collect($hourly)->sortDesc()->keys()->first();
    $bestDay = collect($daily)->sortByDesc('revenue')->first();
    $margin = $summary['revenue'] > 0 ? round($summary['gross_profit'] * 100 / max(1, $summary['revenue'] - $summary['tax']), 1) : 0;
@endphp

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Laporan penjualan',
        'subtitle' => $from === $to ? $fromLabel : "{$fromLabel} – {$toLabel}",
        'actions' => auth()->user()->can('sales.target')
            ? '<button type="button" class="btn btn-light-primary pm-no-print" data-bs-toggle="modal" data-bs-target="#modal-target"><i class="ki-outline ki-flag fs-4"></i>Atur target harian</button>'
            : null,
    ])

    @include('backend.pos.reports._range', ['route' => 'pos.reports.sales', 'csvRoute' => 'pos.reports.sales.csv'])

    <div class="pm-hero mb-6">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
            <div>
                <div class="pm-hero__eyebrow">Omzet periode ini</div>
                <div class="pm-hero__title">{{ $rp($summary['revenue']) }}</div>
                <div class="pm-hero__meta">{{ $num($summary['orders']) }} pesanan lunas &middot; {{ $num($summary['items_sold']) }} item terjual</div>
            </div>
            <div class="text-md-end">
                <div class="pm-hero__eyebrow">Laba bersih</div>
                <div class="pm-hero__title">{{ $rp($summary['net_profit']) }}</div>
                <div class="pm-hero__meta">Setelah HPP dan pengeluaran</div>
            </div>
        </div>
        <div class="pm-hero__grid">
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Hari terbaik</div><div class="pm-hero__cell-value">{{ $bestDay && $bestDay['revenue'] > 0 ? $bestDay['label'] : '–' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Jam tersibuk</div><div class="pm-hero__cell-value">{{ $peakHour !== null && ($hourly[$peakHour] ?? 0) > 0 ? sprintf('%02d.00', $peakHour) : '–' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Margin kotor</div><div class="pm-hero__cell-value">{{ number_format($margin, 1, ',', '.') }}%</div></div>
            @if ($todayTarget > 0)
                <div class="pm-hero__cell"><div class="pm-hero__cell-label">Target hari ini</div><div class="pm-hero__cell-value">{{ $rp($todayTarget) }}</div></div>
            @endif
        </div>
    </div>

    <div class="row g-4 mb-6">
        <div class="col-6 col-lg-4 col-xxl">@include('backend.pos.partials.stat', ['label' => 'Rata-rata per pesanan', 'value' => $rp($summary['average']), 'icon' => 'ki-chart-simple-2', 'accent' => 'blue'])</div>
        <div class="col-6 col-lg-4 col-xxl">@include('backend.pos.partials.stat', ['label' => 'Diskon', 'value' => $rp($summary['discount']), 'icon' => 'ki-discount', 'accent' => 'rose'])</div>
        <div class="col-6 col-lg-4 col-xxl">@include('backend.pos.partials.stat', ['label' => 'Pajak', 'value' => $rp($summary['tax']), 'icon' => 'ki-bank', 'accent' => 'slate', 'hint' => 'Layanan ' . $rp($summary['service'])])</div>
        <div class="col-6 col-lg-4 col-xxl">@include('backend.pos.partials.stat', ['label' => 'HPP', 'value' => $rp($summary['cogs']), 'icon' => 'ki-package', 'accent' => 'amber', 'hint' => 'Modal bahan terjual'])</div>
        <div class="col-6 col-lg-4 col-xxl">@include('backend.pos.partials.stat', ['label' => 'Laba kotor', 'value' => $rp($summary['gross_profit']), 'icon' => 'ki-graph-up', 'accent' => 'green', 'hint' => 'Omzet tanpa pajak − HPP'])</div>
        <div class="col-6 col-lg-4 col-xxl">@include('backend.pos.partials.stat', ['label' => 'Pengeluaran', 'value' => $rp($summary['expenses']), 'icon' => 'ki-wallet', 'accent' => 'violet', 'hint' => 'Operasional periode ini'])</div>
    </div>

    <div class="row g-5 mb-6">
        <div class="col-12 col-xl-8">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-teal"><span class="pm-dot-icon"><i class="ki-outline ki-chart-simple"></i></span>Omzet harian</h2>
                </div>
                <div class="card-body pt-0">
                    <div id="chart-daily" style="min-height: 300px" role="img" aria-label="Grafik omzet harian"></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-violet"><span class="pm-dot-icon"><i class="ki-outline ki-credit-cart"></i></span>Metode bayar</h2>
                </div>
                <div class="card-body pt-0">
                    @php($methodTotal = max(1, collect($methods)->sum('amount')))
                    @php($colors = ['bg-primary', 'bg-warning', 'bg-info', 'bg-danger', 'bg-success'])
                    @forelse ($methods as $i => $m)
                        <div class="mb-5">
                            <div class="d-flex justify-content-between fs-6 mb-1">
                                <span class="text-gray-800">{{ $m['label'] }} <span class="text-muted fs-7">&middot; {{ $num($m['orders']) }}x</span></span>
                                <span class="fw-semibold pos-money">{{ $rp($m['amount']) }}</span>
                            </div>
                            <div class="pos-progress"><span class="{{ $colors[$i % count($colors)] }}" style="width: {{ round($m['amount'] * 100 / $methodTotal) }}%"></span></div>
                            <div class="text-muted fs-8 mt-1">{{ round($m['amount'] * 100 / $methodTotal) }}% dari omzet</div>
                        </div>
                    @empty
                        <div class="pm-empty"><i class="ki-outline ki-credit-cart"></i>Belum ada pembayaran di periode ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-5">
        <div class="col-12 col-xl-7">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-amber"><span class="pm-dot-icon"><i class="ki-outline ki-time"></i></span>Jam sibuk</h2>
                    <div class="card-toolbar text-muted fs-7">Jumlah pesanan lunas per jam</div>
                </div>
                <div class="card-body pt-0">
                    <div id="chart-hourly" style="min-height: 260px" role="img" aria-label="Grafik pesanan per jam"></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-5">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-green"><span class="pm-dot-icon"><i class="ki-outline ki-star"></i></span>Produk terlaris</h2>
                    @if (Route::has('pos.reports.items') && $tenant?->hasModule('report_items'))
                        <div class="card-toolbar pm-no-print"><a href="{{ route('pos.reports.items', ['date_from' => $from, 'date_to' => $to]) }}" class="btn btn-sm btn-light">Semua produk</a></div>
                    @endif
                </div>
                <div class="card-body pt-0">
                    @forelse ($topProducts as $i => $p)
                        <div class="d-flex align-items-center gap-3 py-3 {{ ! $loop->last ? 'border-bottom border-gray-200' : '' }}">
                            <span class="pm-avatar {{ ['pm-accent-teal', 'pm-accent-amber', 'pm-accent-blue', 'pm-accent-violet', 'pm-accent-rose'][$i % 5] }}">{{ $i + 1 }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-gray-800 text-truncate">{{ $p['name'] }}</div>
                                <div class="text-muted fs-7">{{ $num($p['quantity']) }} terjual</div>
                            </div>
                            <span class="fw-semibold pos-money">{{ $rp($p['revenue']) }}</span>
                        </div>
                    @empty
                        <div class="pm-empty"><i class="ki-outline ki-star"></i>Belum ada penjualan di periode ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card pm-card mt-6">
        <div class="card-header border-0 pt-5">
            <h2 class="pm-card__title pm-accent-slate"><span class="pm-dot-icon"><i class="ki-outline ki-row-horizontal"></i></span>Rincian per hari</h2>
        </div>
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-3 mb-0 pm-table">
                    <thead>
                        <tr class="text-start text-gray-500 fw-semibold fs-7">
                            <th>Tanggal</th>
                            <th class="text-end">Pesanan</th>
                            <th class="text-end">Omzet</th>
                            <th class="text-end">Rata-rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (array_reverse($daily) as $day)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('D, d M Y') }}</td>
                                <td class="text-end">{{ $num($day['orders']) }}</td>
                                <td class="text-end fw-semibold">{{ $rp($day['revenue']) }}</td>
                                <td class="text-end">{{ $rp($day['orders'] > 0 ? intdiv($day['revenue'], $day['orders']) : 0) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @can('sales.target')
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
                        <input type="text" inputmode="numeric" data-money class="form-control" id="target_amount" name="target_amount" value="{{ $todayTarget ?: '' }}" required>
                        <div class="form-text">Rata-rata omzet harian periode ini: {{ $rp(count($daily) ? intdiv($summary['revenue'], count($daily)) : 0) }}</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan target</button>
                    </div>
                </form>
            </div>
        </div>
    @endcan
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.ApexCharts) { return; }
            var styles = getComputedStyle(document.documentElement);
            var gray = styles.getPropertyValue('--bs-gray-500').trim();
            var grid = styles.getPropertyValue('--bs-gray-200').trim();
            var primary = styles.getPropertyValue('--bs-primary').trim() || '#0E6B66';
            var short = function (v) { return v >= 1e6 ? (v / 1e6).toFixed(1).replace('.', ',') + ' jt' : (v >= 1e3 ? Math.round(v / 1e3) + ' rb' : v); };

            var daily = @json($daily);
            new ApexCharts(document.getElementById('chart-daily'), {
                chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit', animations: { enabled: false } },
                series: [{ name: 'Omzet', data: daily.map(function (d) { return d.revenue; }) }],
                xaxis: { categories: daily.map(function (d) { return d.label; }), labels: { rotate: 0, hideOverlappingLabels: true, style: { colors: gray } }, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { formatter: short, style: { colors: gray } } },
                plotOptions: { bar: { borderRadius: 5, columnWidth: daily.length > 20 ? '70%' : '50%' } },
                fill: { type: 'gradient', gradient: { shade: 'light', type: 'vertical', gradientToColors: ['#E3A72F'], opacityFrom: 1, opacityTo: .85, stops: [0, 100] } },
                colors: [primary],
                dataLabels: { enabled: false },
                grid: { borderColor: grid, strokeDashArray: 4 },
                tooltip: { y: { formatter: function (v, o) { return Pos.rupiah(v) + ' · ' + daily[o.dataPointIndex].orders + ' pesanan'; } } }
            }).render();

            var hourly = @json(array_values($hourly));
            var hours = hourly.map(function (_, h) { return (h < 10 ? '0' : '') + h; });
            new ApexCharts(document.getElementById('chart-hourly'), {
                chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'inherit', animations: { enabled: false } },
                series: [{ name: 'Pesanan', data: hourly }],
                xaxis: { categories: hours, labels: { style: { colors: gray } }, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { formatter: function (v) { return Math.round(v); }, style: { colors: gray } } },
                plotOptions: { bar: { borderRadius: 3, columnWidth: '65%', distributed: false } },
                colors: ['#E3A72F'],
                dataLabels: { enabled: false },
                grid: { borderColor: grid, strokeDashArray: 4 },
                tooltip: { x: { formatter: function (v) { return 'Jam ' + v + '.00'; } }, y: { formatter: function (v) { return v + ' pesanan'; } } }
            }).render();
        });
    </script>
@endpush
