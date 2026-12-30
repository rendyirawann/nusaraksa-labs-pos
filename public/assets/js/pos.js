/**
 * Nusaraksa Labs POS — helper bersama panel admin.
 *
 * - Semua <select class="form-select"> otomatis jadi Select2 DENGAN pencarian
 *   (kecuali diberi data-native). Di dalam modal, dropdownParent diatur otomatis.
 * - Pos.ajax(): fetch JSON + CSRF, menangani 419/422/429 dengan pesan Indonesia.
 * - Pos.crud(): pola tabel + modal form yang dipakai halaman master data.
 * - Pos.rupiah(): format Rp22.000.
 */
(function (window, $) {
    'use strict';

    var csrf = document.querySelector('meta[name="csrf-token"]');
    var token = csrf ? csrf.getAttribute('content') : '';

    var Pos = {};

    Pos.rupiah = function (value) {
        var n = Math.round(Number(value) || 0);
        return (n < 0 ? '-Rp' : 'Rp') + Math.abs(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    };

    Pos.parseNumber = function (value) {
        return parseInt(String(value || '').replace(/[^\d-]/g, ''), 10) || 0;
    };

    Pos.escape = function (value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    };

    Pos.toast = function (type, message) {
        if (window.toastr) {
            window.toastr[type](message);
        } else {
            window.alert(message);
        }
    };

    /** Fetch JSON dengan CSRF. Mengembalikan Promise berisi body JSON. */
    Pos.ajax = function (url, options) {
        options = options || {};
        var headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token
        }, options.headers || {});

        var body = options.body;
        if (body && !(body instanceof FormData) && typeof body !== 'string') {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        return fetch(url, {
            method: options.method || 'GET',
            headers: headers,
            body: body,
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () { return {}; }).then(function (json) {
                if (response.ok) {
                    return json;
                }

                var error = new Error(json.message || 'Permintaan gagal.');
                error.status = response.status;
                error.errors = json.errors || {};

                if (response.status === 419) {
                    error.message = 'Sesi halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
                } else if (response.status === 429) {
                    var retry = response.headers.get('Retry-After');
                    error.message = 'Terlalu banyak permintaan. Coba lagi' + (retry ? ' dalam ' + retry + ' detik.' : ' sebentar lagi.');
                } else if (response.status === 401) {
                    error.message = 'Sesi login berakhir. Silakan masuk lagi.';
                }

                throw error;
            });
        });
    };

    /** Tampilkan error validasi 422 di bawah field form. */
    Pos.showErrors = function (form, errors) {
        Pos.clearErrors(form);
        var first = null;

        Object.keys(errors || {}).forEach(function (key) {
            var name = key.replace(/\.(\w+)/g, '[$1]');
            var field = form.querySelector('[name="' + name + '"], [name="' + name + '[]"], [name="' + key + '"]');
            var message = (errors[key] || [])[0];

            if (!field) {
                Pos.toast('error', message);
                return;
            }

            field.classList.add('is-invalid');
            var feedback = document.createElement('div');
            feedback.className = 'invalid-feedback d-block';
            feedback.setAttribute('data-pos-error', '');
            feedback.textContent = message;

            var anchor = field.closest('.input-group') || (field.nextElementSibling && field.nextElementSibling.classList.contains('select2') ? field.nextElementSibling : field);
            anchor.insertAdjacentElement('afterend', feedback);
            first = first || field;
        });

        if (first && typeof first.focus === 'function') {
            first.focus({ preventScroll: false });
        }
    };

    Pos.clearErrors = function (form) {
        form.querySelectorAll('.is-invalid').forEach(function (el) { el.classList.remove('is-invalid'); });
        form.querySelectorAll('[data-pos-error]').forEach(function (el) { el.remove(); });
    };

    Pos.confirm = function (options) {
        if (!window.Swal) {
            return Promise.resolve(window.confirm(options.text || options.title));
        }

        return window.Swal.fire({
            title: options.title || 'Yakin?',
            text: options.text || '',
            icon: options.icon || 'warning',
            showCancelButton: true,
            confirmButtonText: options.confirmText || 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
            reverseButtons: true,
            buttonsStyling: false,
            customClass: {
                confirmButton: 'btn ' + (options.danger === false ? 'btn-primary' : 'btn-danger'),
                cancelButton: 'btn btn-light'
            },
            input: options.input,
            inputLabel: options.inputLabel,
            inputPlaceholder: options.inputPlaceholder,
            inputValidator: options.inputValidator
        }).then(function (result) {
            return options.input ? (result.isConfirmed ? result.value : null) : result.isConfirmed;
        });
    };

    /** Aktifkan Select2 berpencarian pada select di dalam root. */
    Pos.select2 = function (root) {
        if (!$ || !$.fn.select2) {
            return;
        }

        $(root || document).find('select.form-select, select[data-control="select2"]').each(function () {
            var $el = $(this);

            if ($el.data('native') !== undefined || $el.hasClass('select2-hidden-accessible')) {
                return;
            }

            var $modal = $el.closest('.modal');
            var options = {
                width: '100%',
                minimumResultsForSearch: 0,
                placeholder: $el.data('placeholder') || $el.find('option[value=""]').first().text() || 'Pilih',
                allowClear: $el.data('allow-clear') !== undefined,
                dropdownParent: $modal.length ? $modal : $(document.body),
                language: {
                    noResults: function () { return 'Tidak ada hasil'; },
                    searching: function () { return 'Mencari…'; },
                    inputTooShort: function () { return 'Ketik untuk mencari'; },
                    loadingMore: function () { return 'Memuat…'; }
                }
            };

            // Pencarian server (data-ajax-url) untuk daftar panjang.
            if ($el.data('ajax-url')) {
                options.ajax = {
                    url: $el.data('ajax-url'),
                    dataType: 'json',
                    delay: 250,
                    data: function (params) { return { q: params.term || '', page: params.page || 1 }; },
                    processResults: function (data) { return { results: data.results || [], pagination: { more: !!(data.pagination && data.pagination.more) } }; },
                    cache: true
                };
            }

            $el.select2(options);
        });
    };

    /**
     * Pola CRUD standar: DataTable server-side + modal form (create/edit).
     *
     * config: { table: '#id', modal: '#id', form: '#id', columns: [...], ajax: url,
     *           createTitle, editTitle, onEdit(form, row), onReset(form), order }
     */
    Pos.crud = function (config) {
        var $table = $(config.table);
        var modalEl = document.querySelector(config.modal);
        var form = document.querySelector(config.form);
        var modal = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
        var titleEl = modalEl ? modalEl.querySelector('[data-modal-title]') : null;

        var dt = $table.DataTable({
            processing: true,
            serverSide: true,
            responsive: false,
            scrollX: true,
            ajax: config.ajax,
            columns: config.columns,
            order: config.order || [],
            pageLength: config.pageLength || 25,
            language: Pos.dtLanguage
        });

        var search = document.querySelector(config.search || '[data-table-search]');
        if (search) {
            var timer;
            search.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(function () { dt.search(search.value).draw(); }, 300);
            });
        }

        function reset() {
            form.reset();
            form.removeAttribute('data-update-url');
            Pos.clearErrors(form);
            $(form).find('select').trigger('change');
            if (config.onReset) { config.onReset(form); }
        }

        document.querySelectorAll('[data-crud-create="' + config.form + '"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                reset();
                if (titleEl) { titleEl.textContent = config.createTitle || 'Tambah data'; }
                modal.show();
            });
        });

        $table.on('click', '[data-crud-edit]', function () {
            var row = JSON.parse(this.getAttribute('data-crud-edit'));
            reset();
            form.setAttribute('data-update-url', this.getAttribute('data-url'));
            Object.keys(row).forEach(function (key) {
                var field = form.querySelector('[name="' + key + '"]');
                if (!field || field.type === 'file') { return; }
                if (field.type === 'checkbox') {
                    field.checked = !!row[key];
                } else {
                    $(field).val(row[key] === null ? '' : row[key]).trigger('change');
                }
            });
            if (config.onEdit) { config.onEdit(form, row); }
            if (titleEl) { titleEl.textContent = config.editTitle || 'Ubah data'; }
            modal.show();
        });

        $table.on('click', '[data-crud-delete]', function () {
            var url = this.getAttribute('data-url');
            var name = this.getAttribute('data-name') || 'data ini';
            Pos.confirm({ title: 'Hapus ' + name + '?', text: 'Data yang dihapus tidak bisa dikembalikan.', confirmText: 'Hapus' })
                .then(function (ok) {
                    if (!ok) { return; }
                    Pos.ajax(url, { method: 'DELETE' })
                        .then(function (res) { Pos.toast('success', res.message || 'Data dihapus.'); dt.ajax.reload(null, false); })
                        .catch(function (err) { Pos.toast('error', err.message); });
                });
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var button = form.querySelector('[type="submit"]');
            var updateUrl = form.getAttribute('data-update-url');
            var data = new FormData(form);

            form.querySelectorAll('input[type="checkbox"][data-bool]').forEach(function (box) {
                data.set(box.name, box.checked ? '1' : '0');
            });
            if (updateUrl) { data.append('_method', 'PUT'); }

            if (button) { button.disabled = true; button.setAttribute('data-kt-indicator', 'on'); }

            Pos.ajax(updateUrl || form.getAttribute('action'), { method: 'POST', body: data })
                .then(function (res) {
                    modal.hide();
                    Pos.toast('success', res.message || 'Tersimpan.');
                    dt.ajax.reload(null, false);
                    if (config.onSaved) { config.onSaved(res); }
                })
                .catch(function (err) {
                    if (err.status === 422) {
                        Pos.showErrors(form, err.errors);
                    } else {
                        Pos.toast('error', err.message);
                    }
                })
                .finally(function () {
                    if (button) { button.disabled = false; button.removeAttribute('data-kt-indicator'); }
                });
        });

        return dt;
    };

    Pos.dtLanguage = {
        processing: 'Memuat…',
        search: 'Cari:',
        lengthMenu: 'Tampilkan _MENU_',
        info: '_START_–_END_ dari _TOTAL_',
        infoEmpty: '0 data',
        infoFiltered: '(disaring dari _MAX_)',
        zeroRecords: 'Tidak ada data yang cocok',
        emptyTable: 'Belum ada data',
        paginate: { first: 'Awal', last: 'Akhir', next: '›', previous: '‹' }
    };

    // Default global DataTables (halaman lama ikut berbahasa Indonesia).
    if ($ && $.fn.dataTable) {
        $.extend(true, $.fn.dataTable.defaults, { language: Pos.dtLanguage });
    }

    document.addEventListener('DOMContentLoaded', function () {
        Pos.select2(document);

        // Select di modal baru diinisialisasi saat modal tampil (dropdownParent benar).
        document.addEventListener('shown.bs.modal', function (event) { Pos.select2(event.target); });

        // Format input uang saat diketik: <input data-money>
        document.addEventListener('input', function (event) {
            var el = event.target;
            if (!el.matches || !el.matches('input[data-money]')) { return; }
            var digits = el.value.replace(/[^\d]/g, '');
            el.value = digits ? Number(digits).toLocaleString('id-ID') : '';
        });

        // Sebelum submit form biasa, kembalikan input uang ke angka murni.
        document.addEventListener('submit', function (event) {
            event.target.querySelectorAll && event.target.querySelectorAll('input[data-money]').forEach(function (el) {
                el.value = el.value.replace(/[^\d]/g, '');
            });
        }, true);
    });

    window.Pos = Pos;
})(window, window.jQuery);
