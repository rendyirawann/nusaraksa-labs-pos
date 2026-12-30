{{--
    Modal catat mutasi stok. Dipakai di halaman bahan & mutasi stok.
    Butuh: $ingredients (koleksi Ingredient), $movementTypes (value => label).
    Buka lewat tombol [data-stock-open data-ingredient-id ...] atau [data-stock-open] tanpa bahan.
    Setelah tersimpan memicu event document "pos:stock-recorded".
--}}
<div class="modal fade" id="modal-stock" tabindex="-1" aria-labelledby="modal-stock-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="form-stock" action="{{ route('pos.stock-movements.store') }}" novalidate>
            <div class="modal-header">
                <h2 class="modal-title fs-4" id="modal-stock-title">Catat mutasi stok</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-5">
                    <label class="form-label required" for="stock-ingredient">Bahan</label>
                    <select class="form-select" id="stock-ingredient" name="ingredient_id" data-placeholder="Cari bahan" required>
                        <option value=""></option>
                        @foreach ($ingredients as $ingredient)
                            <option value="{{ $ingredient->id }}" data-unit="{{ $ingredient->unit }}" data-stock="{{ (float) $ingredient->stock }}">{{ $ingredient->name }}{{ $ingredient->is_active ? '' : ' (nonaktif)' }}</option>
                        @endforeach
                    </select>
                    <div class="form-text" data-stock-current></div>
                </div>
                <div class="mb-5">
                    <label class="form-label required" for="stock-type">Jenis mutasi</label>
                    <select class="form-select" id="stock-type" name="type" required>
                        @foreach ($movementTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="form-text" data-stock-type-hint></div>
                </div>
                <div class="row g-5 mb-5">
                    <div class="col-sm-6">
                        <label class="form-label required" for="stock-quantity" data-stock-qty-label>Jumlah</label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="stock-quantity" name="quantity" min="0" step="any" required placeholder="0">
                            <span class="input-group-text" data-stock-unit>satuan</span>
                        </div>
                    </div>
                    <div class="col-sm-6" data-stock-cost>
                        <label class="form-label" for="stock-cost">Harga per satuan</label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="number" class="form-control" id="stock-cost" name="unit_cost" min="0" step="0.01" placeholder="0">
                        </div>
                    </div>
                </div>
                <div class="rounded bg-light-primary px-4 py-3 mb-5 d-none" data-stock-preview></div>
                <div>
                    <label class="form-label" for="stock-notes">Catatan</label>
                    <input type="text" class="form-control" id="stock-notes" name="notes" maxlength="255" placeholder="Mis. nota pemasok, alasan terbuang">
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

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalEl = document.getElementById('modal-stock');
            var form = document.getElementById('form-stock');
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            var $ingredient = $('#stock-ingredient');
            var $type = $('#stock-type');
            var hints = {
                purchase: 'Barang masuk dari pemasok. Harga rata-rata bahan ikut diperbarui.',
                usage: 'Bahan dipakai di luar resep, mis. untuk uji coba menu.',
                waste: 'Bahan rusak, basi, atau tumpah.',
                adjustment: 'Isi jumlah hasil hitung fisik. Selisihnya dicatat otomatis.'
            };
            var fmt = function (n) { return Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 3 }); };

            function selected() {
                var option = $ingredient.find(':selected')[0];
                return option && option.value ? { unit: option.getAttribute('data-unit'), stock: parseFloat(option.getAttribute('data-stock')) || 0 } : null;
            }

            function refresh() {
                var item = selected();
                var type = $type.val();
                var qty = parseFloat(form.querySelector('[name="quantity"]').value) || 0;

                form.querySelector('[data-stock-unit]').textContent = item ? item.unit : 'satuan';
                form.querySelector('[data-stock-current]').textContent = item ? 'Stok saat ini ' + fmt(item.stock) + ' ' + item.unit + '.' : '';
                form.querySelector('[data-stock-type-hint]').textContent = hints[type] || '';
                form.querySelector('[data-stock-qty-label]').textContent = type === 'adjustment' ? 'Stok hasil hitung' : 'Jumlah';
                form.querySelector('[data-stock-cost]').classList.toggle('d-none', type !== 'purchase');

                var preview = form.querySelector('[data-stock-preview]');
                if (!item || form.querySelector('[name="quantity"]').value === '') {
                    preview.classList.add('d-none');
                    return;
                }
                var after = type === 'purchase' ? item.stock + qty : (type === 'adjustment' ? qty : item.stock - qty);
                var diff = after - item.stock;
                preview.classList.remove('d-none');
                preview.className = 'rounded px-4 py-3 mb-5 ' + (after < 0 ? 'bg-light-danger text-danger' : 'bg-light-primary text-gray-800');
                preview.innerHTML = after < 0
                    ? 'Stok tidak cukup. Sisa ' + fmt(item.stock) + ' ' + Pos.escape(item.unit) + '.'
                    : 'Stok setelah dicatat: <span class="fw-bold">' + fmt(after) + ' ' + Pos.escape(item.unit) + '</span> <span class="text-muted">(' + (diff >= 0 ? '+' : '') + fmt(diff) + ')</span>';
            }

            $ingredient.add($type).on('change', refresh);
            form.querySelector('[name="quantity"]').addEventListener('input', refresh);

            window.PosStock = {
                open: function (ingredient) {
                    form.reset();
                    Pos.clearErrors(form);
                    if (ingredient && ingredient.id) {
                        if (!$ingredient.find('option[value="' + ingredient.id + '"]').length) {
                            var option = new Option(ingredient.name, ingredient.id, false, false);
                            option.setAttribute('data-unit', ingredient.unit || '');
                            option.setAttribute('data-stock', ingredient.stock || 0);
                            $ingredient.append(option);
                        }
                        if (ingredient.stock !== undefined) {
                            $ingredient.find('option[value="' + ingredient.id + '"]').attr('data-stock', ingredient.stock);
                        }
                        $ingredient.val(String(ingredient.id));
                    } else {
                        $ingredient.val('');
                    }
                    $ingredient.trigger('change');
                    $type.val('purchase').trigger('change');
                    modal.show();
                }
            };

            document.addEventListener('click', function (event) {
                var button = event.target.closest('[data-stock-open]');
                if (!button) { return; }
                window.PosStock.open(button.hasAttribute('data-ingredient-id') ? {
                    id: button.getAttribute('data-ingredient-id'),
                    name: button.getAttribute('data-name'),
                    unit: button.getAttribute('data-unit'),
                    stock: button.getAttribute('data-stock')
                } : null);
            });

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var button = form.querySelector('[type="submit"]');
                button.disabled = true;
                button.setAttribute('data-kt-indicator', 'on');

                Pos.ajax(form.getAttribute('action'), { method: 'POST', body: new FormData(form) })
                    .then(function (res) {
                        $ingredient.find('option[value="' + res.ingredient_id + '"]').attr('data-stock', res.stock);
                        modal.hide();
                        Pos.toast('success', res.message);
                        document.dispatchEvent(new CustomEvent('pos:stock-recorded', { detail: res }));
                    })
                    .catch(function (err) {
                        if (err.status === 422) { Pos.showErrors(form, err.errors); } else { Pos.toast('error', err.message); }
                    })
                    .finally(function () {
                        button.disabled = false;
                        button.removeAttribute('data-kt-indicator');
                    });
            });

            refresh();
        });
    </script>
@endpush
