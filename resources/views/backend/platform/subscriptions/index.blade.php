@extends('backend.layout.app')

@section('title', 'Pengajuan langganan')

@include('backend.pos.partials.module-assets')

@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
    $count = fn (string $s) => (int) ($counts[$s]->total ?? 0);
    $pendingAmount = (int) ($counts['pending']->amount ?? 0);
@endphp

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Pengajuan langganan',
        'subtitle' => 'Cek pembayaran dari toko, lalu setujui untuk mengaktifkan paketnya.',
    ])

    <div class="row g-4 mb-6">
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Menunggu konfirmasi', 'value' => $count('pending'), 'icon' => 'ki-time', 'accent' => 'amber', 'hint' => 'Senilai ' . $rp($pendingAmount)])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Disetujui bulan ini', 'value' => $rp($approvedThisMonth), 'icon' => 'ki-wallet', 'accent' => 'green'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Total aktif', 'value' => $count('active'), 'icon' => 'ki-crown', 'accent' => 'teal'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Ditolak', 'value' => $count('rejected'), 'icon' => 'ki-cross-circle', 'accent' => 'rose'])</div>
    </div>

    <div class="card pm-card">
        <div class="card-header border-0 pt-5 gap-3">
            <div class="card-title w-100 w-md-auto">
                <div class="position-relative w-100 w-md-300px">
                    <i class="ki-outline ki-magnifier fs-3 position-absolute top-50 translate-middle-y ms-4"></i>
                    <input type="search" class="form-control ps-12" placeholder="Cari toko atau referensi" id="sub-search" aria-label="Cari pengajuan">
                </div>
            </div>
            <div class="card-toolbar w-100 w-md-225px">
                <select class="form-select" id="sub-status" data-placeholder="Semua status" data-allow-clear aria-label="Filter status">
                    <option value="">Semua status</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected($value === 'pending' && $count('pending') > 0)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="card-body pt-0">
            <table class="table align-middle table-row-dashed fs-6 gy-4 w-100 pm-table" id="table-subscriptions">
                <thead>
                    <tr class="text-start text-gray-500 fw-semibold fs-7 gs-0">
                        <th class="min-w-125px">Diajukan</th>
                        <th class="min-w-150px">Toko</th>
                        <th>Paket</th>
                        <th class="text-end min-w-100px">Jumlah</th>
                        <th class="min-w-125px">Pembayaran</th>
                        <th class="min-w-125px">Status</th>
                        <th class="text-end min-w-150px">Aksi</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var status = document.getElementById('sub-status');
            var dt = $('#table-subscriptions').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                pageLength: 25,
                order: [[0, 'desc']],
                language: Pos.dtLanguage,
                ajax: {
                    url: @json(route('platform.subscriptions.data')),
                    data: function (d) { d.status = status.value; }
                },
                columns: [
                    { data: 'requested', name: 'created_at', searchable: false },
                    { data: 'store', orderable: false },
                    { data: 'plan_name', orderable: false, searchable: false },
                    { data: 'amount_fmt', name: 'amount', className: 'text-end', searchable: false },
                    { data: 'payment', orderable: false, searchable: false },
                    { data: 'status_badge', orderable: false, searchable: false },
                    { data: 'action', orderable: false, searchable: false, className: 'text-end' }
                ]
            });
            $(status).on('change', function () { dt.ajax.reload(); });
            var timer;
            document.getElementById('sub-search').addEventListener('input', function () {
                var v = this.value;
                clearTimeout(timer);
                timer = setTimeout(function () { dt.search(v).draw(); }, 300);
            });
        });
    </script>
@endpush
