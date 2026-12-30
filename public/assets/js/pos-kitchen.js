/**
 * Layar dapur: polling tiap 10 detik (berhenti saat tab tersembunyi),
 * ketuk item untuk memajukan status: antre → dimasak → siap → disajikan.
 */
(function (window) {
    'use strict';

    var root = document.getElementById('kds');
    if (!root || !window.Pos) { return; }

    var Pos = window.Pos;
    var cfg = JSON.parse(root.getAttribute('data-config'));
    var POLL_MS = 10000;
    var LATE_MIN = 15;
    var NEXT = { queued: 'cooking', cooking: 'ready', ready: 'served', served: 'queued' };
    var LABEL = { queued: 'Antre', cooking: 'Dimasak', ready: 'Siap', served: 'Disajikan' };

    var state = { orders: [], known: null, offset: 0, timer: null, busy: false };
    var soundBox = root.querySelector('[data-kds-sound]');
    soundBox.checked = window.localStorage.getItem('kds-sound') === '1';
    soundBox.addEventListener('change', function () { window.localStorage.setItem('kds-sound', soundBox.checked ? '1' : '0'); });

    function beep() {
        if (!soundBox.checked) { return; }
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.frequency.value = 880;
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.35);
            osc.connect(gain).connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.35);
        } catch (e) { /* browser tanpa audio */ }
    }

    function minutesSince(iso) {
        return Math.max(0, Math.floor((Date.now() + state.offset - new Date(iso).getTime()) / 60000));
    }

    function column(order) {
        var s = order.status.value;
        return s === 'pending' || s === 'preparing' || s === 'ready' ? s : 'pending';
    }

    function card(order) {
        var mins = minutesSince(order.created_at);
        var who = [order.order_type.label, order.table ? 'Meja ' + order.table.code : null, order.customer_name].filter(Boolean).join(' · ');
        var isNew = state.known && state.known.indexOf(order.id) === -1;

        var items = order.items.map(function (it) {
            var s = it.kitchen_status.value;
            var sub = [];
            if (it.addons && it.addons.length) { sub.push(it.addons.map(function (a) { return a.name; }).join(', ')); }
            if (it.notes) { sub.push('“' + it.notes + '”'); }
            return '<li><button type="button" class="kds__item" data-item="' + it.id + '" data-s="' + s + '" aria-label="' + Pos.escape(it.quantity + ' ' + it.name + ', ' + LABEL[s] + '. Ketuk untuk ' + LABEL[NEXT[s]].toLowerCase()) + '">'
                + '<span class="kds__qty">' + it.quantity + '×</span><span class="kds__name">' + Pos.escape(it.name) + '</span>'
                + '<span class="kds__state" data-s="' + s + '">' + LABEL[s] + '</span>'
                + (sub.length ? '<span class="kds__sub">' + Pos.escape(sub.join(' · ')) + '</span>' : '')
                + '</button></li>';
        }).join('');

        var col = column(order);
        var actions = col === 'pending'
            ? '<button type="button" class="btn btn-sm btn-light-primary" data-order="' + order.id + '" data-status="cooking">Mulai masak</button><button type="button" class="btn btn-sm btn-primary" data-order="' + order.id + '" data-status="ready">Semua siap</button>'
            : col === 'preparing'
                ? '<button type="button" class="btn btn-sm btn-primary" data-order="' + order.id + '" data-status="ready">Semua siap</button>'
                : '<button type="button" class="btn btn-sm btn-primary" data-order="' + order.id + '" data-status="served">Sudah diantar</button>';

        return '<article class="kds__card' + (isNew ? ' is-new' : '') + '" aria-label="Antrean ' + order.queue_number + '">'
            + '<div class="kds__card-head"><span class="kds__q">#' + order.queue_number + '</span>'
            + '<span class="kds__age' + (mins >= LATE_MIN ? ' is-late' : '') + '">' + (mins < 1 ? 'baru saja' : mins + ' mnt') + '</span></div>'
            + '<div class="kds__who">' + Pos.escape(who) + '</div>'
            + (order.notes ? '<div class="kds__note">' + Pos.escape(order.notes) + '</div>' : '')
            + '<ul class="kds__items">' + items + '</ul>'
            + '<div class="kds__actions">' + actions + '</div></article>';
    }

    function render() {
        var groups = { pending: [], preparing: [], ready: [] };
        state.orders.forEach(function (o) { groups[column(o)].push(o); });

        Object.keys(groups).forEach(function (key) {
            var list = root.querySelector('[data-list="' + key + '"]');
            list.innerHTML = groups[key].length
                ? groups[key].map(card).join('')
                : '<p class="kds__empty">' + (key === 'pending' ? 'Belum ada pesanan baru.' : key === 'preparing' ? 'Tidak ada yang sedang dimasak.' : 'Belum ada yang siap.') + '</p>';
            root.querySelectorAll('[data-count="' + key + '"]').forEach(function (el) { el.textContent = groups[key].length; });
        });
    }

    function load() {
        return Pos.ajax(cfg.data).then(function (res) {
            state.offset = new Date(res.server_time).getTime() - Date.now();
            var ids = res.data.map(function (o) { return o.id; });
            var hasNew = state.known && ids.some(function (id) { return state.known.indexOf(id) === -1; });
            state.orders = res.data;
            render();
            state.known = ids;
            if (hasNew) { beep(); }
            root.querySelector('[data-kds-sync]').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        }).catch(function (err) {
            root.querySelector('[data-kds-sync]').textContent = 'Gagal memuat: ' + err.message;
        });
    }

    function schedule() {
        clearTimeout(state.timer);
        state.timer = setTimeout(function () {
            if (document.hidden) { schedule(); return; }
            load().finally(schedule);
        }, POLL_MS);
    }

    function patch(urlTpl, id, status, el) {
        if (state.busy) { return; }
        state.busy = true;
        el.disabled = true;
        Pos.ajax(urlTpl.replace('__ID__', id), { method: 'PATCH', body: { status: status } })
            .then(function () { return load(); })
            .catch(function (err) { Pos.toast('error', err.message); })
            .finally(function () { state.busy = false; el.disabled = false; });
    }

    root.addEventListener('click', function (e) {
        var item = e.target.closest('[data-item]');
        if (item) { patch(cfg.item, item.getAttribute('data-item'), NEXT[item.getAttribute('data-s')], item); return; }

        var btn = e.target.closest('[data-order]');
        if (btn) { patch(cfg.order, btn.getAttribute('data-order'), btn.getAttribute('data-status'), btn); return; }

        var tab = e.target.closest('[data-kds-tab]');
        if (tab) {
            root.querySelector('.kds__board').setAttribute('data-active', tab.getAttribute('data-kds-tab'));
            root.querySelectorAll('[data-kds-tab]').forEach(function (t) { t.setAttribute('aria-selected', String(t === tab)); });
            return;
        }

        if (e.target.closest('[data-kds-fullscreen]')) {
            if (document.fullscreenElement) { document.exitFullscreen(); } else if (root.requestFullscreen) { root.requestFullscreen(); }
        }
    });

    document.addEventListener('visibilitychange', function () { if (!document.hidden) { load(); } });

    // Umur pesanan diperbarui tiap menit tanpa request baru.
    setInterval(render, 60000);

    load().finally(schedule);
})(window);
