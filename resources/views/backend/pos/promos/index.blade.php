@extends('backend.layout.app')

@section('title', 'Promo')

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Promo',
        'subtitle' => 'Kode voucher yang dimasukkan kasir saat pembayaran.',
        'actions' => auth()->user()->can('promo.manage')
            ? '<button type="button" class="btn btn-primary" data-crud-create="#form-promo"><i class="ki-outline ki-plus fs-3"></i>Tambah promo</button>'
            : null,
    ])

    <div class="row g-4 mb-5">
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Sedang berjalan', 'value' => $stats['running'], 'icon' => 'ki-discount', 'tone' => 'success', 'hint' => 'Bisa dipakai sekarang'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Terjadwal', 'value' => $stats['scheduled'], 'icon' => 'ki-calendar', 'tone' => 'info', 'hint' => 'Belum dimulai'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Berakhir / nonaktif', 'value' => $stats['ended'], 'icon' => 'ki-timer', 'tone' => 'danger', 'hint' => 'Tidak bisa dipakai'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Total pemakaian', 'value' => number_format($stats['used'], 0, ',', '.'), 'icon' => 'ki-receipt-square', 'tone' => 'warning', 'hint' => 'Dari semua promo'])
        </div>
    </div>

    <div class="card">
        <div class="card-header border-0 pt-5">
            <div class="card-title w-100 w-md-auto">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari nama atau kode" data-table-search aria-label="Cari promo">
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100" id="table-promos">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-200px">Promo</th>
                        <th class="min-w-125px">Potongan</th>
                        <th class="text-end min-w-100px">Min. belanja</th>
                        <th class="min-w-175px">Periode</th>
                        <th class="min-w-100px">Pemakaian</th>
                        <th>Status</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-promo" tabindex="-1" aria-labelledby="modal-promo-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" id="form-promo" action="{{ route('pos.promos.store') }}" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-promo-title" data-modal-title>Tambah promo</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-5">
                        <div class="col-md-7">
                            <label class="form-label required" for="promo-name">Nama promo</label>
                            <input type="text" class="form-control" id="promo-name" name="name" maxlength="120" required placeholder="Mis. Diskon gajian">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label required" for="promo-code">Kode</label>
                            <input type="text" class="form-control" data-uppercase id="promo-code" name="code" maxlength="40" required placeholder="Mis. GAJIAN10" autocomplete="off">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label required" for="promo-type">Jenis potongan</label>
                            <select class="form-select" id="promo-type" name="type" required>
                                @foreach ($types as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label required" for="promo-value">Nilai potongan</label>
                            <div class="input-group">
                                <span class="input-group-text" data-value-prefix>Rp</span>
                                <input type="text" inputmode="numeric" class="form-control" id="promo-value" name="value" required placeholder="0">
                                <span class="input-group-text" data-value-suffix>%</span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="promo-min">Minimal belanja</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control" id="promo-min" name="min_subtotal" data-money placeholder="0">
                            </div>
                            <div class="form-text">Kosongkan bila tanpa syarat.</div>
                        </div>
                        <div class="col-md-6" data-max-discount>
                            <label class="form-label" for="promo-max">Maksimal potongan</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control" id="promo-max" name="max_discount" data-money placeholder="Tanpa batas">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="promo-start">Mulai</label>
                            <input type="datetime-local" class="form-control" id="promo-start" name="starts_at">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="promo-end">Berakhir</label>
                            <input type="datetime-local" class="form-control" id="promo-end" name="ends_at">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="promo-limit">Kuota pemakaian</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="promo-limit" name="usage_limit" min="1" placeholder="Tanpa batas">
                                <span class="input-group-text">kali</span>
                            </div>
                        </div>
                        <div class="col-md-6 d-flex align-items-md-end pb-md-3">
                            <label class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" data-bool checked>
                                <span class="form-check-label">Promo aktif</span>
                            </label>
                        </div>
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
            // Kode selalu huruf besar (placeholder tetap sentence case).
            document.querySelectorAll('[data-uppercase]').forEach(function (el) {
                el.addEventListener('input', function () {
                    var pos = el.selectionStart;
                    el.value = el.value.toUpperCase();
                    el.setSelectionRange(pos, pos);
                });
            });
            var form = document.getElementById('form-promo');
            var $type = $('#promo-type');
            var number = function (v) { return v === null || v === '' || v === undefined ? '' : Number(v).toLocaleString('id-ID'); };

            function syncType() {
                var percent = $type.val() === 'percent';
                form.querySelector('[data-value-prefix]').classList.toggle('d-none', percent);
                form.querySelector('[data-value-suffix]').classList.toggle('d-none', !percent);
                form.querySelector('[data-max-discount]').classList.toggle('d-none', !percent);
                var value = form.querySelector('[name="value"]');
                value.placeholder = percent ? 'Mis. 10' : 'Mis. 5.000';
                value.toggleAttribute('data-money', !percent);
                if (!percent && value.value) { value.value = number(Pos.parseNumber(value.value)); }
            }
            $type.on('change', syncType);

            Pos.crud({
                table: '#table-promos',
                modal: '#modal-promo',
                form: '#form-promo',
                ajax: @json(route('pos.promos.data')),
                createTitle: 'Tambah promo',
                editTitle: 'Ubah promo',
                order: [[0, 'asc']],
                columns: [
                    {
                        data: 'name', name: 'name',
                        render: function (v, t, row) {
                            return '<div class="d-flex flex-column"><span class="fw-semibold text-gray-800">' + Pos.escape(v) + '</span>'
                                + '<span><span class="badge badge-light-primary font-monospace mt-1">' + Pos.escape(row.code || '') + '</span></span></div>';
                        }
                    },
                    {
                        data: 'value', name: 'value', searchable: false,
                        render: function (v, t, row) {
                            if (row.type === 'percent') {
                                return '<span class="fw-semibold">' + v + '%</span>' + (row.max_discount ? '<div class="text-muted fs-7">maks. ' + Pos.rupiah(row.max_discount) + '</div>' : '');
                            }
                            return '<span class="fw-semibold">' + Pos.rupiah(v) + '</span>';
                        }
                    },
                    { data: 'min_subtotal', name: 'min_subtotal', searchable: false, className: 'text-end', render: function (v) { return v > 0 ? Pos.rupiah(v) : '<span class="text-muted">—</span>'; } },
                    {
                        data: 'starts_at', name: 'starts_at', searchable: false,
                        render: function (v, t, row) {
                            if (!v && !row.ends_at) { return '<span class="text-muted">Tanpa batas waktu</span>'; }
                            return '<div class="fs-7"><div>' + (v ? Pos.escape(v) : 'Sekarang') + '</div><div class="text-muted">s.d. ' + (row.ends_at ? Pos.escape(row.ends_at) : 'tanpa batas') + '</div></div>';
                        }
                    },
                    {
                        data: 'used_count', name: 'used_count', searchable: false,
                        render: function (v, t, row) {
                            if (!row.usage_limit) { return '<span class="fw-semibold">' + v + '</span> <span class="text-muted fs-7">/ tanpa batas</span>'; }
                            var pct = Math.min(100, Math.round(v * 100 / row.usage_limit));
                            return '<div class="fs-7 mb-1"><span class="fw-semibold">' + v + '</span> / ' + row.usage_limit + (v >= row.usage_limit ? ' <span class="text-danger">· kuota habis</span>' : '') + '</div>'
                                + '<div class="pos-progress w-100px"><span style="width:' + pct + '%"></span></div>';
                        }
                    },
                    {
                        data: 'status', name: 'is_active', searchable: false,
                        render: function (v) { return '<span class="badge badge-light-' + v.tone + '">' + Pos.escape(v.label) + '</span>'; }
                    },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                onReset: function (form) {
                    form.querySelector('[name="is_active"]').checked = true;
                    $type.val('percent').trigger('change');
                },
                onEdit: function (form, row) {
                    syncType();
                    form.querySelector('[name="value"]').value = row.type === 'percent' ? row.value : number(row.value);
                    form.querySelector('[name="min_subtotal"]').value = row.min_subtotal > 0 ? number(row.min_subtotal) : '';
                    form.querySelector('[name="max_discount"]').value = number(row.max_discount);
                }
            });

            syncType();
        });
    </script>
@endpush
