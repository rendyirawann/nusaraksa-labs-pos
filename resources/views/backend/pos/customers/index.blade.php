@extends('backend.layout.app')

@section('title', 'Pelanggan')

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Pelanggan',
        'subtitle' => 'Data pelanggan dan riwayat belanjanya di toko.',
        'actions' => auth()->user()->can('customer.manage')
            ? '<button type="button" class="btn btn-primary" data-crud-create="#form-customer"><i class="ki-outline ki-plus fs-3"></i>Tambah pelanggan</button>'
            : null,
    ])

    <div class="row g-4 mb-5">
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Total pelanggan', 'value' => number_format($stats['total'], 0, ',', '.'), 'icon' => 'ki-profile-user', 'tone' => 'primary', 'hint' => 'Terdaftar di toko'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Aktif 30 hari', 'value' => number_format($stats['active'], 0, ',', '.'), 'icon' => 'ki-heart', 'tone' => 'danger', 'hint' => 'Belanja sebulan terakhir'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Baru bulan ini', 'value' => number_format($stats['new'], 0, ',', '.'), 'icon' => 'ki-user-tick', 'tone' => 'success', 'hint' => now()->translatedFormat('F Y')])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', ['label' => 'Rata-rata per pesanan', 'value' => 'Rp' . number_format($stats['average'], 0, ',', '.'), 'icon' => 'ki-wallet', 'tone' => 'warning', 'hint' => 'Dari pelanggan terdaftar'])
        </div>
    </div>

    <div class="card">
        <div class="card-header border-0 pt-5">
            <div class="card-title w-100 w-md-auto">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari nama, HP, atau email" data-table-search aria-label="Cari pelanggan">
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100" id="table-customers">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-200px">Pelanggan</th>
                        <th class="text-end">Pesanan</th>
                        <th class="text-end min-w-125px">Total belanja</th>
                        <th class="min-w-150px">Terakhir belanja</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-customer" tabindex="-1" aria-labelledby="modal-customer-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="form-customer" action="{{ route('pos.customers.store') }}" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-customer-title" data-modal-title>Tambah pelanggan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-5">
                        <label class="form-label required" for="customer-name">Nama</label>
                        <input type="text" class="form-control" id="customer-name" name="name" maxlength="120" required placeholder="Nama pelanggan">
                    </div>
                    <div class="row g-5 mb-5">
                        <div class="col-sm-6">
                            <label class="form-label" for="customer-phone">Nomor HP</label>
                            <input type="tel" inputmode="tel" class="form-control" id="customer-phone" name="phone" maxlength="30" placeholder="08xxxxxxxxxx" autocomplete="off">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="customer-email">Email</label>
                            <input type="email" class="form-control" id="customer-email" name="email" maxlength="255" placeholder="Opsional" autocomplete="off">
                        </div>
                    </div>
                    <div>
                        <label class="form-label" for="customer-notes">Catatan</label>
                        <textarea class="form-control" id="customer-notes" name="notes" rows="3" maxlength="500" placeholder="Mis. alergi kacang, suka kurang manis"></textarea>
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
            var tones = ['primary', 'success', 'warning', 'info', 'danger'];

            Pos.crud({
                table: '#table-customers',
                modal: '#modal-customer',
                form: '#form-customer',
                ajax: @json(route('pos.customers.data')),
                createTitle: 'Tambah pelanggan',
                editTitle: 'Ubah pelanggan',
                order: [[2, 'desc']],
                columns: [
                    {
                        data: 'name', name: 'name',
                        render: function (v, t, row) {
                            var tone = tones[row.id % tones.length];
                            var contact = [row.phone, row.email].filter(Boolean).map(Pos.escape).join(' · ');
                            return '<div class="d-flex align-items-center gap-3">'
                                + '<span class="symbol symbol-40px"><span class="symbol-label bg-light-' + tone + ' text-' + tone + ' fw-bold">' + Pos.escape(String(v || '?').charAt(0).toUpperCase()) + '</span></span>'
                                + '<div class="d-flex flex-column min-w-0"><span class="fw-semibold text-gray-800">' + Pos.escape(v) + '</span>'
                                + '<span class="text-muted fs-7">' + (contact || 'Tanpa kontak') + '</span></div></div>';
                        }
                    },
                    { data: 'total_orders', name: 'total_orders', searchable: false, className: 'text-end', render: function (v) { return Number(v).toLocaleString('id-ID'); } },
                    { data: 'total_spent', name: 'total_spent', searchable: false, className: 'text-end', render: function (v) { return '<span class="fw-semibold">' + Pos.rupiah(v) + '</span>'; } },
                    {
                        data: 'last_order_at', name: 'last_order_at', searchable: false,
                        render: function (v, t, row) {
                            return v ? '<div>' + Pos.escape(row.last_order_human) + '</div><div class="text-muted fs-7">' + Pos.escape(v) + '</div>' : '<span class="text-muted">Belum pernah</span>';
                        }
                    },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ]
            });
        });
    </script>
@endpush
