/**
 * Nusaraksa Labs POS — helper halaman modul (di atas pos.js).
 *
 * - <form data-ajax-form>: kirim lewat Pos.ajax, tampilkan error 422 di field,
 *   lalu muat ulang halaman / pindah ke `redirect` dari respons.
 * - <button data-action-post="url">: konfirmasi SweetAlert lalu POST JSON.
 *   Atribut: data-title, data-text, data-confirm, data-danger="0",
 *   data-reason="1" (minta alasan, dikirim sebagai `reason`), data-field (nama field alasan).
 */
(function (window, $) {
    'use strict';

    if (!window.Pos) { return; }
    var Pos = window.Pos;

    function finish(res, el) {
        Pos.toast('success', (res && res.message) || 'Tersimpan.');
        var redirect = (res && res.redirect) || (el && el.getAttribute('data-redirect'));
        setTimeout(function () {
            if (redirect) {
                window.location.href = redirect;
            } else {
                window.location.reload();
            }
        }, 450);
    }

    function setBusy(button, busy) {
        if (!button) { return; }
        button.disabled = busy;
        if (busy) { button.setAttribute('data-kt-indicator', 'on'); } else { button.removeAttribute('data-kt-indicator'); }
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches || !form.matches('form[data-ajax-form]')) { return; }
        event.preventDefault();

        var button = form.querySelector('[type="submit"]');
        var data = new FormData(form);
        form.querySelectorAll('input[type="checkbox"][data-bool]').forEach(function (box) {
            data.set(box.name, box.checked ? '1' : '0');
        });
        form.querySelectorAll('input[data-money]').forEach(function (el) {
            if (el.name) { data.set(el.name, el.value.replace(/[^\d]/g, '')); }
        });

        setBusy(button, true);
        Pos.clearErrors(form);

        Pos.ajax(form.getAttribute('action'), { method: 'POST', body: data })
            .then(function (res) {
                var modalEl = form.closest('.modal');
                if (modalEl && window.bootstrap) { bootstrap.Modal.getOrCreateInstance(modalEl).hide(); }
                finish(res, form);
            })
            .catch(function (err) {
                setBusy(button, false);
                if (err.status === 422 && err.errors && Object.keys(err.errors).length) {
                    Pos.showErrors(form, err.errors);
                } else {
                    Pos.toast('error', err.message);
                }
            });
    });

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-action-post]') : null;
        if (!button) { return; }
        event.preventDefault();

        var needsReason = button.getAttribute('data-reason') === '1';
        var options = {
            title: button.getAttribute('data-title') || 'Lanjutkan?',
            text: button.getAttribute('data-text') || '',
            confirmText: button.getAttribute('data-confirm') || 'Ya, lanjutkan',
            danger: button.getAttribute('data-danger') !== '0',
            icon: button.getAttribute('data-icon') || 'warning'
        };

        if (needsReason) {
            options.input = 'text';
            options.inputPlaceholder = button.getAttribute('data-placeholder') || 'Tulis alasannya';
            options.inputValidator = function (value) {
                if (!value || value.trim().length < 3) { return 'Alasan minimal 3 karakter.'; }
                return null;
            };
        }

        Pos.confirm(options).then(function (result) {
            if (!result) { return; }
            var body = {};
            var extra = button.getAttribute('data-body');
            if (extra) { try { body = JSON.parse(extra); } catch (e) { body = {}; } }
            if (needsReason) { body[button.getAttribute('data-field') || 'reason'] = String(result).trim(); }

            setBusy(button, true);
            Pos.ajax(button.getAttribute('data-action-post'), { method: button.getAttribute('data-method') || 'POST', body: body })
                .then(function (res) {
                    if (button.hasAttribute('data-table-reload')) {
                        setBusy(button, false);
                        Pos.toast('success', res.message || 'Tersimpan.');
                        var table = $(button.getAttribute('data-table-reload'));
                        if (table.length && $.fn.dataTable.isDataTable(table)) { table.DataTable().ajax.reload(null, false); }
                        return;
                    }
                    finish(res, button);
                })
                .catch(function (err) {
                    setBusy(button, false);
                    var first = err.errors ? Object.values(err.errors)[0] : null;
                    Pos.toast('error', (first && first[0]) || err.message);
                });
        });
    });

    // Rapikan tampilan awal input uang yang sudah berisi angka.
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[data-money]').forEach(function (el) {
            var digits = el.value.replace(/[^\d]/g, '');
            el.value = digits ? Number(digits).toLocaleString('id-ID') : '';
        });
    });
})(window, window.jQuery);
