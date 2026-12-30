@extends('backend.layout.app')

@section('title', 'Pengeluaran')

@php
    $canManage = auth()->user()->can('expense.manage');
    $rp = fn ($v) => 'Rp' . number_format((int) $v, 0, ',', '.');
@endphp

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Pengeluaran',
        'subtitle' => 'Biaya operasional toko. Yang diambil dari laci kas ikut dihitung saat tutup shift.',
        'actions' => $canManage
            ? '<button type="button" class="btn btn-primary" data-crud-create="#form-expense"><i class="ki-outline ki-plus fs-3"></i>Catat pengeluaran</button>'
            : null,
    ])

    <div class="row g-4 mb-5">
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Hari ini', 'value' => $rp($stats['today']), 'icon' => 'ki-calendar-tick', 'tone' => 'primary', 'hint' => now()->translatedFormat('d F Y')])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Bulan ini', 'value' => $rp($stats['month']), 'icon' => 'ki-chart-simple', 'tone' => 'info', 'hint' => now()->translatedFormat('F Y')])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Dari laci kas hari ini', 'value' => $rp($stats['drawer']), 'icon' => 'ki-dollar', 'tone' => 'warning', 'hint' => 'Mengurangi kas shift'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Terbesar bulan ini', 'value' => $stats['top'] ?? '—', 'icon' => 'ki-tag', 'tone' => 'danger', 'hint' => 'Kategori pengeluaran'])
        </div>
    </div>

    <div class="card">
        <div class="card-header border-0 pt-5 gap-3">
            <div class="card-title w-100 w-md-auto m-0">
                <div class="position-relative w-100 w-md-250px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari keterangan" data-table-search aria-label="Cari pengeluaran">
                </div>
            </div>
            <div class="card-toolbar w-100 w-md-auto m-0">
                <div class="row g-3 w-100 w-md-auto">
                    <div class="col-12 col-sm-4 col-lg-auto">
                        <div class="w-lg-200px">
                            <select class="form-select" id="filter-category" data-placeholder="Semua kategori" data-allow-clear aria-label="Filter kategori">
                                <option value=""></option>
                                @foreach ($categories as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-6 col-sm-4 col-lg-auto">
                        <input type="date" class="form-control" id="filter-from" value="{{ now()->startOfMonth()->toDateString() }}" aria-label="Dari tanggal" title="Dari tanggal">
                    </div>
                    <div class="col-6 col-sm-4 col-lg-auto">
                        <input type="date" class="form-control" id="filter-to" value="{{ now()->toDateString() }}" aria-label="Sampai tanggal" title="Sampai tanggal">
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 rounded bg-light-primary px-4 py-3 mb-4">
                <span class="text-gray-700 fs-6"><i class="ki-outline ki-calculator fs-4 text-primary me-1"></i>Total periode terpilih</span>
                <span class="fs-3 fw-bold text-gray-900 pos-num" data-expense-total>Rp0</span>
            </div>
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100" id="table-expenses">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-100px">Tanggal</th>
                        <th class="min-w-125px">Kategori</th>
                        <th class="min-w-200px">Keterangan</th>
                        <th class="text-end min-w-100px">Jumlah</th>
                        <th class="min-w-100px">Dicatat oleh</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-expense" tabindex="-1" aria-labelledby="modal-expense-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="form-expense" action="{{ route('pos.expenses.store') }}" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-expense-title" data-modal-title>Catat pengeluaran</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-5 mb-5">
                        <div class="col-sm-6">
                            <label class="form-label required" for="expense-category">Kategori</label>
                            <select class="form-select" id="expense-category" name="category" required>
                                @foreach ($categories as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label required" for="expense-date">Tanggal</label>
                            <input type="date" class="form-control" id="expense-date" name="spent_at" max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" required>
                        </div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label required" for="expense-description">Keterangan</label>
                        <input type="text" class="form-control" id="expense-description" name="description" maxlength="255" required placeholder="Mis. Beli gas elpiji 2 tabung">
                    </div>
                    <div class="mb-5">
                        <label class="form-label required" for="expense-amount">Jumlah</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" class="form-control" id="expense-amount" name="amount" data-money required placeholder="0">
                        </div>
                    </div>
                    <div class="rounded border border-dashed border-gray-300 p-4">
                        <label class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" name="from_cash_drawer" value="1" data-bool>
                            <span class="form-check-label">
                                <span class="d-block fw-semibold text-gray-800">Diambil dari laci kas</span>
                                <span class="d-block text-muted fs-7">
                                    @if ($shift)
                                        Masuk ke shift Anda yang berjalan sejak {{ $shift->opened_at->format('H:i') }}.
                                    @else
                                        Butuh shift kasir yang sedang berjalan.
                                    @endif
                                </span>
                            </span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Simpan</span>
                        <span class="indicator-progress">Menyimpan… <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var tones = { ingredients: 'success', salary: 'primary', utilities: 'info', rent: 'warning', supplies: 'dark', marketing: 'danger', other: 'secondary' };
            var today = @json(now()->toDateString());
            var $category = $('#filter-category');
            var from = document.getElementById('filter-from');
            var to = document.getElementById('filter-to');
            var totalEl = document.querySelector('[data-expense-total]');

            var dt = Pos.crud({
                table: '#table-expenses',
                modal: '#modal-expense',
                form: '#form-expense',
                ajax: {
                    url: @json(route('pos.expenses.data')),
                    data: function (d) {
                        d.category = $category.val() || '';
                        d.date_from = from.value;
                        d.date_to = to.value;
                    }
                },
                createTitle: 'Catat pengeluaran',
                editTitle: 'Ubah pengeluaran',
                order: [[0, 'desc']],
                columns: [
                    { data: 'spent_at', name: 'spent_at', searchable: false, render: function (v, t, row) { return Pos.escape(row.date); } },
                    { data: 'category_label', name: 'category', searchable: false, render: function (v, t, row) { return '<span class="badge badge-light-' + (tones[row.category] || 'secondary') + '">' + Pos.escape(v) + '</span>'; } },
                    {
                        data: 'description', name: 'description',
                        render: function (v, t, row) {
                            return '<span class="text-gray-800">' + Pos.escape(v) + '</span>'
                                + (row.from_cash_drawer ? ' <span class="badge badge-light-warning ms-1"><i class="ki-outline ki-dollar fs-7 text-warning me-1"></i>Laci kas</span>' : '');
                        }
                    },
                    { data: 'amount', name: 'amount', searchable: false, className: 'text-end', render: function (v) { return '<span class="fw-semibold">' + Pos.rupiah(v) + '</span>'; } },
                    { data: 'user_name', orderable: false, searchable: false, render: function (v) { return v ? Pos.escape(v) : '<span class="text-muted">—</span>'; } },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                onReset: function (form) {
                    form.querySelector('[name="spent_at"]').value = today;
                    form.querySelector('[name="from_cash_drawer"]').checked = false;
                },
                onEdit: function (form, row) {
                    form.querySelector('[name="amount"]').value = Number(row.amount).toLocaleString('id-ID');
                }
            });

            dt.on('xhr', function () {
                var json = dt.ajax.json();
                totalEl.textContent = Pos.rupiah(json && json.total ? json.total : 0);
            });

            $category.on('change', function () { dt.ajax.reload(); });
            [from, to].forEach(function (el) { el.addEventListener('change', function () { dt.ajax.reload(); }); });

            // Dari laci kas berarti hari ini.
            var drawer = document.querySelector('#form-expense [name="from_cash_drawer"]');
            drawer.addEventListener('change', function () {
                if (drawer.checked) { document.querySelector('#form-expense [name="spent_at"]').value = today; }
            });
        });
    </script>
@endpush
