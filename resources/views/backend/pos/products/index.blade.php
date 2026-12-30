@extends('backend.layout.app')

@section('title', 'Produk')

@php($canManage = auth()->user()->can('product.manage'))

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Produk',
        'subtitle' => 'Menu yang dijual di kasir, lengkap dengan add-on, resep, dan HPP.',
        'actions' => $canManage
            ? '<a href="' . e(route('pos.products.create')) . '" class="btn btn-primary"><i class="ki-outline ki-plus fs-3"></i>Tambah produk</a>'
            : null,
    ])

    <div class="row g-4 mb-5">
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', [
                'label' => 'Total produk', 'value' => number_format($stats['total'], 0, ',', '.'), 'icon' => 'ki-element-11', 'tone' => 'primary',
                'hint' => $limit ? 'Batas paket ' . number_format($limit, 0, ',', '.') . ' produk' : 'Tanpa batas paket',
            ])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', [
                'label' => 'Tersedia di kasir', 'value' => number_format($stats['available'], 0, ',', '.'), 'icon' => 'ki-shop', 'tone' => 'success',
                'hint' => 'Bisa dipesan pelanggan',
            ])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', [
                'label' => 'Disembunyikan', 'value' => number_format($stats['unavailable'], 0, ',', '.'), 'icon' => 'ki-eye-slash', 'tone' => 'warning',
                'hint' => 'Tidak tampil di kasir',
            ])
        </div>
        <div class="col-6 col-xl-3">
            @include('backend.pos.partials.master-stat', [
                'label' => 'Stok habis', 'value' => number_format($stats['out_of_stock'], 0, ',', '.'), 'icon' => 'ki-package', 'tone' => 'danger',
                'hint' => 'Produk dengan stok dilacak',
            ])
        </div>
    </div>

    <div class="card">
        <div class="card-header border-0 pt-5 gap-3">
            <div class="card-title w-100 w-md-auto m-0">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari nama atau SKU" data-table-search aria-label="Cari produk">
                </div>
            </div>
            <div class="card-toolbar w-100 w-md-auto m-0">
                <div class="d-flex flex-column flex-sm-row gap-3 w-100">
                    <div class="w-100 w-sm-200px">
                        <select class="form-select" id="filter-category" data-placeholder="Semua kategori" data-allow-clear aria-label="Filter kategori">
                            <option value=""></option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                            <option value="none">Tanpa kategori</option>
                        </select>
                    </div>
                    <div class="w-100 w-sm-175px">
                        <select class="form-select" id="filter-availability" data-placeholder="Semua status" data-allow-clear aria-label="Filter status">
                            <option value=""></option>
                            <option value="1">Tersedia</option>
                            <option value="0">Disembunyikan</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100" id="table-products">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="w-50px">Foto</th>
                        <th class="min-w-200px">Produk</th>
                        <th class="min-w-125px">Kategori</th>
                        <th class="text-end min-w-100px">Harga</th>
                        <th class="text-end min-w-125px">HPP</th>
                        <th class="text-end">Stok</th>
                        <th>Tersedia</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var $category = $('#filter-category');
            var $availability = $('#filter-availability');

            var dt = $('#table-products').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                pageLength: 25,
                order: [[1, 'asc']],
                ajax: {
                    url: @json(route('pos.products.data')),
                    data: function (d) {
                        d.category_id = $category.val() || '';
                        d.availability = $availability.val() || '';
                    }
                },
                columns: [
                    { data: 'image_html', orderable: false, searchable: false },
                    {
                        data: 'name', name: 'name',
                        render: function (v, t, row) {
                            var html = '<div class="d-flex flex-column"><span class="fw-semibold text-gray-800">' + Pos.escape(v) + '</span>';
                            html += '<span class="text-muted fs-7">' + (row.sku ? Pos.escape(row.sku) : 'Tanpa SKU') + '</span></div>';
                            return html;
                        }
                    },
                    {
                        data: 'category_name', name: 'category_name', searchable: false,
                        render: function (v) { return v ? '<span class="badge badge-light-primary">' + Pos.escape(v) + '</span>' : '<span class="text-muted">—</span>'; }
                    },
                    { data: 'price', name: 'price', searchable: false, className: 'text-end', render: function (v) { return '<span class="fw-semibold">' + Pos.rupiah(v) + '</span>'; } },
                    {
                        data: 'unit_cost', orderable: false, searchable: false, className: 'text-end',
                        render: function (v, t, row) {
                            var margin = row.price > 0 ? Math.round((row.price - v) * 100 / row.price) : 0;
                            var tone = margin >= 50 ? 'success' : (margin >= 25 ? 'warning' : 'danger');
                            var html = '<div>' + Pos.rupiah(v) + '</div><div class="fs-7 text-nowrap"><span class="text-' + tone + '">Margin ' + margin + '%</span>';
                            html += row.has_recipe ? ' <span class="text-muted">· resep</span>' : '';
                            return html + '</div>';
                        }
                    },
                    {
                        data: 'stock', name: 'stock', searchable: false, className: 'text-end',
                        render: function (v, t, row) {
                            if (!row.track_stock) { return '<span class="text-muted fs-7 text-nowrap">Tidak dilacak</span>'; }
                            return '<span class="fw-semibold ' + (v <= 0 ? 'text-danger' : 'text-gray-800') + '">' + Number(v).toLocaleString('id-ID') + '</span>';
                        }
                    },
                    { data: 'availability', name: 'is_available', searchable: false },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ]
            });

            var search = document.querySelector('[data-table-search]');
            var timer;
            search.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { dt.search(search.value).draw(); }, 300);
            });

            $category.add($availability).on('change', function () { dt.ajax.reload(); });

            $('#table-products').on('change', '[data-product-toggle]', function () {
                var box = this;
                box.disabled = true;
                Pos.ajax(box.getAttribute('data-url'), { method: 'PATCH' })
                    .then(function (res) {
                        box.checked = !!res.is_available;
                        Pos.toast('success', res.message);
                    })
                    .catch(function (err) {
                        box.checked = !box.checked;
                        Pos.toast('error', err.message);
                    })
                    .finally(function () { box.disabled = false; });
            });

            $('#table-products').on('click', '[data-product-delete]', function () {
                var url = this.getAttribute('data-url');
                var name = this.getAttribute('data-name');
                Pos.confirm({ title: 'Hapus ' + name + '?', text: 'Produk tidak tampil lagi di kasir. Riwayat pesanan tetap tersimpan.', confirmText: 'Hapus' })
                    .then(function (ok) {
                        if (!ok) { return; }
                        Pos.ajax(url, { method: 'DELETE' })
                            .then(function (res) { Pos.toast('success', res.message); dt.ajax.reload(null, false); })
                            .catch(function (err) { Pos.toast('error', err.message); });
                    });
            });
        });
    </script>
@endpush
