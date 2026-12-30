@extends('backend.layout.app')

@section('title', 'Rekap shift')

@include('backend.pos.partials.module-assets')

@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
    $isOpen = $shift->status === \App\Enums\ShiftStatus::Open;
    $expected = $isOpen ? $summary['expected_cash'] : (int) $shift->expected_cash;
    $methodLabels = \App\Enums\PaymentMethod::options();
    $diff = $shift->cash_difference;
@endphp

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 pm-no-print">
        <a href="{{ route('pos.shifts.index') }}" class="btn btn-sm btn-light"><i class="ki-outline ki-arrow-left fs-4"></i>Shift kasir</a>
        <button type="button" class="btn btn-sm btn-light-primary" onclick="window.print()"><i class="ki-outline ki-printer fs-4"></i>Cetak rekap</button>
    </div>

    <div class="pm-print-only mb-4">
        <h2 class="mb-1">{{ $tenant?->name }}</h2>
        <div>Rekap shift kasir</div>
    </div>

    <div class="pm-hero {{ $isOpen ? '' : 'pm-hero--slate' }} mb-6">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
            <div>
                <div class="pm-hero__eyebrow">{{ $isOpen ? 'Shift berjalan' : 'Shift ditutup' }} &middot; {{ $shift->user?->name ?? '-' }}</div>
                <h1 class="pm-hero__title">{{ $shift->opened_at->translatedFormat('l, d F Y') }}</h1>
                <div class="pm-hero__meta">{{ $shift->opened_at->format('H.i') }} – {{ $shift->closed_at?->format('H.i') ?? 'sekarang' }}{{ $shift->closed_at ? ' · ' . $shift->opened_at->diffForHumans($shift->closed_at, true) : '' }}</div>
            </div>
            @if ($canClose)
                <div class="pm-no-print">
                    <a href="{{ route('pos.shifts.index') }}" class="btn btn-hero-solid"><i class="ki-outline ki-lock fs-4"></i>Tutup shift</a>
                </div>
            @endif
        </div>
        <div class="pm-hero__grid">
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Total penjualan</div><div class="pm-hero__cell-value">{{ $rp($summary['total_sales']) }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Pesanan lunas</div><div class="pm-hero__cell-value">{{ number_format($summary['total_orders'], 0, ',', '.') }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Seharusnya di laci</div><div class="pm-hero__cell-value">{{ $rp($expected) }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Selisih kas</div><div class="pm-hero__cell-value">{{ $diff === null ? '–' : (($diff > 0 ? '+' : '') . $rp($diff)) }}</div></div>
        </div>
    </div>

    <div class="row g-5 mb-5">
        <div class="col-12 col-lg-6 col-print-6">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-green"><span class="pm-dot-icon"><i class="ki-outline ki-wallet"></i></span>Kas laci</h2>
                </div>
                <div class="card-body pt-0">
                    <div class="pm-kv"><span class="pm-kv__k">Modal awal</span><span class="pm-kv__v">{{ $rp($shift->opening_cash) }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Penjualan tunai</span><span class="pm-kv__v">+{{ $rp($summary['cash_sales']) }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Pengeluaran dari laci</span><span class="pm-kv__v">-{{ $rp($summary['cash_expenses']) }}</span></div>
                    <div class="pm-kv pm-kv--total"><span class="pm-kv__k">Seharusnya</span><span class="pm-kv__v">{{ $rp($expected) }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Uang fisik</span><span class="pm-kv__v">{{ $shift->actual_cash !== null ? $rp($shift->actual_cash) : 'Belum dihitung' }}</span></div>
                    @if ($diff !== null)
                        <div class="pm-diff mt-3 d-flex justify-content-between {{ $diff === 0 ? 'pm-diff--ok' : ($diff > 0 ? 'pm-diff--over' : 'pm-diff--short') }}">
                            <span class="fw-semibold">{{ $diff === 0 ? 'Kas sesuai' : ($diff > 0 ? 'Kelebihan' : 'Kekurangan') }}</span>
                            <span class="fw-bold pos-money">{{ ($diff > 0 ? '+' : '') . $rp($diff) }}</span>
                        </div>
                    @endif
                    @if ($shift->notes)
                        <div class="mt-4 text-gray-700"><span class="fw-semibold">Catatan:</span> {!! nl2br(e($shift->notes)) !!}</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6 col-print-6">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-violet"><span class="pm-dot-icon"><i class="ki-outline ki-credit-cart"></i></span>Per metode bayar</h2>
                </div>
                <div class="card-body pt-0">
                    @php($methodTotal = max(1, array_sum($summary['by_method'])))
                    @forelse ($summary['by_method'] as $method => $amount)
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-1">
                                <span>{{ $methodLabels[$method] ?? 'Lainnya' }}</span>
                                <span class="fw-semibold pos-money">{{ $rp($amount) }}</span>
                            </div>
                            <div class="pos-progress"><span style="width: {{ round($amount * 100 / $methodTotal) }}%"></span></div>
                        </div>
                    @empty
                        <div class="pm-empty"><i class="ki-outline ki-credit-cart"></i>Belum ada pembayaran di shift ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card pm-card mb-5">
        <div class="card-header border-0 pt-5">
            <h2 class="pm-card__title pm-accent-teal"><span class="pm-dot-icon"><i class="ki-outline ki-receipt-square"></i></span>Pesanan di shift ini</h2>
            <div class="card-toolbar text-muted fs-7">{{ $orders->count() }} pesanan</div>
        </div>
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-3 mb-0 pm-table">
                    <thead>
                        <tr class="text-start text-gray-500 fw-semibold fs-7">
                            <th class="min-w-125px">Nota</th>
                            <th>Jam</th>
                            <th>Item</th>
                            <th>Status</th>
                            <th class="min-w-100px">Pembayaran</th>
                            <th class="text-end min-w-100px">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($orders as $order)
                            <tr>
                                <td>
                                    @can('view_orders')
                                        <a href="{{ route('pos.orders.show', $order) }}" class="fw-semibold text-gray-900 text-hover-primary">{{ $order->invoice_no }}</a>
                                    @else
                                        <span class="fw-semibold">{{ $order->invoice_no }}</span>
                                    @endcan
                                    <div class="text-muted fs-7">#{{ $order->queue_number }}{{ $order->diningTable ? ' · Meja ' . $order->diningTable->code : '' }}</div>
                                </td>
                                <td>{{ $order->created_at->format('H.i') }}</td>
                                <td>{{ $order->items_count }}</td>
                                <td>{!! \App\Support\PosBadge::order($order->status) !!}</td>
                                <td>{!! \App\Support\PosBadge::payment($order->payment_status) !!}<div class="text-muted fs-7">{{ $order->payment_method?->label() }}</div></td>
                                <td class="text-end fw-semibold">{{ $rp($order->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6"><div class="pm-empty"><i class="ki-outline ki-receipt-square"></i>Belum ada pesanan di shift ini.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card pm-card">
        <div class="card-header border-0 pt-5">
            <h2 class="pm-card__title pm-accent-rose"><span class="pm-dot-icon"><i class="ki-outline ki-wallet"></i></span>Pengeluaran di shift ini</h2>
            <div class="card-toolbar text-muted fs-7">{{ $rp($expenses->sum('amount')) }}</div>
        </div>
        <div class="card-body pt-0">
            <div class="table-responsive">
                <table class="table align-middle table-row-dashed fs-6 gy-3 mb-0 pm-table">
                    <thead>
                        <tr class="text-start text-gray-500 fw-semibold fs-7">
                            <th class="min-w-150px">Keterangan</th>
                            <th>Kategori</th>
                            <th>Dari laci</th>
                            <th>Dicatat oleh</th>
                            <th class="text-end">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($expenses as $expense)
                            <tr>
                                <td class="fw-semibold text-gray-800">{{ $expense->description }}</td>
                                <td>{{ $expense->category?->label() }}</td>
                                <td>{!! $expense->from_cash_drawer ? '<span class="badge badge-light-warning">Ya</span>' : '<span class="badge badge-light">Tidak</span>' !!}</td>
                                <td>{{ $expense->user?->name ?? '-' }}</td>
                                <td class="text-end fw-semibold">{{ $rp($expense->amount) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="pm-empty"><i class="ki-outline ki-wallet"></i>Tidak ada pengeluaran di shift ini.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
