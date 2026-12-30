@extends('backend.layout.app')

@section('title', 'Riwayat pesanan')

@include('backend.pos.partials.module-assets')

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Riwayat pesanan',
        'subtitle' => 'Cari pesanan, cek pembayaran, dan cetak ulang struk.',
        'actions' => auth()->user()->can('view_kasir') && Route::has('pos.cashier')
            ? '<a href="' . route('pos.cashier') . '" class="btn btn-primary"><i class="ki-outline ki-handcart fs-3"></i>Buka kasir</a>'
            : null,
    ])

    <div class="row g-4 mb-5">
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.stat', ['label' => 'Jumlah pesanan', 'value' => '–', 'icon' => 'ki-receipt-square', 'accent' => 'teal', 'id' => 'sum-orders', 'hint' => 'Sesuai filter'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.stat', ['label' => 'Omzet lunas', 'value' => '–', 'icon' => 'ki-wallet', 'accent' => 'green', 'id' => 'sum-revenue', 'hint' => 'Tidak termasuk void'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.stat', ['label' => 'Belum dibayar', 'value' => '–', 'icon' => 'ki-time', 'accent' => 'amber', 'id' => 'sum-unpaid', 'hint' => 'Pesanan masih terbuka'])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.stat', ['label' => 'Dibatalkan', 'value' => '–', 'icon' => 'ki-cross-circle', 'accent' => 'rose', 'id' => 'sum-cancelled', 'hint' => 'Termasuk void'])
        </div>
    </div>

    <div class="card pm-card">
        <div class="pm-card__filters">
            <form id="order-filter" class="pm-filter" onsubmit="return false">
                <div>
                    <label class="form-label" for="f-from">Dari tanggal</label>
                    <input type="date" class="form-control" id="f-from" name="date_from" value="{{ $defaultFrom }}">
                </div>
                <div>
                    <label class="form-label" for="f-to">Sampai tanggal</label>
                    <input type="date" class="form-control" id="f-to" name="date_to" value="{{ $defaultTo }}">
                </div>
                <div>
                    <label class="form-label" for="f-status">Status pesanan</label>
                    <select class="form-select" id="f-status" name="status" data-placeholder="Semua status" data-allow-clear>
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="f-payment">Pembayaran</label>
                    <select class="form-select" id="f-payment" name="payment_status" data-placeholder="Semua pembayaran" data-allow-clear>
                        <option value="">Semua pembayaran</option>
                        @foreach ($paymentStatuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="f-method">Metode bayar</label>
                    <select class="form-select" id="f-method" name="payment_method" data-placeholder="Semua metode" data-allow-clear>
                        <option value="">Semua metode</option>
                        @foreach ($methods as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="f-type">Jenis pesanan</label>
                    <select class="form-select" id="f-type" name="order_type" data-placeholder="Semua jenis" data-allow-clear>
                        <option value="">Semua jenis</option>
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="f-cashier">Kasir</label>
                    <select class="form-select" id="f-cashier" name="cashier" data-placeholder="Semua kasir" data-allow-clear>
                        <option value="">Semua kasir</option>
                        @foreach ($cashiers as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-light flex-grow-1" id="f-reset"><i class="ki-outline ki-arrows-circle fs-4"></i>Atur ulang</button>
                </div>
            </form>
            <div class="position-relative w-100 w-md-350px">
                <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                <input type="search" class="form-control ps-12" placeholder="Cari nota, nama pelanggan, atau nomor antrean" data-table-search aria-label="Cari pesanan">
            </div>
        </div>
        <div class="card-body pt-2">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100 pm-table" id="table-orders">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-125px">Nota</th>
                        <th>Antrean</th>
                        <th class="min-w-100px">Waktu</th>
                        <th class="min-w-125px">Pelanggan / meja</th>
                        <th class="min-w-100px">Jenis</th>
                        <th>Status</th>
                        <th class="min-w-100px">Pembayaran</th>
                        <th class="text-end min-w-100px">Total</th>
                        <th class="min-w-100px">Kasir</th>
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
            var form = document.getElementById('order-filter');
            var defaults = { date_from: @json($defaultFrom), date_to: @json($defaultTo) };

            var dt = $('#table-orders').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                pageLength: 25,
                order: [[2, 'desc']],
                language: Pos.dtLanguage,
                ajax: {
                    url: @json(route('pos.orders.data')),
                    data: function (d) {
                        new FormData(form).forEach(function (value, key) { d[key] = value; });
                    }
                },
                columns: [
                    { data: 'invoice', name: 'invoice_no' },
                    { data: 'queue', name: 'queue_number', searchable: false },
                    { data: 'time', name: 'created_at', searchable: false },
                    { data: 'customer', orderable: false, searchable: false },
                    { data: 'type', orderable: false, searchable: false },
                    { data: 'status_badge', orderable: false, searchable: false },
                    { data: 'payment', orderable: false, searchable: false },
                    { data: 'total_fmt', name: 'total', className: 'text-end', searchable: false },
                    { data: 'cashier_name', orderable: false, searchable: false },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ]
            });

            dt.on('xhr.dt', function (e, settings, json) {
                if (!json || !json.summary) { return; }
                document.getElementById('sum-orders').textContent = Number(json.summary.orders).toLocaleString('id-ID');
                document.getElementById('sum-revenue').textContent = json.summary.revenue;
                document.getElementById('sum-unpaid').textContent = Number(json.summary.unpaid).toLocaleString('id-ID');
                document.getElementById('sum-cancelled').textContent = Number(json.summary.cancelled).toLocaleString('id-ID');
            });

            var search = document.querySelector('[data-table-search]');
            var timer;
            search.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { dt.search(search.value).draw(); }, 300);
            });

            $(form).on('change', 'input, select', function () { dt.ajax.reload(); });

            document.getElementById('f-reset').addEventListener('click', function () {
                form.querySelector('[name="date_from"]').value = defaults.date_from;
                form.querySelector('[name="date_to"]').value = defaults.date_to;
                $(form).find('select').val('').trigger('change.select2');
                dt.ajax.reload();
            });
        });
    </script>
@endpush
