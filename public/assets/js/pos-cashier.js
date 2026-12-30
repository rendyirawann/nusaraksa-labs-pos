/**
 * Layar kasir Nusaraksa Labs POS.
 *
 * Harga & total final selalu dari server (/kasir/pratinjau). Perhitungan lokal
 * hanya perkiraan sementara agar layar tetap responsif. Setiap checkout memakai
 * client_txn_id unik sehingga klik ganda / koneksi putus tidak membuat
 * pesanan ganda.
 */
(function (window, $) {
    'use strict';

    var root = document.getElementById('kasir');
    if (!root || !window.Pos) { return; }

    var Pos = window.Pos;
    var config = JSON.parse(root.getAttribute('data-config'));
    var urls = config.urls;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    var state = {
        categories: config.catalog.categories,
        products: config.catalog.products,
        category: 'all',
        search: '',
        lines: [],
        appendTo: null,       // pesanan berjalan yang sedang ditambah item
        totals: null,
        promo: '',
        txnId: null,
        payTarget: null,      // null = pesanan baru; objek order = bayar pesanan lama
        running: []
    };

    var $q = function (sel, ctx) { return (ctx || root).querySelector(sel); };
    var url = function (key, id) { return urls[key].replace('__ID__', id); };

    // ------------------------------------------------------------------ util

    function uuid() {
        if (window.crypto && window.crypto.randomUUID) { return window.crypto.randomUUID(); }
        return 'tx-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
    }

    function initials(name) {
        return String(name).split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase();
    }

    function debounce(fn, wait) {
        var t;
        return function () {
            var args = arguments;
            clearTimeout(t);
            t = setTimeout(function () { fn.apply(null, args); }, wait);
        };
    }

    function productById(id) {
        for (var i = 0; i < state.products.length; i++) {
            if (state.products[i].id === id) { return state.products[i]; }
        }
        return null;
    }

    // -------------------------------------------------------------- katalog

    function renderCategories() {
        var wrap = $q('[data-kasir-categories]');
        var total = state.products.filter(function (p) { return p.is_available; }).length;
        var html = '<button type="button" class="kasir__chip" role="tab" data-cat="all" aria-selected="' + (state.category === 'all') + '">Semua<small>' + total + '</small></button>';

        state.categories.forEach(function (c) {
            html += '<button type="button" class="kasir__chip" role="tab" data-cat="' + c.id + '" aria-selected="' + (String(state.category) === String(c.id)) + '">'
                + Pos.escape(c.name) + '<small>' + (c.products_count || 0) + '</small></button>';
        });

        wrap.innerHTML = html;
    }

    function toneFor(categoryId) {
        var idx = state.categories.findIndex(function (c) { return c.id === categoryId; });
        return idx < 0 ? 0 : idx % 5;
    }

    function inCartCount(productId) {
        return state.lines.reduce(function (sum, l) { return sum + (l.product_id === productId ? l.qty : 0); }, 0);
    }

    function renderGrid() {
        var grid = $q('[data-kasir-grid]');
        var term = state.search.trim().toLowerCase();

        var items = state.products.filter(function (p) {
            if (state.category !== 'all' && String(p.category_id) !== String(state.category)) { return false; }
            if (!term) { return true; }
            return p.name.toLowerCase().indexOf(term) !== -1 || String(p.sku || '').toLowerCase().indexOf(term) !== -1;
        });

        if (!items.length) {
            grid.innerHTML = '<p class="text-muted py-10 text-center" style="grid-column:1/-1">'
                + (term ? 'Tidak ada menu yang cocok dengan “' + Pos.escape(state.search) + '”.' : 'Belum ada menu di kategori ini.') + '</p>';
            return;
        }

        grid.innerHTML = items.map(function (p) {
            var count = inCartCount(p.id);
            var out = !p.is_sellable;
            return '<button type="button" class="kasir__item' + (out ? ' is-out' : '') + '" data-product="' + p.id + '" data-tone="' + toneFor(p.category_id) + '"'
                + (out ? ' aria-disabled="true"' : '') + ' aria-label="' + Pos.escape(p.name + ', ' + Pos.rupiah(p.price)) + '">'
                + '<span class="kasir__thumb">' + (p.image_url ? '<img src="' + Pos.escape(p.image_url) + '" alt="" loading="lazy">' : Pos.escape(initials(p.name))) + '</span>'
                + '<span class="kasir__meta"><span class="kasir__name">' + Pos.escape(p.name) + '</span>'
                + '<span class="kasir__price">' + Pos.rupiah(p.price) + '</span></span>'
                + (count ? '<span class="kasir__badge">' + count + '</span>' : '')
                + '</button>';
        }).join('');
    }

    function refreshCatalog(silent) {
        return Pos.ajax(urls.catalog).then(function (res) {
            state.products = res.data.products;
            state.categories = res.data.categories;
            renderCategories();
            renderGrid();
            if (!silent) { Pos.toast('success', 'Menu diperbarui.'); }
        }).catch(function (err) { if (!silent) { Pos.toast('error', err.message); } });
    }

    // ------------------------------------------------------- tambah ke cart

    var addonModalEl = document.getElementById('modal-addon');
    var addonModal = bootstrap.Modal.getOrCreateInstance(addonModalEl);
    var addonState = { product: null, qty: 1 };

    function openAddon(product) {
        addonState = { product: product, qty: 1 };
        addonModalEl.querySelector('[data-addon-name]').textContent = product.name;
        addonModalEl.querySelector('[data-addon-price]').textContent = Pos.rupiah(product.price);
        addonModalEl.querySelector('[data-addon-notes]').value = '';
        addonModalEl.querySelector('[data-addon-list]').innerHTML = product.addons.map(function (a) {
            return '<label class="form-check form-check-custom form-check-solid justify-content-between border rounded-3 px-4 py-3">'
                + '<span class="d-flex align-items-center gap-3"><input class="form-check-input" type="checkbox" value="' + a.id + '">'
                + '<span class="form-check-label m-0">' + Pos.escape(a.name) + '</span></span>'
                + '<span class="text-muted pos-num">' + (a.price ? '+' + Pos.rupiah(a.price) : 'Gratis') + '</span></label>';
        }).join('');
        updateAddonTotal();
        addonModal.show();
    }

    function selectedAddons() {
        var ids = Array.prototype.map.call(addonModalEl.querySelectorAll('[data-addon-list] input:checked'), function (i) { return Number(i.value); });
        return addonState.product.addons.filter(function (a) { return ids.indexOf(a.id) !== -1; });
    }

    function updateAddonTotal() {
        var addons = selectedAddons();
        var unit = addonState.product.price + addons.reduce(function (s, a) { return s + a.price; }, 0);
        addonModalEl.querySelector('[data-addon-qty-value]').textContent = addonState.qty;
        addonModalEl.querySelector('[data-addon-total]').textContent = Pos.rupiah(unit * addonState.qty);
    }

    addonModalEl.addEventListener('change', updateAddonTotal);
    addonModalEl.addEventListener('click', function (e) {
        var step = e.target.closest('[data-addon-qty]');
        if (step) {
            addonState.qty = Math.max(1, Math.min(999, addonState.qty + Number(step.getAttribute('data-addon-qty'))));
            updateAddonTotal();
        }
        if (e.target.closest('[data-addon-submit]')) {
            addLine(addonState.product, addonState.qty, selectedAddons(), addonModalEl.querySelector('[data-addon-notes]').value.trim());
            addonModal.hide();
        }
    });

    function addLine(product, qty, addons, notes) {
        addons = addons || [];
        notes = notes || '';
        var key = product.id + '|' + addons.map(function (a) { return a.id; }).sort().join(',') + '|' + notes;
        var existing = state.lines.filter(function (l) { return l.key === key; })[0];

        if (existing) {
            existing.qty = Math.min(999, existing.qty + qty);
        } else {
            state.lines.push({
                key: key,
                product_id: product.id,
                name: product.name,
                price: product.price,
                addons: addons,
                notes: notes,
                qty: qty
            });
        }

        cartChanged();

        var tile = root.querySelector('[data-product="' + product.id + '"]');
        if (tile && !reduceMotion) {
            tile.classList.remove('is-bump');
            void tile.offsetWidth;
            tile.classList.add('is-bump');
        }
    }

    root.addEventListener('click', function (e) {
        var chip = e.target.closest('[data-cat]');
        if (chip) {
            state.category = chip.getAttribute('data-cat');
            renderCategories();
            renderGrid();
            return;
        }

        var tile = e.target.closest('[data-product]');
        if (tile) {
            var product = productById(Number(tile.getAttribute('data-product')));
            if (!product || !product.is_sellable) {
                Pos.toast('warning', 'Menu ini sedang tidak tersedia.');
                return;
            }
            var activeAddons = (product.addons || []);
            if (activeAddons.length) { openAddon(product); } else { addLine(product, 1, [], ''); }
        }
    });

    $q('[data-kasir-search]').addEventListener('input', debounce(function (e) {
        state.search = e.target.value;
        renderGrid();
    }, 120));

    // ------------------------------------------------------------- keranjang

    function lineUnit(line) {
        return line.price + line.addons.reduce(function (s, a) { return s + a.price; }, 0);
    }

    function itemsPayload() {
        return state.lines.map(function (l) {
            return { product_id: l.product_id, quantity: l.qty, addon_ids: l.addons.map(function (a) { return a.id; }), notes: l.notes || null };
        });
    }

    function localTotals() {
        var subtotal = state.lines.reduce(function (s, l) { return s + lineUnit(l) * l.qty; }, 0);
        var service = Math.round(subtotal * (config.tenant.service || 0) / 100);
        var tax = Math.round((subtotal + service) * (config.tenant.tax || 0) / 100);
        return { subtotal: subtotal, discount: 0, service_charge: service, tax: tax, total: subtotal + service + tax, promo: null, estimate: true };
    }

    function renderLines() {
        var list = $q('[data-cart-lines]');
        var count = state.lines.reduce(function (s, l) { return s + l.qty; }, 0);
        var locked = state.appendTo ? state.appendTo.items : [];

        var lockedHtml = locked.map(function (it) {
            return '<li class="kasir__line is-locked"><span class="kasir__line-name">' + it.quantity + '× ' + Pos.escape(it.name) + '</span>'
                + '<span class="kasir__line-total">' + Pos.rupiah(it.subtotal) + '</span>'
                + '<span class="kasir__line-sub">Sudah dipesan</span></li>';
        }).join('');

        list.innerHTML = lockedHtml + state.lines.map(function (l, i) {
            var sub = [];
            if (l.addons.length) { sub.push(l.addons.map(function (a) { return a.name; }).join(', ')); }
            if (l.notes) { sub.push('“' + l.notes + '”'); }

            return '<li class="kasir__line">'
                + '<span class="kasir__line-name">' + Pos.escape(l.name) + '</span>'
                + '<span class="kasir__line-total">' + Pos.rupiah(lineUnit(l) * l.qty) + '</span>'
                + (sub.length ? '<span class="kasir__line-sub">' + Pos.escape(sub.join(' · ')) + '</span>' : '')
                + '<span class="kasir__line-ctrl"><span class="text-muted fs-7 pos-num">' + Pos.rupiah(lineUnit(l)) + '</span>'
                + '<span class="kasir__stepper">'
                + '<button type="button" class="btn btn-icon btn-sm btn-light" data-line-step="-1" data-index="' + i + '" aria-label="Kurangi ' + Pos.escape(l.name) + '"><i class="ki-outline ' + (l.qty === 1 ? 'ki-trash' : 'ki-minus') + ' fs-5"></i></button>'
                + '<output class="fw-semibold pos-num">' + l.qty + '</output>'
                + '<button type="button" class="btn btn-icon btn-sm btn-light" data-line-step="1" data-index="' + i + '" aria-label="Tambah ' + Pos.escape(l.name) + '"><i class="ki-outline ki-plus fs-5"></i></button>'
                + '</span></span></li>';
        }).join('');

        var empty = !state.lines.length;
        $q('[data-cart-empty]').hidden = !empty || locked.length > 0;
        root.querySelectorAll('[data-action="save"], [data-action="pay"]').forEach(function (b) { b.disabled = empty; });

        var bar = $q('[data-cart-open]');
        bar.hidden = empty;
        $q('[data-bar-count]').textContent = count + ' item';

        $q('[data-cart-title]').textContent = state.appendTo ? 'Tambah ke antrean #' + state.appendTo.queue_number : 'Pesanan baru';
        $q('[data-cart-subtitle]').textContent = state.appendTo
            ? (state.appendTo.customer_name || state.appendTo.order_type.label) + (state.appendTo.table ? ' · ' + state.appendTo.table.code : '')
            : (count ? count + ' item' : '');
        $q('[data-cart-fields]').hidden = !!state.appendTo;
        $q('[data-cart-extras]').hidden = !!state.appendTo;
        $q('[data-action="reset"]').hidden = !state.appendTo;
        $q('[data-action="save"]').textContent = state.appendTo ? 'Simpan tambahan' : 'Bayar nanti';
        $q('[data-action="pay"]').hidden = !!state.appendTo;
    }

    function renderTotals(t) {
        state.totals = t;
        var box = $q('[data-cart-totals]');
        ['subtotal', 'service_charge', 'tax', 'total'].forEach(function (k) {
            box.querySelector('[data-t="' + k + '"]').textContent = Pos.rupiah(t[k]);
        });
        box.querySelector('[data-t="discount"]').textContent = '-' + Pos.rupiah(t.discount);
        box.querySelector('[data-row="discount"]').hidden = !t.discount;
        box.querySelector('[data-row="service_charge"]').hidden = !t.service_charge;
        box.querySelector('[data-row="tax"]').hidden = !t.tax;
        box.querySelector('[data-promo-name]').textContent = t.promo ? '(' + t.promo.name + ')' : '';
        $q('[data-bar-total]').textContent = Pos.rupiah(t.total);
    }

    var fetchPreview = debounce(function () {
        if (!state.lines.length || state.appendTo) { return; }
        var snapshot = JSON.stringify(itemsPayload()) + state.promo;

        Pos.ajax(urls.preview, { method: 'POST', body: { items: itemsPayload(), promo_code: state.promo || null } })
            .then(function (res) {
                if (snapshot === JSON.stringify(itemsPayload()) + state.promo) { renderTotals(res.data); }
            })
            .catch(function (err) {
                if (err.errors && err.errors.promo_code) {
                    Pos.toast('warning', err.errors.promo_code[0]);
                    state.promo = '';
                    var input = $q('[data-promo-input]');
                    if (input) { input.value = ''; }
                    fetchPreview();
                } else if (err.errors && Object.keys(err.errors).length) {
                    Pos.toast('warning', err.errors[Object.keys(err.errors)[0]][0]);
                }
            });
    }, 250);

    function cartChanged() {
        state.txnId = null;
        renderLines();
        renderGrid();
        renderTotals(localTotals());
        fetchPreview();
    }

    $q('[data-cart-lines]').addEventListener('click', function (e) {
        var btn = e.target.closest('[data-line-step]');
        if (!btn) { return; }
        var line = state.lines[Number(btn.getAttribute('data-index'))];
        line.qty += Number(btn.getAttribute('data-line-step'));
        if (line.qty <= 0) { state.lines.splice(Number(btn.getAttribute('data-index')), 1); }
        cartChanged();
    });

    var promoBtn = $q('[data-promo-apply]');
    if (promoBtn) {
        promoBtn.addEventListener('click', function () {
            state.promo = $q('[data-promo-input]').value.trim().toUpperCase();
            if (!state.promo) { return; }
            state.txnId = null;
            fetchPreview();
        });
    }

    root.querySelectorAll('input[name="order_type"]').forEach(function (r) {
        r.addEventListener('change', function () {
            var tableField = $q('[data-table-field]');
            if (tableField) { tableField.hidden = r.value !== 'dine_in'; }
        });
    });

    var $customer = $('#kasir-customer');
    $customer.on('select2:select', function (e) {
        var name = $q('#kasir-name');
        if (name && !name.value) { name.value = e.params.data.name || ''; }
    });

    function resetCart() {
        state.lines = [];
        state.appendTo = null;
        state.promo = '';
        state.txnId = null;
        state.payTarget = null;
        var form = root;
        var first = form.querySelector('input[name="order_type"]');
        if (first) { first.checked = true; first.dispatchEvent(new Event('change')); }
        ['#kasir-name', '[data-promo-input]', '[data-order-notes]'].forEach(function (s) { var el = $q(s); if (el) { el.value = ''; } });
        $('#kasir-table').val('').trigger('change');
        $customer.val(null).trigger('change');
        cartChanged();
        closeCart();
    }

    // --------------------------------------------------------- panel HP

    function openCart() { root.classList.add('cart-open'); document.body.style.overflow = 'hidden'; }
    function closeCart() { root.classList.remove('cart-open'); document.body.style.overflow = ''; }

    $q('[data-cart-open]').addEventListener('click', openCart);
    $q('[data-cart-close]').addEventListener('click', closeCart);
    $q('[data-cart-backdrop]').addEventListener('click', closeCart);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeCart(); } });

    // -------------------------------------------------------- simpan & bayar

    function orderPayload(payNow, method, paid) {
        var type = (root.querySelector('input[name="order_type"]:checked') || {}).value || 'dine_in';
        var table = $('#kasir-table').val();
        var customer = $customer.length ? $customer.val() : null;
        state.txnId = state.txnId || uuid();

        return {
            items: itemsPayload(),
            order_type: type,
            dining_table_id: type === 'dine_in' && table ? Number(table) : null,
            customer_id: customer ? Number(customer) : null,
            customer_name: ($q('#kasir-name') || {}).value || null,
            promo_code: state.promo || null,
            notes: ($q('[data-order-notes]') || {}).value || null,
            pay_now: payNow,
            payment_method: payNow ? method : null,
            paid_amount: payNow && method === 'cash' ? paid : null,
            client_txn_id: state.txnId
        };
    }

    function showValidation(err) {
        var first = err.errors && Object.keys(err.errors)[0];
        Pos.toast('error', first ? err.errors[first][0] : err.message);
    }

    function busy(btn, on) {
        if (!btn) { return; }
        btn.disabled = on;
        if (on) { btn.setAttribute('data-kt-indicator', 'on'); } else { btn.removeAttribute('data-kt-indicator'); }
    }

    $q('[data-action="save"]').addEventListener('click', function () {
        var btn = this;
        busy(btn, true);

        var request = state.appendTo
            ? Pos.ajax(url('addItems', state.appendTo.id), { method: 'POST', body: { items: itemsPayload() } })
            : Pos.ajax(urls.store, { method: 'POST', body: orderPayload(false) });

        request.then(function (res) {
            Pos.toast('success', state.appendTo ? 'Item ditambahkan ke antrean #' + res.data.queue_number + '.' : 'Antrean #' + res.data.queue_number + ' disimpan, belum dibayar.');
            resetCart();
            loadRunning();
            refreshCatalog(true);
        }).catch(showValidation).finally(function () { busy(btn, false); });
    });

    $q('[data-action="pay"]').addEventListener('click', function () {
        if (!config.canPay) {
            Pos.toast('warning', 'Akun Anda tidak bisa menerima pembayaran. Simpan sebagai bayar nanti.');
            return;
        }
        state.payTarget = null;
        openPay(state.totals ? state.totals.total : localTotals().total, 'Pesanan baru');
    });

    $q('[data-action="reset"]').addEventListener('click', resetCart);

    // ----------------------------------------------------------- pembayaran

    var payModalEl = document.getElementById('modal-pay');
    var payModal = bootstrap.Modal.getOrCreateInstance(payModalEl);
    var payForm = payModalEl.querySelector('[data-pay-form]');
    var payDue = 0;

    function quickAmounts(total) {
        var list = [total];
        [5000, 10000, 20000, 50000, 100000].forEach(function (step) {
            var v = Math.ceil(total / step) * step;
            if (v > total && list.indexOf(v) === -1) { list.push(v); }
        });
        [50000, 100000, 200000].forEach(function (v) { if (v > total && list.indexOf(v) === -1) { list.push(v); } });
        return list.sort(function (a, b) { return a - b; }).slice(0, 6);
    }

    function updateChange() {
        var paid = Pos.parseNumber(payForm.querySelector('[name="paid_amount"]').value);
        var change = paid - payDue;
        var box = payForm.querySelector('.kasir__change');
        box.classList.toggle('is-short', change < 0);
        box.querySelector('span').textContent = change < 0 ? 'Kurang' : 'Kembalian';
        payForm.querySelector('[data-pay-change]').textContent = Pos.rupiah(Math.abs(change));
    }

    function syncMethod() {
        var method = payForm.querySelector('[name="payment_method"]:checked').value;
        payForm.querySelector('[data-cash-fields]').hidden = method !== 'cash';
        payForm.querySelector('[data-noncash-hint]').hidden = method === 'cash';
    }

    function openPay(total, subtitle) {
        payDue = total;
        payForm.querySelector('[data-pay-total]').textContent = Pos.rupiah(total);
        payForm.querySelector('[data-pay-subtitle]').textContent = subtitle;
        payForm.querySelector('#pm-cash') && (payForm.querySelector('#pm-cash').checked = true);
        payForm.querySelector('[name="paid_amount"]').value = '';
        payForm.querySelector('[data-quick-amounts]').innerHTML = quickAmounts(total).map(function (v, i) {
            return '<button type="button" class="btn btn-sm btn-light" data-quick="' + v + '">' + (i === 0 ? 'Uang pas' : Pos.rupiah(v)) + '</button>';
        }).join('');
        syncMethod();
        updateChange();
        payModal.show();
    }

    payModalEl.addEventListener('shown.bs.modal', function () {
        var input = payForm.querySelector('[name="paid_amount"]');
        if (!payForm.querySelector('[data-cash-fields]').hidden) { input.focus(); }
    });

    payForm.addEventListener('change', function (e) { if (e.target.name === 'payment_method') { syncMethod(); } });
    payForm.addEventListener('input', function (e) { if (e.target.name === 'paid_amount') { updateChange(); } });
    payForm.addEventListener('click', function (e) {
        var q = e.target.closest('[data-quick]');
        if (!q) { return; }
        payForm.querySelector('[name="paid_amount"]').value = Number(q.getAttribute('data-quick')).toLocaleString('id-ID');
        updateChange();
    });

    payForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var method = payForm.querySelector('[name="payment_method"]:checked').value;
        var paid = Pos.parseNumber(payForm.querySelector('[name="paid_amount"]').value);
        var btn = payForm.querySelector('[type="submit"]');

        if (method === 'cash' && paid < payDue) {
            Pos.toast('warning', 'Uang diterima kurang ' + Pos.rupiah(payDue - paid) + '.');
            return;
        }

        busy(btn, true);

        var request = state.payTarget
            ? Pos.ajax(url('pay', state.payTarget.id), { method: 'POST', body: { payment_method: method, paid_amount: method === 'cash' ? paid : null } })
            : Pos.ajax(urls.store, { method: 'POST', body: orderPayload(true, method, paid) });

        request.then(function (res) {
            payModal.hide();
            showDone(res.data);
            if (!state.payTarget) { resetCart(); }
            state.payTarget = null;
            loadRunning();
            refreshCatalog(true);
        }).catch(showValidation).finally(function () { busy(btn, false); });
    });

    // ---------------------------------------------------------------- selesai

    var doneModalEl = document.getElementById('modal-done');
    var doneModal = bootstrap.Modal.getOrCreateInstance(doneModalEl);

    function showDone(order) {
        doneModalEl.querySelector('[data-done-queue]').textContent = '#' + order.queue_number;
        doneModalEl.querySelector('[data-done-title]').textContent = order.payment_status.value === 'paid' ? 'Pembayaran diterima' : 'Pesanan disimpan';
        doneModalEl.querySelector('[data-done-detail]').textContent = order.invoice_no + ' · ' + (order.payment_method ? order.payment_method.label + ' · ' : '') + Pos.rupiah(order.total);
        doneModalEl.querySelector('[data-done-change]').textContent = order.change_amount > 0 ? 'Kembalian ' + Pos.rupiah(order.change_amount) : '';
        doneModalEl.querySelectorAll('[data-done-print]').forEach(function (a) {
            a.href = url('receipt', order.id) + '?print=1&w=' + a.getAttribute('data-done-print');
        });
        doneModal.show();
    }

    // ------------------------------------------------------ pesanan berjalan

    var runningList = document.querySelector('[data-running-list]');
    var runningSearch = document.querySelector('[data-running-search]');

    function renderRunning() {
        var term = (runningSearch.value || '').trim().toLowerCase();
        var orders = state.running.filter(function (o) {
            if (!term) { return true; }
            return ('#' + o.queue_number + ' ' + (o.customer_name || '') + ' ' + (o.table ? o.table.code : '') + ' ' + o.invoice_no).toLowerCase().indexOf(term) !== -1;
        });

        root.querySelector('[data-running-count]').textContent = state.running.length;

        if (!orders.length) {
            runningList.innerHTML = '<li class="p-6 text-center text-muted">' + (term ? 'Tidak ada yang cocok.' : 'Tidak ada pesanan berjalan.') + '</li>';
            return;
        }

        runningList.innerHTML = orders.map(function (o) {
            var paid = o.payment_status.value === 'paid';
            var who = [o.customer_name, o.table ? 'Meja ' + o.table.code : null, o.order_type.label].filter(Boolean).join(' · ');
            var items = o.items.map(function (i) { return i.quantity + '× ' + i.name; }).join(', ');
            var actions = '';

            if (!paid && config.canPay) { actions += '<button type="button" class="btn btn-sm btn-primary" data-run="pay" data-id="' + o.id + '">Bayar</button>'; }
            if (!paid) { actions += '<button type="button" class="btn btn-sm btn-light" data-run="add" data-id="' + o.id + '">Tambah item</button>'; }
            if (paid && config.canPay) { actions += '<button type="button" class="btn btn-sm btn-light-primary" data-run="complete" data-id="' + o.id + '">Selesaikan</button>'; }
            actions += '<a class="btn btn-sm btn-light" target="_blank" rel="noopener" href="' + url('receipt', o.id) + '?print=1&w=58">Struk</a>';
            if (config.canVoid) { actions += '<button type="button" class="btn btn-sm btn-light-danger" data-run="cancel" data-id="' + o.id + '">Batalkan</button>'; }

            return '<li class="kasir__run">'
                + '<div class="kasir__run-head"><span class="kasir__run-q">#' + o.queue_number + '</span>'
                + '<span class="fw-semibold pos-money">' + Pos.rupiah(o.total) + '</span></div>'
                + '<div class="text-gray-700 fs-7">' + Pos.escape(who) + '</div>'
                + '<div class="d-flex gap-2 my-1"><span class="badge ' + (paid ? 'badge-light-success' : 'badge-light-warning') + '">' + Pos.escape(o.payment_status.label) + '</span>'
                + '<span class="badge badge-light">' + Pos.escape(o.status.label) + '</span></div>'
                + '<div class="text-muted fs-7 text-truncate">' + Pos.escape(items) + '</div>'
                + '<div class="kasir__run-actions">' + actions + '</div></li>';
        }).join('');
    }

    function loadRunning() {
        return Pos.ajax(urls.running).then(function (res) {
            state.running = res.data;
            renderRunning();
        }).catch(function () { /* diam: dicoba lagi pada interval berikutnya */ });
    }

    runningSearch.addEventListener('input', debounce(renderRunning, 120));

    runningList.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-run]');
        if (!btn) { return; }
        var order = state.running.filter(function (o) { return o.id === Number(btn.getAttribute('data-id')); })[0];
        if (!order) { return; }
        var action = btn.getAttribute('data-run');
        var offcanvas = bootstrap.Offcanvas.getInstance(document.getElementById('kasir-running'));

        if (action === 'pay') {
            offcanvas && offcanvas.hide();
            state.payTarget = order;
            openPay(order.total, 'Antrean #' + order.queue_number + ' · ' + order.invoice_no);
        }

        if (action === 'add') {
            offcanvas && offcanvas.hide();
            state.lines = [];
            state.appendTo = order;
            cartChanged();
            renderTotals({ subtotal: order.subtotal, discount: order.discount, service_charge: order.service_charge, tax: order.tax, total: order.total, promo: null });
            if (window.innerWidth < 992) { openCart(); }
            Pos.toast('info', 'Pilih menu yang ingin ditambahkan ke antrean #' + order.queue_number + '.');
        }

        if (action === 'complete') {
            busy(btn, true);
            Pos.ajax(url('complete', order.id), { method: 'POST' })
                .then(function (res) { Pos.toast('success', res.message); loadRunning(); })
                .catch(showValidation)
                .finally(function () { busy(btn, false); });
        }

        if (action === 'cancel') {
            Pos.confirm({
                title: 'Batalkan antrean #' + order.queue_number + '?',
                text: order.payment_status.value === 'paid' ? 'Pembayaran akan di-void dan stok dikembalikan.' : 'Stok bahan akan dikembalikan.',
                confirmText: 'Batalkan pesanan',
                input: 'text',
                inputPlaceholder: 'Alasan pembatalan',
                inputValidator: function (v) { return (!v || v.trim().length < 3) ? 'Tulis alasan minimal 3 huruf.' : null; }
            }).then(function (reason) {
                if (!reason) { return; }
                Pos.ajax(url('cancel', order.id), { method: 'POST', body: { reason: reason } })
                    .then(function (res) { Pos.toast('success', res.message); loadRunning(); refreshCatalog(true); })
                    .catch(showValidation);
            });
        }
    });

    // ------------------------------------------------------------------ shift

    var shiftForm = root.querySelector('[data-shift-form]');
    if (shiftForm) {
        shiftForm.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!urls.shiftOpen) { Pos.toast('error', 'Menu shift belum tersedia.'); return; }
            var btn = shiftForm.querySelector('[type="submit"]');
            busy(btn, true);
            Pos.ajax(urls.shiftOpen, { method: 'POST', body: { opening_cash: Pos.parseNumber(shiftForm.querySelector('[name="opening_cash"]').value) } })
                .then(function () { window.location.reload(); })
                .catch(function (err) {
                    if (err.status === 422) { Pos.showErrors(shiftForm, err.errors); } else { Pos.toast('error', err.message); }
                })
                .finally(function () { busy(btn, false); });
        });
    }

    // ------------------------------------------------------------------ mulai

    root.querySelector('[data-kasir-refresh]').addEventListener('click', function () { refreshCatalog(false); loadRunning(); });

    renderCategories();
    renderGrid();
    cartChanged();
    loadRunning();

    // Pesanan berjalan disegarkan berkala, berhenti saat tab tidak terlihat.
    setInterval(function () { if (!document.hidden) { loadRunning(); } }, 30000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { loadRunning(); } });

    // Pintasan: "/" fokus ke pencarian.
    document.addEventListener('keydown', function (e) {
        if (e.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) {
            e.preventDefault();
            root.querySelector('[data-kasir-search]').focus();
        }
    });
})(window, window.jQuery);
