@extends('backend.layout.app')

@section('title', 'Kategori')

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Kategori',
        'subtitle' => 'Kelompok menu yang tampil sebagai tab di layar kasir.',
        'actions' => auth()->user()->can('product.manage')
            ? '<button type="button" class="btn btn-primary" data-crud-create="#form-category"><i class="ki-outline ki-plus fs-3"></i>Tambah kategori</button>'
            : null,
    ])

    <div class="card">
        <div class="card-header border-0 pt-5">
            <div class="card-title w-100 w-md-auto">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari kategori" data-table-search aria-label="Cari kategori">
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100" id="table-categories">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th>Nama</th>
                        <th class="text-end">Produk</th>
                        <th class="text-end">Urutan</th>
                        <th>Status</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-category" tabindex="-1" aria-labelledby="modal-category-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="form-category" action="{{ route('pos.categories.store') }}" novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-category-title" data-modal-title>Tambah kategori</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-5">
                        <label class="form-label required" for="category-name">Nama kategori</label>
                        <input type="text" class="form-control" id="category-name" name="name" maxlength="60" required placeholder="Mis. Kopi">
                    </div>
                    <div class="mb-5">
                        <label class="form-label" for="category-sort">Urutan tampil</label>
                        <input type="number" class="form-control" id="category-sort" name="sort_order" min="0" value="0">
                        <div class="form-text">Angka kecil tampil lebih dulu di kasir.</div>
                    </div>
                    <label class="form-check form-switch form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" data-bool checked>
                        <span class="form-check-label">Tampilkan di kasir</span>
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
            Pos.crud({
                table: '#table-categories',
                modal: '#modal-category',
                form: '#form-category',
                ajax: @json(route('pos.categories.data')),
                createTitle: 'Tambah kategori',
                editTitle: 'Ubah kategori',
                order: [[2, 'asc']],
                columns: [
                    { data: 'name', name: 'name', render: function (v) { return '<span class="fw-semibold text-gray-800">' + Pos.escape(v) + '</span>'; } },
                    { data: 'products_count', name: 'products_count', searchable: false, className: 'text-end' },
                    { data: 'sort_order', name: 'sort_order', className: 'text-end' },
                    { data: 'is_active', name: 'is_active', searchable: false },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                onReset: function (form) { form.querySelector('[name="is_active"]').checked = true; }
            });
        });
    </script>
@endpush
