@extends('backend.layout.app')

@section('title', 'Meja')

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Meja',
        'subtitle' => 'Daftar meja untuk pesanan makan di tempat.',
        'actions' => auth()->user()->can('table.manage')
            ? '<button type="button" class="btn btn-primary" data-crud-create="#form-table"><i class="ki-outline ki-plus fs-3"></i>Tambah meja</button>'
            : null,
    ])

    <div class="row g-4 mb-5">
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Total meja', 'value' => $stats['total'], 'icon' => 'ki-element-4', 'tone' => 'primary', 'hint' => $stats['active'] . ' aktif'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Kapasitas kursi', 'value' => number_format($stats['seats'], 0, ',', '.'), 'icon' => 'ki-people', 'tone' => 'info', 'hint' => 'Dari meja aktif'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Sedang terisi', 'value' => $stats['busy'], 'icon' => 'ki-time', 'tone' => 'warning', 'hint' => 'Ada pesanan berjalan'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Area', 'value' => $areas->count(), 'icon' => 'ki-geolocation', 'tone' => 'success', 'hint' => $areas->isEmpty() ? 'Belum ada area' : $areas->take(3)->implode(', ')])
        </div>
    </div>

    <div class="card">
        <div class="card-header border-0 pt-5">
            <div class="card-title w-100 w-md-auto">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari kode atau area" data-table-search aria-label="Cari meja">
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100" id="table-tables">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-125px">Meja</th>
                        <th class="min-w-125px">Area</th>
                        <th class="text-end">Kapasitas</th>
                        <th>Status</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-table" tabindex="-1" aria-labelledby="modal-table-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="form-table" action="{{ route('pos.tables.store') }}" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-table-title" data-modal-title>Tambah meja</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-5 mb-5">
                        <div class="col-sm-6">
                            <label class="form-label required" for="table-code">Kode meja</label>
                            <input type="text" class="form-control" data-uppercase id="table-code" name="code" maxlength="20" required placeholder="Mis. A1">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label required" for="table-capacity">Kapasitas</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="table-capacity" name="capacity" min="1" max="100" value="4" required>
                                <span class="input-group-text">orang</span>
                            </div>
                        </div>
                    </div>
                    <div class="mb-5">
                        <label class="form-label" for="table-area">Area</label>
                        <input type="text" class="form-control" id="table-area" name="area" maxlength="60" list="table-area-list" placeholder="Mis. Indoor, Teras, Lantai 2" autocomplete="off">
                        <datalist id="table-area-list">
                            @foreach ($areas as $area)
                                <option value="{{ $area }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <label class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" data-bool checked>
                        <span class="form-check-label">Bisa dipilih di kasir</span>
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
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Kode selalu huruf besar (placeholder tetap sentence case).
            document.querySelectorAll('[data-uppercase]').forEach(function (el) {
                el.addEventListener('input', function () {
                    var pos = el.selectionStart;
                    el.value = el.value.toUpperCase();
                    el.setSelectionRange(pos, pos);
                });
            });
            Pos.crud({
                table: '#table-tables',
                modal: '#modal-table',
                form: '#form-table',
                ajax: @json(route('pos.tables.data')),
                createTitle: 'Tambah meja',
                editTitle: 'Ubah meja',
                order: [[0, 'asc']],
                columns: [
                    {
                        data: 'code', name: 'code',
                        render: function (v) {
                            return '<div class="d-flex align-items-center gap-3"><span class="symbol symbol-35px"><span class="symbol-label bg-light-primary text-primary fw-bold fs-7">' + Pos.escape(v) + '</span></span>'
                                + '<span class="fw-semibold text-gray-800">Meja ' + Pos.escape(v) + '</span></div>';
                        }
                    },
                    { data: 'area', name: 'area', render: function (v) { return v ? Pos.escape(v) : '<span class="text-muted">—</span>'; } },
                    { data: 'capacity', name: 'capacity', searchable: false, className: 'text-end', render: function (v) { return v + ' orang'; } },
                    {
                        data: 'is_active', name: 'is_active', searchable: false,
                        render: function (v, t, row) {
                            return v + (row.running_orders_count > 0 ? ' <span class="badge badge-light-warning ms-1">Terisi</span>' : '');
                        }
                    },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                onReset: function (form) {
                    form.querySelector('[name="is_active"]').checked = true;
                    form.querySelector('[name="capacity"]').value = 4;
                }
            });
        });
    </script>
@endpush
