@extends('backend.layout.app')

@section('title', 'Toko pelanggan')

@include('backend.pos.partials.module-assets')

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Toko pelanggan',
        'subtitle' => 'Semua toko yang memakai Nusaraksa POS, status langganannya, dan aktivitas hari ini.',
        'actions' => '<button type="button" class="btn btn-primary" data-crud-create="#form-tenant"><i class="ki-outline ki-plus fs-3"></i>Daftarkan toko</button>',
    ])

    <div class="row g-4 mb-6">
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Total toko', 'value' => number_format($counts['total'], 0, ',', '.'), 'icon' => 'ki-shop', 'accent' => 'teal'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Berlangganan', 'value' => number_format($counts['active'], 0, ',', '.'), 'icon' => 'ki-crown', 'accent' => 'green'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Masa coba', 'value' => number_format($counts['trial'], 0, ',', '.'), 'icon' => 'ki-timer', 'accent' => 'blue'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Kedaluwarsa / dibekukan', 'value' => number_format($counts['inactive'], 0, ',', '.'), 'icon' => 'ki-lock', 'accent' => 'rose'])</div>
    </div>

    <div class="card pm-card">
        <div class="pm-card__filters">
            <form id="tenant-filter" class="pm-filter" onsubmit="return false">
                <div>
                    <label class="form-label" for="t-search">Cari</label>
                    <div class="position-relative">
                        <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                        <input type="search" class="form-control ps-12" id="t-search" placeholder="Nama, kode, kota, email" data-table-search>
                    </div>
                </div>
                <div>
                    <label class="form-label" for="t-status">Status</label>
                    <select class="form-select" id="t-status" name="status" data-placeholder="Semua status" data-allow-clear>
                        <option value="">Semua status</option>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="t-plan">Paket</label>
                    <select class="form-select" id="t-plan" name="plan_id" data-placeholder="Semua paket" data-allow-clear>
                        <option value="">Semua paket</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-check form-switch form-check-custom form-check-solid mb-3">
                        <input class="form-check-input" type="checkbox" name="expiring" value="1">
                        <span class="form-check-label">Berakhir dalam 7 hari</span>
                    </label>
                </div>
            </form>
        </div>
        <div class="card-body pt-2">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100 pm-table" id="table-tenants">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-200px">Toko</th>
                        <th>Kota</th>
                        <th>Paket</th>
                        <th>Status</th>
                        <th class="min-w-125px">Akses sampai</th>
                        <th class="text-end">Staf</th>
                        <th class="text-end min-w-100px">Pesanan hari ini</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-tenant" tabindex="-1" aria-labelledby="modal-tenant-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" id="form-tenant" action="{{ route('platform.tenants.store') }}" novalidate autocomplete="off">
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-tenant-title" data-modal-title>Daftarkan toko</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="fw-semibold text-gray-900 mb-3">Data toko</div>
                    <div class="row g-4 mb-6">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="tn-name">Nama toko</label>
                            <input type="text" class="form-control" id="tn-name" name="name" maxlength="120" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="tn-type">Jenis usaha</label>
                            <select class="form-select" id="tn-type" name="business_type" required>
                                @foreach ($businessTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="tn-phone">Telepon</label>
                            <input type="text" inputmode="tel" class="form-control" id="tn-phone" name="phone" maxlength="30">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="tn-city">Kota</label>
                            <input type="text" class="form-control" id="tn-city" name="city" maxlength="80">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="tn-plan">Paket</label>
                            <select class="form-select" id="tn-plan" name="plan_id" data-placeholder="Paket bawaan">
                                <option value="">Paket bawaan</option>
                                @foreach ($plans->where('is_active', true) as $plan)
                                    <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="fw-semibold text-gray-900 mb-3">Akun pemilik</div>
                    <div class="row g-4">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="tn-owner">Nama pemilik</label>
                            <input type="text" class="form-control" id="tn-owner" name="owner_name" maxlength="100" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="tn-email">Email pemilik</label>
                            <input type="email" class="form-control" id="tn-email" name="owner_email" maxlength="150" required autocomplete="off">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="tn-password">Kata sandi awal</label>
                            <input type="text" class="form-control" id="tn-password" name="owner_password" required autocomplete="new-password">
                            <div class="form-text">Minimal 8 karakter, berisi huruf dan angka. Minta pemilik menggantinya setelah login.</div>
                        </div>
                    </div>
                    <div class="alert alert-info mt-6 mb-0">Toko baru mendapat masa coba 14 hari. Aktivasi langganan bisa dilakukan dari halaman detail toko.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Daftarkan</span>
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
            var filter = document.getElementById('tenant-filter');
            var dt = Pos.crud({
                table: '#table-tenants',
                modal: '#modal-tenant',
                form: '#form-tenant',
                ajax: {
                    url: @json(route('platform.tenants.data')),
                    data: function (d) {
                        d.status = filter.querySelector('[name="status"]').value;
                        d.plan_id = filter.querySelector('[name="plan_id"]').value;
                        d.expiring = filter.querySelector('[name="expiring"]').checked ? '1' : '';
                    }
                },
                createTitle: 'Daftarkan toko',
                order: [],
                columns: [
                    { data: 'store', name: 'name' },
                    { data: 'city', name: 'city', searchable: false },
                    { data: 'plan_name', orderable: false, searchable: false },
                    { data: 'status_badge', orderable: false, searchable: false },
                    { data: 'ends', orderable: false, searchable: false },
                    { data: 'users_count', orderable: false, searchable: false, className: 'text-end' },
                    { data: 'orders_today_fmt', orderable: false, searchable: false, className: 'text-end' },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                onSaved: function (res) { if (res.redirect) { window.location.href = res.redirect; } }
            });
            $(filter).on('change', 'input, select', function (e) {
                if (e.target.type === 'search') { return; }
                dt.ajax.reload();
            });
        });
    </script>
@endpush
