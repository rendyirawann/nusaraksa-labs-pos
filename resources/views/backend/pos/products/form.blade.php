@extends('backend.layout.app')

@php
    $editing = $product->exists;
    $money = fn ($v) => $v ? number_format((int) $v, 0, ',', '.') : '';
    $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, '.', ''), '0'), '.');
    $addonIndex = 0;
    $recipeIndex = 0;
@endphp

@section('title', $editing ? 'Ubah produk' : 'Tambah produk')

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => $editing ? 'Ubah produk' : 'Tambah produk',
        'subtitle' => $editing ? $product->name : 'Isi data menu, add-on, dan resepnya sekaligus.',
        'actions' => '<a href="' . e(route('pos.products.index')) . '" class="btn btn-light"><i class="ki-outline ki-arrow-left fs-3"></i>Kembali ke daftar</a>',
    ])

    <form id="form-product" action="{{ $editing ? route('pos.products.update', $product) : route('pos.products.store') }}"
        method="POST" enctype="multipart/form-data" novalidate data-method="{{ $editing ? 'PUT' : 'POST' }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row g-5">
            {{-- Kolom utama --}}
            <div class="col-lg-8 d-flex flex-column gap-5">
                <div class="card">
                    <div class="card-header min-h-60px">
                        <h2 class="card-title fs-4 fw-semibold d-flex align-items-center gap-3">
                            <span class="symbol symbol-35px"><span class="symbol-label bg-light-primary"><i class="ki-outline ki-information-5 fs-3 text-primary"></i></span></span>
                            Informasi produk
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="mb-5">
                            <label class="form-label required" for="product-name">Nama produk</label>
                            <input type="text" class="form-control" id="product-name" name="name" maxlength="120" required
                                value="{{ old('name', $product->name) }}" placeholder="Mis. Kopi susu gula aren">
                        </div>
                        <div class="row g-5 mb-5">
                            <div class="col-md-6">
                                <label class="form-label" for="product-sku">SKU</label>
                                <input type="text" class="form-control" data-uppercase id="product-sku" name="sku" maxlength="40"
                                    value="{{ old('sku', $product->sku) }}" placeholder="Otomatis bila dikosongkan" autocomplete="off">
                                <div class="form-text">Kode unik untuk laporan. Kosongkan agar dibuat otomatis.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="product-category">Kategori</label>
                                <select class="form-select" id="product-category" name="category_id" data-placeholder="Pilih kategori">
                                    <option value="">Tanpa kategori</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                                            {{ $category->name }}{{ $category->is_active ? '' : ' (nonaktif)' }}
                                        </option>
                                    @endforeach
                                </select>
                                @if ($categories->isEmpty())
                                    <div class="form-text">Belum ada kategori. <a href="{{ route('pos.categories.index') }}">Buat kategori</a> agar menu rapi di kasir.</div>
                                @endif
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="product-description">Deskripsi</label>
                            <textarea class="form-control" id="product-description" name="description" rows="3" maxlength="500"
                                placeholder="Opsional, mis. komposisi atau catatan penyajian">{{ old('description', $product->description) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header min-h-60px">
                        <h2 class="card-title fs-4 fw-semibold d-flex align-items-center gap-3">
                            <span class="symbol symbol-35px"><span class="symbol-label bg-light-success"><i class="ki-outline ki-price-tag fs-3 text-success"></i></span></span>
                            Harga & HPP
                        </h2>
                    </div>
                    <div class="card-body">
                        <div class="row g-5">
                            <div class="col-md-6">
                                <label class="form-label required" for="product-price">Harga jual</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" inputmode="numeric" class="form-control" id="product-price" name="price" data-money required
                                        value="{{ $money(old('price', $product->price)) }}" placeholder="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="product-cost">HPP manual</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="text" inputmode="numeric" class="form-control" id="product-cost" name="cost_price" data-money
                                        value="{{ $money(old('cost_price', $product->cost_price)) }}" placeholder="0">
                                </div>
                                <div class="form-text">{{ $usesRecipe ? 'Dipakai bila produk belum punya resep.' : 'Modal per porsi, untuk menghitung laba.' }}</div>
                            </div>
                        </div>

                        <div class="rounded border border-dashed border-primary bg-light-primary p-4 mt-6">
                            <div class="row g-4 text-center text-sm-start">
                                <div class="col-sm-4">
                                    <div class="text-gray-600 fs-7">HPP per porsi</div>
                                    <div class="fs-3 fw-bold text-gray-900 pos-num" data-hpp-cost>Rp0</div>
                                    <div class="text-muted fs-8" data-hpp-source>dari HPP manual</div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="text-gray-600 fs-7">Laba kotor per porsi</div>
                                    <div class="fs-3 fw-bold pos-num" data-hpp-profit>Rp0</div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="text-gray-600 fs-7">Margin</div>
                                    <div class="fs-3 fw-bold pos-num" data-hpp-margin>0%</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header min-h-60px">
                        <h2 class="card-title fs-4 fw-semibold d-flex align-items-center gap-3">
                            <span class="symbol symbol-35px"><span class="symbol-label bg-light-warning"><i class="ki-outline ki-add-item fs-3 text-warning"></i></span></span>
                            Add-on
                        </h2>
                        <div class="card-toolbar">
                            <button type="button" class="btn btn-sm btn-light-primary" data-add-addon><i class="ki-outline ki-plus fs-4"></i>Tambah add-on</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <p class="text-muted fs-7 mb-4">Pilihan tambahan berbayar, mis. extra shot atau telur. Harga Rp0 untuk opsi gratis.</p>
                        <div class="d-flex flex-column gap-3" id="addon-rows">
                            @foreach ($addons as $addon)
                                @include('backend.pos.products.partials.addon-row', ['i' => $addonIndex++, 'addon' => $addon])
                            @endforeach
                        </div>
                        <div class="text-center text-muted fs-7 py-4 {{ $addons->isEmpty() ? '' : 'd-none' }}" data-addon-empty>Belum ada add-on.</div>
                    </div>
                </div>

                @if ($usesRecipe)
                    <div class="card">
                        <div class="card-header min-h-60px">
                            <h2 class="card-title fs-4 fw-semibold d-flex align-items-center gap-3">
                                <span class="symbol symbol-35px"><span class="symbol-label bg-light-info"><i class="ki-outline ki-flask fs-3 text-info"></i></span></span>
                                Resep bahan
                            </h2>
                            <div class="card-toolbar">
                                <button type="button" class="btn btn-sm btn-light-primary" data-add-recipe @disabled($ingredients->isEmpty())><i class="ki-outline ki-plus fs-4"></i>Tambah bahan</button>
                            </div>
                        </div>
                        <div class="card-body">
                            @if ($ingredients->isEmpty())
                                <div class="text-center text-muted fs-7 py-4">
                                    Belum ada bahan baku. <a href="{{ route('pos.ingredients.index') }}">Tambah bahan</a> untuk menghitung HPP dan memotong stok otomatis.
                                </div>
                            @else
                                <p class="text-muted fs-7 mb-4">Takaran per porsi. Stok bahan terpotong otomatis setiap produk terjual, dan HPP dihitung dari harga bahan.</p>
                                <div class="d-flex flex-column gap-3" id="recipe-rows">
                                    @foreach ($recipe as $ingredient)
                                        @include('backend.pos.products.partials.recipe-row', ['i' => $recipeIndex++, 'selected' => $ingredient->id, 'quantity' => $qty($ingredient->pivot->quantity)])
                                    @endforeach
                                </div>
                                <div class="text-center text-muted fs-7 py-4 {{ $recipe->isEmpty() ? '' : 'd-none' }}" data-recipe-empty>Belum ada bahan di resep. HPP memakai angka manual.</div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            {{-- Kolom samping --}}
            <div class="col-lg-4 d-flex flex-column gap-5">
                <div class="card">
                    <div class="card-header min-h-60px">
                        <h2 class="card-title fs-4 fw-semibold d-flex align-items-center gap-3">
                            <span class="symbol symbol-35px"><span class="symbol-label bg-light-danger"><i class="ki-outline ki-picture fs-3 text-danger"></i></span></span>
                            Foto
                        </h2>
                    </div>
                    <div class="card-body">
                        <label for="product-image" class="d-block rounded border border-dashed border-gray-300 bg-light overflow-hidden position-relative cursor-pointer mb-3" style="aspect-ratio: 4 / 3; max-height: 240px;">
                            <img src="{{ $product->image_url }}" alt="" class="w-100 h-100 object-fit-cover {{ $product->image_url ? '' : 'd-none' }}" data-image-preview>
                            <span class="position-absolute top-50 start-50 translate-middle text-center text-muted {{ $product->image_url ? 'd-none' : '' }}" data-image-placeholder>
                                <i class="ki-outline ki-picture fs-3x d-block mb-2 text-gray-400"></i>
                                <span class="fs-7">Pilih foto</span>
                            </span>
                        </label>
                        <input type="file" class="form-control" id="product-image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG, atau WEBP. Maksimal 2 MB dan 3000 × 3000 piksel.</div>
                        @if ($product->image)
                            <label class="form-check form-check-custom form-check-solid form-check-sm mt-3">
                                <input class="form-check-input" type="checkbox" name="remove_image" value="1" data-remove-image>
                                <span class="form-check-label text-gray-700">Hapus foto saat ini</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header min-h-60px">
                        <h2 class="card-title fs-4 fw-semibold d-flex align-items-center gap-3">
                            <span class="symbol symbol-35px"><span class="symbol-label bg-light-primary"><i class="ki-outline ki-setting-2 fs-3 text-primary"></i></span></span>
                            Penjualan
                        </h2>
                    </div>
                    <div class="card-body d-flex flex-column gap-5">
                        <label class="form-check form-switch form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" name="is_available" value="1" @checked(old('is_available', $product->is_available))>
                            <span class="form-check-label">
                                <span class="d-block fw-semibold text-gray-800">Tersedia di kasir</span>
                                <span class="d-block text-muted fs-7">Matikan bila menu sedang kosong.</span>
                            </span>
                        </label>
                        <div>
                            <label class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="track_stock" value="1" data-track-stock @checked(old('track_stock', $product->track_stock))>
                                <span class="form-check-label">
                                    <span class="d-block fw-semibold text-gray-800">Lacak stok produk</span>
                                    <span class="d-block text-muted fs-7">Untuk barang jadi, mis. air mineral kemasan.</span>
                                </span>
                            </label>
                            <div class="mt-4 {{ old('track_stock', $product->track_stock) ? '' : 'd-none' }}" data-stock-field>
                                <label class="form-label" for="product-stock">Stok saat ini</label>
                                <input type="number" class="form-control" id="product-stock" name="stock" min="0" step="1" value="{{ old('stock', $product->stock) }}">
                            </div>
                        </div>
                        <div>
                            <label class="form-label" for="product-sort">Urutan tampil</label>
                            <input type="number" class="form-control" id="product-sort" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $product->sort_order) }}">
                            <div class="form-text">Angka kecil tampil lebih dulu di kasir.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="position-sticky bottom-0 z-index-3 mt-5">
            <div class="card shadow-sm">
                <div class="card-body py-3 px-4 d-flex align-items-center justify-content-between gap-3">
                    <div class="text-muted fs-7 d-none d-sm-block text-truncate">Perubahan berlaku di kasir setelah disimpan.</div>
                    <div class="d-flex gap-2 flex-grow-1 flex-sm-grow-0">
                        <a href="{{ route('pos.products.index') }}" class="btn btn-light flex-grow-1 flex-sm-grow-0">Batal</a>
                        <button type="submit" class="btn btn-primary flex-grow-1 flex-sm-grow-0">
                            <span class="indicator-label">{{ $editing ? 'Simpan perubahan' : 'Simpan produk' }}</span>
                            <span class="indicator-progress">Menyimpan… <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>

    <template id="tpl-addon-row">
        @include('backend.pos.products.partials.addon-row', ['i' => '__INDEX__', 'addon' => null])
    </template>
    @if ($usesRecipe && $ingredients->isNotEmpty())
        <template id="tpl-recipe-row">
            @include('backend.pos.products.partials.recipe-row', ['i' => '__INDEX__', 'selected' => null, 'quantity' => ''])
        </template>
    @endif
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
            var form = document.getElementById('form-product');
            var addonRows = document.getElementById('addon-rows');
            var recipeRows = document.getElementById('recipe-rows');
            var addonIndex = {{ $addonIndex }};
            var recipeIndex = {{ $recipeIndex }};

            function fromTemplate(id, index) {
                var html = document.getElementById(id).innerHTML.replace(/__INDEX__/g, index);
                var wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                return wrap.firstElementChild;
            }

            function toggleEmpty() {
                var addonEmpty = form.querySelector('[data-addon-empty]');
                if (addonEmpty) { addonEmpty.classList.toggle('d-none', addonRows.children.length > 0); }
                var recipeEmpty = form.querySelector('[data-recipe-empty]');
                if (recipeEmpty && recipeRows) { recipeEmpty.classList.toggle('d-none', recipeRows.children.length > 0); }
            }

            // --- HPP & margin langsung ---
            function recalc() {
                var price = Pos.parseNumber(form.querySelector('[name="price"]').value);
                var manual = Pos.parseNumber(form.querySelector('[name="cost_price"]').value);
                var recipeCost = 0;
                var used = 0;

                if (recipeRows) {
                    recipeRows.querySelectorAll('[data-recipe-row]').forEach(function (row) {
                        var option = row.querySelector('select').selectedOptions[0];
                        var qty = parseFloat(String(row.querySelector('[data-recipe-qty]').value).replace(',', '.')) || 0;
                        var cost = option && option.value ? parseFloat(option.getAttribute('data-cost')) || 0 : 0;
                        var unit = option && option.value ? option.getAttribute('data-unit') : '';
                        row.querySelector('[data-recipe-unit]').textContent = unit || 'satuan';
                        row.querySelector('[data-recipe-cost]').textContent = option && option.value ? '≈ ' + Pos.rupiah(qty * cost) : '';
                        if (option && option.value) { used++; recipeCost += qty * cost; }
                    });
                }

                var cost = used > 0 ? Math.round(recipeCost) : manual;
                var profit = price - cost;
                var margin = price > 0 ? Math.round(profit * 100 / price) : 0;
                var tone = margin >= 50 ? 'text-success' : (margin >= 25 ? 'text-warning' : 'text-danger');

                form.querySelector('[data-hpp-cost]').textContent = Pos.rupiah(cost);
                form.querySelector('[data-hpp-source]').textContent = used > 0 ? 'dari ' + used + ' bahan di resep' : 'dari HPP manual';
                var profitEl = form.querySelector('[data-hpp-profit]');
                profitEl.textContent = Pos.rupiah(profit);
                profitEl.className = 'fs-3 fw-bold pos-num ' + (profit < 0 ? 'text-danger' : 'text-gray-900');
                var marginEl = form.querySelector('[data-hpp-margin]');
                marginEl.textContent = margin + '%';
                marginEl.className = 'fs-3 fw-bold pos-num ' + tone;
            }

            form.addEventListener('input', recalc);
            $(form).on('change', 'select', recalc);

            // --- Add-on ---
            form.querySelector('[data-add-addon]').addEventListener('click', function () {
                var row = fromTemplate('tpl-addon-row', addonIndex++);
                addonRows.appendChild(row);
                toggleEmpty();
                row.querySelector('input[type="text"]').focus();
            });

            // --- Resep ---
            var addRecipe = form.querySelector('[data-add-recipe]');
            if (addRecipe && recipeRows) {
                addRecipe.addEventListener('click', function () {
                    var row = fromTemplate('tpl-recipe-row', recipeIndex++);
                    recipeRows.appendChild(row);
                    Pos.select2(row);
                    toggleEmpty();
                    recalc();
                    $(row).find('select').select2('open');
                });
            }

            form.addEventListener('click', function (event) {
                var remove = event.target.closest('[data-remove-row]');
                if (!remove) { return; }
                var row = remove.closest('[data-addon-row], [data-recipe-row]');
                $(row).find('select.select2-hidden-accessible').select2('destroy');
                row.remove();
                toggleEmpty();
                recalc();
            });

            // --- Stok produk ---
            var track = form.querySelector('[data-track-stock]');
            track.addEventListener('change', function () {
                form.querySelector('[data-stock-field]').classList.toggle('d-none', !track.checked);
            });

            // --- Pratinjau foto ---
            var preview = form.querySelector('[data-image-preview]');
            var placeholder = form.querySelector('[data-image-placeholder]');
            var originalSrc = preview.getAttribute('src');
            var removeBox = form.querySelector('[data-remove-image]');

            function showImage(src) {
                preview.classList.toggle('d-none', !src);
                placeholder.classList.toggle('d-none', !!src);
                if (src) { preview.src = src; }
            }

            form.querySelector('[name="image"]').addEventListener('change', function () {
                var file = this.files && this.files[0];
                if (!file) { showImage(removeBox && removeBox.checked ? null : originalSrc); return; }
                if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
                    Pos.toast('error', 'Foto harus berformat JPG, PNG, atau WEBP.');
                    this.value = '';
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    Pos.toast('error', 'Ukuran foto maksimal 2 MB.');
                    this.value = '';
                    return;
                }
                if (removeBox) { removeBox.checked = false; }
                showImage(URL.createObjectURL(file));
            });

            if (removeBox) {
                removeBox.addEventListener('change', function () {
                    if (removeBox.checked) { form.querySelector('[name="image"]').value = ''; }
                    showImage(removeBox.checked ? null : originalSrc);
                });
            }

            // --- Simpan ---
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var button = form.querySelector('[type="submit"]');
                var data = new FormData(form);

                // Kembalikan tampilan angka berformat setelah FormData diambil.
                form.querySelectorAll('input[data-money]').forEach(function (el) {
                    el.value = el.value ? Number(el.value).toLocaleString('id-ID') : '';
                });

                button.disabled = true;
                button.setAttribute('data-kt-indicator', 'on');

                Pos.ajax(form.getAttribute('action'), { method: 'POST', body: data })
                    .then(function (res) {
                        window.location.href = res.redirect || @json(route('pos.products.index'));
                    })
                    .catch(function (err) {
                        button.disabled = false;
                        button.removeAttribute('data-kt-indicator');
                        if (err.status === 422) {
                            Pos.showErrors(form, err.errors);
                            Pos.toast('error', 'Periksa lagi isian yang ditandai.');
                        } else {
                            Pos.toast('error', err.status === 413 ? 'Ukuran foto terlalu besar.' : err.message);
                        }
                    });
            });

            toggleEmpty();
            recalc();
        });
    </script>
@endpush
