@extends('backend.layout.app')

@section('title', 'Laporan produk')

@include('backend.pos.partials.module-assets')

@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
    $num = fn ($v) => number_format((int) $v, 0, ',', '.');
    $fromLabel = \Illuminate\Support\Carbon::parse($from)->translatedFormat('d M Y');
    $toLabel = \Illuminate\Support\Carbon::parse($to)->translatedFormat('d M Y');
    $margin = $totals['revenue'] > 0 ? round($totals['profit'] * 100 / $totals['revenue'], 1) : 0;
    $top = array_slice($rows, 0, 10);
@endphp

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Laporan per produk',
        'subtitle' => $from === $to ? $fromLabel : "{$fromLabel} – {$toLabel}",
    ])

    @include('backend.pos.reports._range', ['route' => 'pos.reports.items', 'csvRoute' => 'pos.reports.items.csv'])

    <div class="row g-4 mb-6">
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Produk terjual', 'value' => $num(count($rows)), 'icon' => 'ki-coffee', 'accent' => 'teal', 'hint' => $num($totals['quantity']) . ' porsi/item'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Omzet produk', 'value' => $rp($totals['revenue']), 'icon' => 'ki-wallet', 'accent' => 'blue', 'hint' => 'Sebelum diskon & pajak'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'HPP', 'value' => $rp($totals['cogs']), 'icon' => 'ki-package', 'accent' => 'amber'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Laba kotor', 'value' => $rp($totals['profit']), 'icon' => 'ki-graph-up', 'accent' => 'green', 'hint' => 'Margin ' . number_format($margin, 1, ',', '.') . '%'])</div>
    </div>

    @if (count($top) > 0)
        <div class="card pm-card mb-6">
            <div class="card-header border-0 pt-5">
                <h2 class="pm-card__title pm-accent-violet"><span class="pm-dot-icon"><i class="ki-outline ki-chart-pie-simple"></i></span>10 produk dengan omzet terbesar</h2>
            </div>
            <div class="card-body pt-0">
                <div id="chart-items" style="min-height: {{ max(220, count($top) * 34) }}px" role="img" aria-label="Grafik omzet per produk"></div>
            </div>
        </div>
    @endif

    <div class="card pm-card">
        <div class="card-header border-0 pt-5">
            <h2 class="pm-card__title pm-accent-teal"><span class="pm-dot-icon"><i class="ki-outline ki-row-horizontal"></i></span>Semua produk</h2>
            <div class="card-toolbar pm-no-print">
                <div class="position-relative w-100 w-md-250px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari produk" id="items-search" aria-label="Cari produk">
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-3 w-100 pm-table" id="table-items">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7">
                        <th class="min-w-175px">Produk</th>
                        <th class="text-end">Terjual</th>
                        <th class="text-end min-w-100px">Omzet</th>
                        <th class="text-end min-w-100px">HPP</th>
                        <th class="text-end min-w-100px">Laba kotor</th>
                        <th class="text-end min-w-100px">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td class="fw-semibold text-gray-800">{{ $row['name'] }}</td>
                            <td class="text-end" data-order="{{ $row['quantity'] }}">{{ $num($row['quantity']) }}</td>
                            <td class="text-end" data-order="{{ $row['revenue'] }}">{{ $rp($row['revenue']) }}</td>
                            <td class="text-end" data-order="{{ $row['cogs'] }}">{{ $rp($row['cogs']) }}</td>
                            <td class="text-end fw-semibold {{ $row['profit'] < 0 ? 'text-danger' : '' }}" data-order="{{ $row['profit'] }}">{{ $rp($row['profit']) }}</td>
                            <td class="text-end" data-order="{{ $row['margin'] }}">
                                @php($m = $row['margin'])
                                <span class="badge {{ $m >= 50 ? 'badge-light-success' : ($m >= 25 ? 'badge-light-warning' : 'badge-light-danger') }}">{{ number_format($m, 1, ',', '.') }}%</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                @if (count($rows) > 0)
                    <tfoot>
                        <tr class="fw-bold text-gray-900 border-top">
                            <td>Total</td>
                            <td class="text-end">{{ $num($totals['quantity']) }}</td>
                            <td class="text-end">{{ $rp($totals['revenue']) }}</td>
                            <td class="text-end">{{ $rp($totals['cogs']) }}</td>
                            <td class="text-end">{{ $rp($totals['profit']) }}</td>
                            <td class="text-end">{{ number_format($margin, 1, ',', '.') }}%</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
            <p class="text-muted fs-7 mt-3 mb-0">HPP diambil dari harga modal saat transaksi. Produk tanpa resep atau harga modal tercatat dengan HPP 0.</p>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var table = $('#table-items').DataTable({
                paging: true,
                pageLength: 25,
                order: [[2, 'desc']],
                scrollX: true,
                language: Pos.dtLanguage
            });
            document.getElementById('items-search').addEventListener('input', function () { table.search(this.value).draw(); });

            var el = document.getElementById('chart-items');
            if (!el || !window.ApexCharts) { return; }
            var top = @json($top);
            var styles = getComputedStyle(document.documentElement);
            new ApexCharts(el, {
                chart: { type: 'bar', stacked: true, height: Math.max(220, top.length * 34), toolbar: { show: false }, fontFamily: 'inherit', animations: { enabled: false } },
                series: [
                    { name: 'Laba kotor', data: top.map(function (r) { return r.profit; }) },
                    { name: 'HPP', data: top.map(function (r) { return r.cogs; }) }
                ],
                plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
                xaxis: { categories: top.map(function (r) { return r.name; }), labels: { formatter: function (v) { return v >= 1e6 ? (v / 1e6).toFixed(1).replace('.', ',') + ' jt' : Math.round(v / 1e3) + ' rb'; }, style: { colors: styles.getPropertyValue('--bs-gray-500') } } },
                yaxis: { labels: { maxWidth: 180, style: { colors: styles.getPropertyValue('--bs-gray-700') } } },
                colors: [styles.getPropertyValue('--bs-primary').trim() || '#0E6B66', '#E3A72F'],
                legend: { position: 'top', horizontalAlign: 'left' },
                dataLabels: { enabled: false },
                grid: { borderColor: styles.getPropertyValue('--bs-gray-200'), strokeDashArray: 4 },
                tooltip: { y: { formatter: function (v) { return Pos.rupiah(v); } } }
            }).render();
        });
    </script>
@endpush
