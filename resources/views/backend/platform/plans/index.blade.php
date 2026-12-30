@extends('backend.layout.app')

@section('title', 'Paket langganan')

@include('backend.pos.partials.module-assets')

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Paket langganan',
        'subtitle' => 'Harga, kuota, dan modul yang dibuka setiap paket. Perubahan langsung berlaku untuk toko yang memakai paket ini.',
        'actions' => '<button type="button" class="btn btn-primary" data-crud-create="#form-plan"><i class="ki-outline ki-plus fs-3"></i>Tambah paket</button>',
    ])

    <div class="card pm-card">
        <div class="card-header border-0 pt-5">
            <div class="card-title w-100 w-md-auto">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari paket" data-table-search aria-label="Cari paket">
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100 pm-table" id="table-plans">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-200px">Paket</th>
                        <th class="text-end min-w-100px">Harga / bulan</th>
                        <th class="min-w-125px">Kuota</th>
                        <th>Modul</th>
                        <th class="text-end">Toko</th>
                        <th class="text-end">Urutan</th>
                        <th>Status</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-plan" tabindex="-1" aria-labelledby="modal-plan-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <form class="modal-content" id="form-plan" action="{{ route('platform.plans.store') }}" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-plan-title" data-modal-title>Tambah paket</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12 col-md-4">
                            <label class="form-label required" for="plan-code">Kode</label>
                            <input type="text" class="form-control" id="plan-code" name="code" maxlength="40" required placeholder="mis. basic">
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label required" for="plan-name">Nama paket</label>
                            <input type="text" class="form-control" id="plan-name" name="name" maxlength="80" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="plan-tagline">Tagline</label>
                            <input type="text" class="form-control" id="plan-tagline" name="tagline" maxlength="255" placeholder="Satu kalimat singkat untuk halaman harga">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label required" for="plan-price">Harga per bulan (Rp)</label>
                            <input type="text" inputmode="numeric" data-money class="form-control" id="plan-price" name="price_monthly" required>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="plan-users">Batas staf</label>
                            <input type="number" class="form-control" id="plan-users" name="max_users" min="0" value="0">
                            <div class="form-text">0 = tanpa batas</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <label class="form-label" for="plan-products">Batas produk</label>
                            <input type="number" class="form-control" id="plan-products" name="max_products" min="0" value="0">
                            <div class="form-text">0 = tanpa batas</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="plan-modules">Modul yang dibuka</label>
                            <select class="form-select" id="plan-modules" name="modules[]" multiple data-placeholder="Pilih modul">
                                @foreach ($modules as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="mt-2 d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-light" id="modules-all">Pilih semua</button>
                                <button type="button" class="btn btn-sm btn-light" id="modules-none">Kosongkan</button>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="plan-features">Poin fitur</label>
                            <textarea class="form-control" id="plan-features" name="features_text" rows="4" placeholder="Satu poin per baris"></textarea>
                            <div class="form-text">Ditampilkan sebagai daftar centang di halaman langganan.</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="plan-sort">Urutan</label>
                            <input type="number" class="form-control" id="plan-sort" name="sort_order" min="0" value="0">
                        </div>
                        <div class="col-12 col-md-9 d-flex flex-wrap gap-5 align-items-end pb-2">
                            <label class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" data-bool checked>
                                <span class="form-check-label">Aktif</span>
                            </label>
                            <label class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_featured" value="1" data-bool>
                                <span class="form-check-label">Unggulan</span>
                            </label>
                            <label class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_contact_only" value="1" data-bool>
                                <span class="form-check-label">Hanya lewat kontak</span>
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
            var modules = $('#plan-modules');
            Pos.crud({
                table: '#table-plans',
                modal: '#modal-plan',
                form: '#form-plan',
                ajax: @json(route('platform.plans.data')),
                createTitle: 'Tambah paket',
                editTitle: 'Ubah paket',
                order: [[5, 'asc']],
                columns: [
                    { data: 'plan', name: 'name' },
                    { data: 'price', name: 'price_monthly', className: 'text-end', searchable: false },
                    { data: 'quota', orderable: false, searchable: false },
                    { data: 'modules_list', orderable: false, searchable: false },
                    { data: 'tenants_count', orderable: false, searchable: false, className: 'text-end' },
                    { data: 'sort_order', name: 'sort_order', className: 'text-end', searchable: false },
                    { data: 'status', orderable: false, searchable: false },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                onReset: function (form) {
                    form.querySelector('[name="is_active"]').checked = true;
                    modules.val([]).trigger('change');
                },
                onEdit: function (form, row) {
                    modules.val(row.modules || []).trigger('change');
                }
            });
            document.getElementById('modules-all').addEventListener('click', function () {
                modules.val(modules.find('option').map(function () { return this.value; }).get()).trigger('change');
            });
            document.getElementById('modules-none').addEventListener('click', function () { modules.val([]).trigger('change'); });
        });
    </script>
@endpush
