@extends('backend.layout.app')

@section('title', 'Bahan baku')

@php($canManage = auth()->user()->can('inventory.manage'))

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Bahan baku',
        'subtitle' => 'Stok bahan terpotong otomatis dari resep setiap ada penjualan.',
        'actions' => $canManage
            ? '<a href="' . e(route('pos.stock-movements.index')) . '" class="btn btn-light"><i class="ki-outline ki-arrow-up-down fs-3"></i>Mutasi stok</a>'
              . '<button type="button" class="btn btn-primary" data-crud-create="#form-ingredient"><i class="ki-outline ki-plus fs-3"></i>Tambah bahan</button>'
            : '<a href="' . e(route('pos.stock-movements.index')) . '" class="btn btn-light"><i class="ki-outline ki-arrow-up-down fs-3"></i>Mutasi stok</a>',
    ])

    <div class="row g-4 mb-5">
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Jumlah bahan', 'value' => $stats['total'], 'icon' => 'ki-basket', 'tone' => 'primary', 'hint' => $stats['active'] . ' aktif'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Stok menipis', 'value' => $stats['low'], 'icon' => 'ki-information-2', 'tone' => $stats['low'] > 0 ? 'danger' : 'success', 'hint' => $stats['low'] > 0 ? 'Perlu belanja ulang' : 'Semua stok aman'])
        </div>
        <div class="col-12 col-xl-6">
            @include('backend.pos.partials.master-stat', ['label' => 'Nilai persediaan', 'value' => 'Rp' . number_format($stats['value'], 0, ',', '.'), 'icon' => 'ki-wallet', 'tone' => 'warning', 'hint' => 'Stok × harga rata-rata per satuan'])
        </div>
    </div>

    <div class="card">
        <div class="card-header border-0 pt-5">
            <div class="card-title w-100 w-md-auto">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari bahan" data-table-search aria-label="Cari bahan">
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100" id="table-ingredients">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-175px">Bahan</th>
                        <th class="text-end min-w-125px">Stok</th>
                        <th class="text-end min-w-100px">Minimum</th>
                        <th class="text-end min-w-125px">Harga / satuan</th>
                        <th class="text-end min-w-125px">Nilai stok</th>
                        <th>Status</th>
                        <th class="text-end min-w-175px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-ingredient" tabindex="-1" aria-labelledby="modal-ingredient-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="form-ingredient" action="{{ route('pos.ingredients.store') }}" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-ingredient-title" data-modal-title>Tambah bahan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-5 mb-5">
                        <div class="col-sm-7">
                            <label class="form-label required" for="ingredient-name">Nama bahan</label>
                            <input type="text" class="form-control" id="ingredient-name" name="name" maxlength="120" required placeholder="Mis. Susu UHT">
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label required" for="ingredient-unit">Satuan</label>
                            <select class="form-select" id="ingredient-unit" name="unit" data-native required>
                                @foreach ($units as $unit)
                                    <option value="{{ $unit }}">{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-5 mb-5">
                        <div class="col-sm-6">
                            <label class="form-label" for="ingredient-min">Stok minimum</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="ingredient-min" name="min_stock" min="0" step="any" placeholder="0">
                                <span class="input-group-text" data-unit-label>gram</span>
                            </div>
                            <div class="form-text">Tandai merah bila stok di bawah angka ini.</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="ingredient-cost">Harga per satuan</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="ingredient-cost" name="cost_per_unit" min="0" step="0.01" placeholder="0">
                            </div>
                            <div class="form-text">Dipakai menghitung HPP resep.</div>
                        </div>
                    </div>
                    <div class="mb-5" data-initial-stock>
                        <label class="form-label" for="ingredient-initial">Stok awal</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="ingredient-initial" name="initial_stock" min="0" step="any" placeholder="0">
                            <span class="input-group-text" data-unit-label>gram</span>
                        </div>
                        <div class="form-text">Dicatat sebagai pembelian. Setelah ini stok diubah lewat tombol catat stok.</div>
                    </div>
                    <label class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" data-bool checked>
                        <span class="form-check-label">Bahan aktif</span>
                    </label>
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

    @if ($canManage)
        @include('backend.pos.stock-movements.partials.modal', ['ingredients' => $ingredients, 'movementTypes' => $movementTypes])
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var form = document.getElementById('form-ingredient');
            var $unit = $('#ingredient-unit');
            var qty = function (v) { return Number(v || 0).toLocaleString('id-ID', { maximumFractionDigits: 3 }); };

            // Satuan: pilih dari daftar atau ketik satuan sendiri.
            $unit.select2({
                tags: true,
                width: '100%',
                dropdownParent: $('#modal-ingredient'),
                placeholder: 'Pilih atau ketik',
                createTag: function (params) {
                    var term = $.trim(params.term).toLowerCase();
                    return term === '' ? null : { id: term, text: term, newTag: true };
                },
                language: {
                    noResults: function () { return 'Ketik satuan baru'; }
                }
            });
            $unit.on('change', function () {
                form.querySelectorAll('[data-unit-label]').forEach(function (el) { el.textContent = $unit.val() || 'satuan'; });
            });

            function setUnit(value) {
                if (value && !$unit.find('option').filter(function () { return this.value === value; }).length) {
                    $unit.append(new Option(value, value, false, false));
                }
                $unit.val(value || 'gram').trigger('change');
            }

            var dt = Pos.crud({
                table: '#table-ingredients',
                modal: '#modal-ingredient',
                form: '#form-ingredient',
                ajax: @json(route('pos.ingredients.data')),
                createTitle: 'Tambah bahan',
                editTitle: 'Ubah bahan',
                order: [[0, 'asc']],
                columns: [
                    {
                        data: 'name', name: 'name',
                        render: function (v, t, row) {
                            var used = row.products_count > 0 ? 'Dipakai di ' + row.products_count + ' resep' : 'Belum dipakai resep';
                            return '<div class="d-flex flex-column"><span class="fw-semibold text-gray-800">' + Pos.escape(v) + '</span><span class="text-muted fs-7">' + used + '</span></div>';
                        }
                    },
                    {
                        data: 'stock', name: 'stock', searchable: false, className: 'text-end',
                        render: function (v, t, row) {
                            var html = '<span class="fw-bold ' + (row.is_low ? 'text-danger' : 'text-gray-800') + '">' + qty(v) + '</span> <span class="text-muted">' + Pos.escape(row.unit) + '</span>';
                            return html + (row.is_low ? '<div><span class="badge badge-light-danger mt-1">Menipis</span></div>' : '');
                        }
                    },
                    { data: 'min_stock', name: 'min_stock', searchable: false, className: 'text-end', render: function (v, t, row) { return qty(v) + ' <span class="text-muted">' + Pos.escape(row.unit) + '</span>'; } },
                    { data: 'cost_per_unit', name: 'cost_per_unit', searchable: false, className: 'text-end', render: function (v, t, row) { return 'Rp' + Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' <span class="text-muted fs-7">/ ' + Pos.escape(row.unit) + '</span>'; } },
                    { data: 'stock_value', name: 'stock_value', searchable: false, className: 'text-end', render: function (v) { return '<span class="fw-semibold">' + Pos.rupiah(v) + '</span>'; } },
                    {
                        data: 'is_active', name: 'is_active', searchable: false,
                        render: function (v) { return v ? '<span class="badge badge-light-success">Aktif</span>' : '<span class="badge badge-light">Nonaktif</span>'; }
                    },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                onReset: function (form) {
                    form.querySelector('[name="is_active"]').checked = true;
                    form.querySelector('[data-initial-stock]').classList.remove('d-none');
                    form.querySelector('[name="initial_stock"]').disabled = false;
                    setUnit('gram');
                },
                onEdit: function (form, row) {
                    form.querySelector('[data-initial-stock]').classList.add('d-none');
                    form.querySelector('[name="initial_stock"]').disabled = true;
                    setUnit(row.unit);
                }
            });

            document.addEventListener('pos:stock-recorded', function () { dt.ajax.reload(null, false); });

            setUnit('gram');
        });
    </script>
@endpush
