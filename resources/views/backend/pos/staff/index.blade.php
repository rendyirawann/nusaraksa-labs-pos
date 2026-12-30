@extends('backend.layout.app')

@section('title', 'Staf toko')

@include('backend.pos.partials.module-assets')

@php
    $quotaFull = $maxUsers > 0 && $activeCount >= $maxUsers;
@endphp

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Staf toko',
        'subtitle' => 'Akun untuk admin, kasir, dan dapur. Setiap staf login dengan email dan kata sandinya sendiri.',
        'actions' => '<button type="button" class="btn btn-primary" data-crud-create="#form-staff"' . ($quotaFull ? ' disabled title="Kuota akun aktif penuh"' : '') . '><i class="ki-outline ki-plus fs-3"></i>Tambah staf</button>',
    ])

    <div class="row g-4 mb-6">
        <div class="col-12 col-md-6 col-xl-4">
            <div class="pm-stat pm-accent-teal">
                <span class="pm-stat__icon" aria-hidden="true"><i class="ki-outline ki-profile-user"></i></span>
                <div class="pm-stat__body flex-grow-1">
                    <div class="pm-stat__label">Akun aktif</div>
                    <div class="pm-stat__value">{{ $activeCount }}{{ $maxUsers > 0 ? ' / ' . $maxUsers : '' }}</div>
                    @if ($maxUsers > 0)
                        <div class="pos-progress my-2" role="progressbar" aria-valuenow="{{ $activeCount }}" aria-valuemin="0" aria-valuemax="{{ $maxUsers }}"><span class="{{ $quotaFull ? 'bg-danger' : '' }}" style="width: {{ min(100, round($activeCount * 100 / $maxUsers)) }}%"></span></div>
                        <div class="pm-stat__hint">{{ $quotaFull ? 'Kuota penuh. Upgrade paket untuk menambah staf.' : 'Sisa ' . ($maxUsers - $activeCount) . ' akun sesuai paket' }}</div>
                    @else
                        <div class="pm-stat__hint">Tanpa batas akun</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-4 col-md-2 col-xl">@include('backend.pos.partials.stat', ['label' => 'Admin', 'value' => $counts['admin'] ?? 0, 'icon' => 'ki-shield-tick', 'accent' => 'violet'])</div>
        <div class="col-4 col-md-2 col-xl">@include('backend.pos.partials.stat', ['label' => 'Kasir', 'value' => $counts['kasir'] ?? 0, 'icon' => 'ki-handcart', 'accent' => 'blue'])</div>
        <div class="col-4 col-md-2 col-xl">@include('backend.pos.partials.stat', ['label' => 'Dapur', 'value' => $counts['kitchen'] ?? 0, 'icon' => 'ki-courier', 'accent' => 'rose'])</div>
    </div>

    <div class="card pm-card">
        <div class="card-header border-0 pt-5 gap-3">
            <div class="card-title w-100 w-md-auto">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari nama, email, username" data-table-search aria-label="Cari staf">
                </div>
            </div>
            <div class="card-toolbar w-100 w-md-200px">
                <select class="form-select" id="filter-role" data-placeholder="Semua peran" data-allow-clear aria-label="Filter peran">
                    <option value="">Semua peran</option>
                    <option value="owner">Pemilik</option>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100 pm-table" id="table-staff">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-200px">Staf</th>
                        <th>Username</th>
                        <th>WhatsApp</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th class="min-w-100px">Login terakhir</th>
                        <th class="text-end min-w-100px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modal-staff" tabindex="-1" aria-labelledby="modal-staff-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" id="form-staff" action="{{ route('pos.staff.store') }}" novalidate autocomplete="off">
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-staff-title" data-modal-title>Tambah staf</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning d-none" id="owner-note">Ini akun pemilik toko. Peran dan status aktifnya tidak bisa diubah dari sini.</div>
                    <div class="row g-4">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="staff-name">Nama lengkap</label>
                            <input type="text" class="form-control" id="staff-name" name="name" maxlength="100" required>
                        </div>
                        <div class="col-12 col-md-6" id="role-group">
                            <label class="form-label required" for="staff-role">Peran</label>
                            <select class="form-select" id="staff-role" name="role" data-placeholder="Pilih peran" required>
                                <option value=""></option>
                                @foreach ($roles as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Admin: kelola menu & laporan. Kasir: transaksi & shift. Dapur: layar dapur saja.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="staff-email">Email</label>
                            <input type="email" class="form-control" id="staff-email" name="email" maxlength="150" required autocomplete="off">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="staff-username">Username</label>
                            <input type="text" class="form-control" id="staff-username" name="username" maxlength="50" required autocomplete="off" placeholder="huruf kecil, angka, - atau _">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="staff-wa">Nomor WhatsApp</label>
                            <input type="text" inputmode="tel" class="form-control" id="staff-wa" name="no_wa" maxlength="20" placeholder="08xx">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" id="password-label" for="staff-password">Kata sandi</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="staff-password" name="password" autocomplete="new-password">
                                <button type="button" class="btn btn-light" id="toggle-password" aria-label="Tampilkan kata sandi"><i class="ki-outline ki-eye fs-4"></i></button>
                            </div>
                            <div class="form-text" id="password-hint">Minimal 8 karakter, berisi huruf dan angka.</div>
                        </div>
                        <div class="col-12" id="active-group">
                            <label class="form-check form-switch form-check-custom form-check-solid">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" data-bool checked>
                                <span class="form-check-label">Akun aktif (bisa login)</span>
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
            var roleFilter = document.getElementById('filter-role');
            var roleSelect = document.getElementById('staff-role');
            var roleGroup = document.getElementById('role-group');
            var activeGroup = document.getElementById('active-group');
            var ownerNote = document.getElementById('owner-note');
            var passwordLabel = document.getElementById('password-label');
            var passwordHint = document.getElementById('password-hint');

            function setMode(isEdit, row) {
                row = row || {};
                var isOwner = !!row.is_owner;
                roleGroup.classList.toggle('d-none', isOwner);
                roleSelect.disabled = isOwner;
                activeGroup.classList.toggle('d-none', isOwner || !!row.is_self);
                ownerNote.classList.toggle('d-none', !isOwner);
                passwordLabel.classList.toggle('required', !isEdit);
                passwordHint.textContent = isEdit ? 'Kosongkan bila tidak ingin mengganti kata sandi.' : 'Minimal 8 karakter, berisi huruf dan angka.';
            }

            var dt = Pos.crud({
                table: '#table-staff',
                modal: '#modal-staff',
                form: '#form-staff',
                ajax: {
                    url: @json(route('pos.staff.data')),
                    data: function (d) { d.role = roleFilter.value; }
                },
                createTitle: 'Tambah staf',
                editTitle: 'Ubah staf',
                order: [],
                columns: [
                    { data: 'person', name: 'name' },
                    { data: 'username', name: 'username' },
                    { data: 'no_wa', name: 'no_wa', orderable: false },
                    { data: 'role_label', orderable: false, searchable: false },
                    { data: 'status', orderable: false, searchable: false },
                    { data: 'last_login_fmt', name: 'last_login', searchable: false },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ],
                onReset: function (form) {
                    form.querySelector('[name="is_active"]').checked = true;
                    setMode(false);
                },
                onEdit: function (form, row) { setMode(true, row); },
                onSaved: function () { setTimeout(function () { window.location.reload(); }, 600); }
            });

            $(roleFilter).on('change', function () { dt.ajax.reload(); });

            document.getElementById('toggle-password').addEventListener('click', function () {
                var input = document.getElementById('staff-password');
                input.type = input.type === 'password' ? 'text' : 'password';
            });
        });
    </script>
@endpush
