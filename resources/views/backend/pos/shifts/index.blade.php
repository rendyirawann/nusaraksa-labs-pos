@extends('backend.layout.app')

@section('title', 'Shift kasir')

@include('backend.pos.partials.module-assets')

@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
@endphp

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Shift kasir',
        'subtitle' => 'Catat modal awal laci, pantau penjualan selama shift, lalu cocokkan uang saat tutup.',
    ])

    @if ($current)
        <div class="pm-hero mb-6">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-4">
                <div>
                    <div class="pm-hero__eyebrow"><span class="pos-dot me-2" style="vertical-align: middle"></span>Shift sedang berjalan</div>
                    <h2 class="pm-hero__title">{{ $rp($summary['expected_cash']) }}</h2>
                    <div class="pm-hero__meta">Perkiraan uang di laci &middot; dibuka {{ $current->opened_at->translatedFormat('l, d M Y · H.i') }} ({{ $current->opened_at->diffForHumans() }})</div>
                </div>
                <div class="d-flex flex-wrap align-items-start gap-2">
                    @if (Route::has('pos.cashier') && auth()->user()->can('view_kasir'))
                        <a href="{{ route('pos.cashier') }}" class="btn btn-hero"><i class="ki-outline ki-handcart fs-4"></i>Ke kasir</a>
                    @endif
                    <a href="{{ route('pos.shifts.show', $current) }}" class="btn btn-hero"><i class="ki-outline ki-document fs-4"></i>Rekap</a>
                    <button type="button" class="btn btn-hero-solid" data-bs-toggle="modal" data-bs-target="#modal-close-shift"><i class="ki-outline ki-lock fs-4"></i>Tutup shift</button>
                </div>
            </div>
            <div class="pm-hero__grid">
                <div class="pm-hero__cell"><div class="pm-hero__cell-label">Modal awal</div><div class="pm-hero__cell-value">{{ $rp($current->opening_cash) }}</div></div>
                <div class="pm-hero__cell"><div class="pm-hero__cell-label">Penjualan tunai</div><div class="pm-hero__cell-value">{{ $rp($summary['cash_sales']) }}</div></div>
                <div class="pm-hero__cell"><div class="pm-hero__cell-label">Non-tunai</div><div class="pm-hero__cell-value">{{ $rp($summary['non_cash_sales']) }}</div></div>
                <div class="pm-hero__cell"><div class="pm-hero__cell-label">Pengeluaran dari laci</div><div class="pm-hero__cell-value">-{{ $rp($summary['cash_expenses']) }}</div></div>
                <div class="pm-hero__cell"><div class="pm-hero__cell-label">Pesanan lunas</div><div class="pm-hero__cell-value">{{ number_format($summary['total_orders'], 0, ',', '.') }}</div></div>
            </div>
        </div>

        <div class="modal fade" id="modal-close-shift" tabindex="-1" aria-labelledby="modal-close-shift-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" method="POST" action="{{ route('pos.shifts.close', $current) }}" id="form-close-shift">
                    @csrf
                    <div class="modal-header">
                        <h2 class="modal-title fs-4" id="modal-close-shift-title">Tutup shift</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="pm-kv"><span class="pm-kv__k">Modal awal</span><span class="pm-kv__v">{{ $rp($current->opening_cash) }}</span></div>
                        <div class="pm-kv"><span class="pm-kv__k">Penjualan tunai</span><span class="pm-kv__v">+{{ $rp($summary['cash_sales']) }}</span></div>
                        <div class="pm-kv"><span class="pm-kv__k">Pengeluaran dari laci</span><span class="pm-kv__v">-{{ $rp($summary['cash_expenses']) }}</span></div>
                        <div class="pm-kv pm-kv--total mb-5"><span class="pm-kv__k">Seharusnya di laci</span><span class="pm-kv__v">{{ $rp($summary['expected_cash']) }}</span></div>

                        <label class="form-label required" for="actual_cash">Uang fisik di laci</label>
                        <input type="text" inputmode="numeric" data-money class="form-control form-control-lg @error('actual_cash') is-invalid @enderror" id="actual_cash" name="actual_cash" value="{{ old('actual_cash') }}" placeholder="Hitung lalu ketik jumlahnya" required autocomplete="off">
                        @error('actual_cash')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        <div class="pm-diff mt-4 d-flex justify-content-between align-items-center" id="close-diff" aria-live="polite">
                            <span id="close-diff-label">Selisih</span>
                            <span class="fs-4 fw-bold pos-money" id="close-diff-value">–</span>
                        </div>

                        <label class="form-label mt-5" for="close_notes">Catatan</label>
                        <textarea class="form-control" id="close_notes" name="notes" rows="2" maxlength="300" placeholder="Mis. ada uang palsu Rp50.000">{{ old('notes') }}</textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Tutup shift</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <div class="row g-5 mb-6">
            <div class="col-12 col-lg-7">
                <div class="pm-hero pm-hero--slate h-100">
                    <div class="pm-hero__eyebrow">Belum ada shift berjalan</div>
                    <h2 class="pm-hero__title">Buka shift sebelum mulai jualan</h2>
                    <div class="pm-hero__meta mb-5">Hitung uang di laci, lalu catat sebagai modal awal. Penjualan tunai dan pengeluaran laci akan dijumlahkan otomatis sampai shift ditutup.</div>
                    <div class="d-flex flex-column gap-3 mb-5">
                        @foreach (['Hitung uang di laci sebelum toko buka.', 'Catat sebagai modal awal, lalu mulai transaksi di kasir.', 'Saat tutup, hitung lagi uangnya. Selisih dihitung otomatis.'] as $i => $step)
                            <div class="d-flex align-items-center gap-3">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-bold flex-none" style="width: 28px; height: 28px; background: rgba(255,255,255,.16)">{{ $i + 1 }}</span>
                                <span class="pm-hero__meta">{{ $step }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if ($lastClosed)
                        <div class="pm-hero__grid">
                            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Shift terakhir ditutup</div><div class="pm-hero__cell-value">{{ $lastClosed->closed_at?->translatedFormat('d M, H.i') }}</div></div>
                            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Uang akhir</div><div class="pm-hero__cell-value">{{ $rp($lastClosed->actual_cash) }}</div></div>
                            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Selisih</div><div class="pm-hero__cell-value">{{ ($lastClosed->cash_difference > 0 ? '+' : '') . $rp($lastClosed->cash_difference) }}</div></div>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <div class="card pm-card h-100">
                    <div class="card-header border-0 pt-5">
                        <h2 class="pm-card__title pm-accent-green"><span class="pm-dot-icon"><i class="ki-outline ki-wallet"></i></span>Buka shift</h2>
                    </div>
                    <div class="card-body pt-0">
                        <form method="POST" action="{{ route('pos.shifts.open') }}">
                            @csrf
                            <label class="form-label required" for="opening_cash">Modal awal di laci</label>
                            <input type="text" inputmode="numeric" data-money class="form-control form-control-lg @error('opening_cash') is-invalid @enderror" id="opening_cash" name="opening_cash" value="{{ old('opening_cash', $lastClosed?->actual_cash) }}" placeholder="0" required autocomplete="off">
                            @error('opening_cash')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            @error('shift')<div class="text-danger fs-7 mt-2">{{ $message }}</div>@enderror
                            <div class="d-flex flex-wrap gap-2 mt-3" id="open-quick">
                                @foreach ([0, 100000, 200000, 300000, 500000] as $nominal)
                                    <button type="button" class="btn btn-sm btn-light" data-amount="{{ $nominal }}">{{ $rp($nominal) }}</button>
                                @endforeach
                            </div>
                            <label class="form-label mt-5" for="open_notes">Catatan</label>
                            <textarea class="form-control" id="open_notes" name="notes" rows="2" maxlength="300" placeholder="Opsional">{{ old('notes') }}</textarea>
                            <button type="submit" class="btn btn-primary w-100 mt-5"><i class="ki-outline ki-lock-2 fs-3"></i>Buka shift sekarang</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <div class="card pm-card">
        <div class="pm-card__filters">
            <h2 class="pm-card__title pm-accent-blue"><span class="pm-dot-icon"><i class="ki-outline ki-calendar"></i></span>{{ $seeAll ? 'Riwayat shift semua kasir' : 'Riwayat shift saya' }}</h2>
            <form id="shift-filter" class="pm-filter" onsubmit="return false">
                <div>
                    <label class="form-label" for="s-from">Dari tanggal</label>
                    <input type="date" class="form-control" id="s-from" name="date_from" value="{{ today()->subDays(29)->toDateString() }}">
                </div>
                <div>
                    <label class="form-label" for="s-to">Sampai tanggal</label>
                    <input type="date" class="form-control" id="s-to" name="date_to" value="{{ today()->toDateString() }}">
                </div>
                <div>
                    <label class="form-label" for="s-status">Status</label>
                    <select class="form-select" id="s-status" name="status" data-placeholder="Semua status" data-allow-clear>
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\ShiftStatus::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($seeAll)
                    <div>
                        <label class="form-label" for="s-cashier">Kasir</label>
                        <select class="form-select" id="s-cashier" name="cashier" data-placeholder="Semua kasir" data-allow-clear>
                            <option value="">Semua kasir</option>
                            @foreach ($cashiers as $id => $name)
                                <option value="{{ $id }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </form>
        </div>
        <div class="card-body pt-2">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100 pm-table" id="table-shifts">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-125px">Dibuka</th>
                        <th class="min-w-100px">Kasir</th>
                        <th>Status</th>
                        <th class="text-end min-w-100px">Modal awal</th>
                        <th class="text-end min-w-100px">Penjualan</th>
                        <th class="text-end">Pesanan</th>
                        <th class="text-end min-w-100px">Seharusnya</th>
                        <th class="text-end min-w-100px">Uang fisik</th>
                        <th class="text-end min-w-100px">Selisih</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.getElementById('shift-filter');
            var dt = $('#table-shifts').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                searching: true,
                pageLength: 15,
                order: [[0, 'desc']],
                language: Pos.dtLanguage,
                ajax: {
                    url: @json(route('pos.shifts.data')),
                    data: function (d) { new FormData(form).forEach(function (v, k) { d[k] = v; }); }
                },
                columns: [
                    { data: 'opened', name: 'opened_at' },
                    { data: 'cashier', orderable: false },
                    { data: 'status_badge', orderable: false },
                    { data: 'opening', name: 'opening_cash', className: 'text-end' },
                    { data: 'sales', name: 'total_sales', className: 'text-end' },
                    { data: 'orders', name: 'total_orders', className: 'text-end' },
                    { data: 'expected', orderable: false, className: 'text-end' },
                    { data: 'actual', orderable: false, className: 'text-end' },
                    { data: 'difference', name: 'cash_difference', className: 'text-end' },
                    { data: 'action', orderable: false, className: 'text-end' }
                ]
            });
            $(form).on('change', 'input, select', function () { dt.ajax.reload(); });

            var quick = document.getElementById('open-quick');
            if (quick) {
                quick.addEventListener('click', function (e) {
                    var b = e.target.closest('[data-amount]');
                    if (!b) { return; }
                    var v = Number(b.getAttribute('data-amount'));
                    document.getElementById('opening_cash').value = v ? v.toLocaleString('id-ID') : '0';
                });
            }

            @if ($current)
                var expected = {{ (int) $summary['expected_cash'] }};
                var input = document.getElementById('actual_cash');
                var box = document.getElementById('close-diff');
                var label = document.getElementById('close-diff-label');
                var value = document.getElementById('close-diff-value');
                function refreshDiff() {
                    if (input.value.trim() === '') {
                        box.className = 'pm-diff mt-4 d-flex justify-content-between align-items-center';
                        label.textContent = 'Selisih';
                        value.textContent = '–';
                        return;
                    }
                    var diff = Pos.parseNumber(input.value) - expected;
                    box.className = 'pm-diff mt-4 d-flex justify-content-between align-items-center ' + (diff === 0 ? 'pm-diff--ok' : (diff > 0 ? 'pm-diff--over' : 'pm-diff--short'));
                    label.textContent = diff === 0 ? 'Kas sesuai' : (diff > 0 ? 'Lebih' : 'Kurang');
                    value.textContent = (diff > 0 ? '+' : '') + Pos.rupiah(diff);
                }
                input.addEventListener('input', refreshDiff);
                refreshDiff();
                @if ($errors->has('actual_cash'))
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-close-shift')).show();
                @endif
            @endif
        });
    </script>
@endpush
