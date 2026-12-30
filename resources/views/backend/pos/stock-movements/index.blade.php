@extends('backend.layout.app')

@section('title', 'Mutasi stok')

@php($canManage = auth()->user()->can('inventory.manage'))

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Mutasi stok',
        'subtitle' => 'Kartu stok bahan: pembelian, pemakaian, terbuang, opname, dan potongan dari penjualan.',
        'actions' => '<a href="' . e(route('pos.ingredients.index')) . '" class="btn btn-light"><i class="ki-outline ki-basket fs-3"></i>Bahan baku</a>'
            . ($canManage ? '<button type="button" class="btn btn-primary" data-stock-open><i class="ki-outline ki-plus fs-3"></i>Catat mutasi</button>' : ''),
    ])

    <div class="row g-4 mb-5">
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Mutasi hari ini', 'value' => number_format($stats['today'], 0, ',', '.'), 'icon' => 'ki-arrow-up-down', 'tone' => 'primary', 'hint' => 'Semua jenis'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Belanja bahan hari ini', 'value' => 'Rp' . number_format($stats['purchases'], 0, ',', '.'), 'icon' => 'ki-handcart', 'tone' => 'success', 'hint' => 'Dari pencatatan pembelian'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Terbuang hari ini', 'value' => number_format($stats['waste'], 0, ',', '.'), 'icon' => 'ki-trash', 'tone' => 'warning', 'hint' => 'Catatan bahan rusak'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Stok menipis', 'value' => number_format($stats['low'], 0, ',', '.'), 'icon' => 'ki-information-2', 'tone' => $stats['low'] > 0 ? 'danger' : 'info', 'hint' => 'Bahan aktif'])
        </div>
    </div>

    <div class="card">
        <div class="card-header border-0 pt-5 gap-3">
            <div class="card-title w-100 w-md-auto m-0">
                <div class="position-relative w-100 w-md-250px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari bahan atau catatan" data-table-search aria-label="Cari mutasi">
                </div>
            </div>
            <div class="card-toolbar w-100 w-md-auto m-0">
                <div class="row g-3 w-100 w-md-auto">
                    <div class="col-12 col-sm-6 col-lg-auto">
                        <div class="w-lg-200px">
                            <select class="form-select" id="filter-ingredient" data-placeholder="Semua bahan" data-allow-clear aria-label="Filter bahan">
                                <option value=""></option>
                                @foreach ($ingredients as $ingredient)
                                    <option value="{{ $ingredient->id }}">{{ $ingredient->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-auto">
                        <div class="w-lg-200px">
                            <select class="form-select" id="filter-type" data-placeholder="Semua jenis" data-allow-clear aria-label="Filter jenis">
                                <option value=""></option>
                                @foreach ($allTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="col-6 col-lg-auto">
                        <input type="date" class="form-control" id="filter-from" aria-label="Dari tanggal" title="Dari tanggal">
                    </div>
                    <div class="col-6 col-lg-auto">
                        <input type="date" class="form-control" id="filter-to" aria-label="Sampai tanggal" title="Sampai tanggal">
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100" id="table-movements">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-100px">Tanggal</th>
                        <th class="min-w-150px">Bahan</th>
                        <th class="min-w-150px">Jenis</th>
                        <th class="text-end min-w-100px">Jumlah</th>
                        <th class="text-end min-w-100px">Stok akhir</th>
                        <th class="text-end min-w-100px">Harga / satuan</th>
                        <th class="min-w-100px">Oleh</th>
                        <th class="min-w-150px">Catatan</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    @if ($canManage)
        @include('backend.pos.stock-movements.partials.modal', ['ingredients' => $ingredients, 'movementTypes' => $movementTypes])
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var tones = { purchase: 'success', usage: 'info', sale: 'primary', 'return': 'primary', adjustment: 'warning', waste: 'danger' };
            var qty = function (v) { return Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 3 }); };
            var $ingredient = $('#filter-ingredient');
            var $type = $('#filter-type');
            var from = document.getElementById('filter-from');
            var to = document.getElementById('filter-to');

            var dt = $('#table-movements').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                pageLength: 25,
                order: [[0, 'desc']],
                ajax: {
                    url: @json(route('pos.stock-movements.data')),
                    data: function (d) {
                        d.ingredient_id = $ingredient.val() || '';
                        d.type = $type.val() || '';
                        d.date_from = from.value;
                        d.date_to = to.value;
                    }
                },
                columns: [
                    { data: 'created_at', name: 'created_at', searchable: false, render: function (v, t, row) { return '<div>' + Pos.escape(row.date) + '</div><div class="text-muted fs-7">' + Pos.escape(row.time) + '</div>'; } },
                    { data: 'ingredient_name', orderable: false, searchable: false, render: function (v) { return '<span class="fw-semibold text-gray-800">' + Pos.escape(v || 'Bahan terhapus') + '</span>'; } },
                    { data: 'type_label', name: 'type', searchable: false, render: function (v, t, row) { return '<span class="badge badge-light-' + (tones[row.type] || 'secondary') + '">' + Pos.escape(v) + '</span>'; } },
                    {
                        data: 'quantity', name: 'quantity', searchable: false, className: 'text-end',
                        render: function (v, t, row) {
                            var n = Number(v);
                            return '<span class="fw-bold ' + (n < 0 ? 'text-danger' : 'text-success') + '">' + (n > 0 ? '+' : '') + qty(n) + '</span> <span class="text-muted">' + Pos.escape(row.unit || '') + '</span>';
                        }
                    },
                    { data: 'stock_after', name: 'stock_after', searchable: false, className: 'text-end', render: function (v, t, row) { return qty(v) + ' <span class="text-muted">' + Pos.escape(row.unit || '') + '</span>'; } },
                    { data: 'unit_cost', name: 'unit_cost', searchable: false, className: 'text-end', render: function (v) { return v === null ? '<span class="text-muted">—</span>' : 'Rp' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }); } },
                    { data: 'user_name', orderable: false, searchable: false, render: function (v) { return v ? Pos.escape(v) : '<span class="text-muted">Sistem</span>'; } },
                    { data: 'notes', name: 'notes', orderable: false, render: function (v) { return v ? '<span class="text-gray-700">' + Pos.escape(v) + '</span>' : '<span class="text-muted">—</span>'; } }
                ]
            });

            var search = document.querySelector('[data-table-search]');
            var timer;
            search.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { dt.search(search.value).draw(); }, 300);
            });

            $ingredient.add($type).on('change', function () { dt.ajax.reload(); });
            [from, to].forEach(function (el) { el.addEventListener('change', function () { dt.ajax.reload(); }); });

            document.addEventListener('pos:stock-recorded', function () { dt.ajax.reload(null, false); });
        });
    </script>
@endpush
