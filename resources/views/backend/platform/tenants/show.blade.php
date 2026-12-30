@extends('backend.layout.app')

@section('title', $tenant->name)

@include('backend.pos.partials.module-assets')

@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
    $num = fn ($v) => number_format((int) $v, 0, ',', '.');
    $endsAt = $tenant->accessEndsAt();
    $daysLeft = $tenant->daysLeft();
    $suspended = $tenant->status === \App\Enums\TenantStatus::Suspended;
    $heroClass = $suspended ? 'pm-hero--slate' : (! $tenant->hasAccess() || ($daysLeft !== null && $daysLeft <= 7) ? 'pm-hero--amber' : '');
@endphp

@section('content')
    <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
        <a href="{{ route('platform.tenants.index') }}" class="btn btn-sm btn-light"><i class="ki-outline ki-arrow-left fs-4"></i>Toko pelanggan</a>
        @if ($pendingCount > 0)
            <a href="{{ route('platform.subscriptions.index') }}" class="btn btn-sm btn-light-warning"><i class="ki-outline ki-time fs-4"></i>{{ $pendingCount }} pengajuan menunggu</a>
        @endif
    </div>

    <div class="pm-hero {{ $heroClass }} mb-6">
        <div class="d-flex flex-column flex-xl-row justify-content-between gap-4">
            <div class="d-flex align-items-center gap-4 min-w-0">
                <div class="d-flex align-items-center justify-content-center bg-white rounded-3 overflow-hidden flex-none" style="width: 64px; height: 64px">
                    @if ($tenant->logo_url)
                        <img src="{{ $tenant->logo_url }}" alt="" style="max-width: 100%; max-height: 100%; object-fit: contain">
                    @else
                        <i class="ki-outline ki-shop fs-2x text-primary"></i>
                    @endif
                </div>
                <div class="min-w-0">
                    <div class="pm-hero__eyebrow">{{ $tenant->code }} &middot; {{ $tenant->business_type?->label() }}</div>
                    <h1 class="pm-hero__title mb-1">{{ $tenant->name }}</h1>
                    <div class="pm-hero__meta">{{ collect([$tenant->city, $tenant->phone, $tenant->email])->filter()->implode(' · ') ?: 'Kontak belum diisi' }}</div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-start gap-2">
                @if ($operating)
                    <form method="POST" action="{{ route('platform.tenants.leave') }}">@csrf<button type="submit" class="btn btn-hero"><i class="ki-outline ki-exit-left fs-4"></i>Kembali ke platform</button></form>
                @endif
                <form method="POST" action="{{ route('platform.tenants.operate', $tenant) }}">
                    @csrf
                    <button type="submit" class="btn btn-hero-solid"><i class="ki-outline ki-entrance-right fs-4"></i>Operasikan toko</button>
                </form>
                <button type="button" class="btn btn-hero" data-bs-toggle="modal" data-bs-target="#modal-activate"><i class="ki-outline ki-crown fs-4"></i>Aktivasi / perpanjang</button>
                <div class="dropdown">
                    <button type="button" class="btn btn-hero dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Lainnya</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#modal-edit-tenant"><i class="ki-outline ki-pencil fs-5 me-2"></i>Ubah data toko</button></li>
                        <li>
                            @if ($suspended)
                                <button type="button" class="dropdown-item" data-action-post="{{ route('platform.tenants.status', $tenant) }}" data-body='{"action":"reactivate"}'
                                    data-title="Aktifkan kembali {{ $tenant->name }}?" data-text="Status mengikuti masa aktif terakhir toko." data-confirm="Aktifkan" data-danger="0" data-icon="question">
                                    <i class="ki-outline ki-check-circle fs-5 me-2"></i>Aktifkan kembali
                                </button>
                            @else
                                <button type="button" class="dropdown-item text-warning" data-action-post="{{ route('platform.tenants.status', $tenant) }}" data-body='{"action":"suspend"}'
                                    data-title="Bekukan {{ $tenant->name }}?" data-text="Staf toko tidak bisa bertransaksi sampai toko diaktifkan kembali." data-confirm="Bekukan">
                                    <i class="ki-outline ki-lock fs-5 me-2 text-warning"></i>Bekukan toko
                                </button>
                            @endif
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#modal-delete-tenant"><i class="ki-outline ki-trash fs-5 me-2 text-danger"></i>Hapus toko</button></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="pm-hero__grid">
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Status</div><div class="pm-hero__cell-value">{{ $tenant->status?->label() }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Paket</div><div class="pm-hero__cell-value">{{ $tenant->plan?->name ?? '–' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Akses sampai</div><div class="pm-hero__cell-value">{{ $endsAt?->translatedFormat('d M Y') ?? 'Tanpa batas' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Sisa hari</div><div class="pm-hero__cell-value">{{ $daysLeft === null ? '–' : $daysLeft . ' hari' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Terdaftar</div><div class="pm-hero__cell-value">{{ $tenant->created_at->translatedFormat('d M Y') }}</div></div>
        </div>
    </div>

    <div class="row g-4 mb-6">
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Omzet 30 hari', 'value' => $rp($summary['revenue']), 'icon' => 'ki-wallet', 'accent' => 'teal'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Pesanan lunas', 'value' => $num($summary['orders']), 'icon' => 'ki-receipt-square', 'accent' => 'blue', 'hint' => 'Rata-rata ' . $rp($summary['average'])])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Item terjual', 'value' => $num($summary['items_sold']), 'icon' => 'ki-basket', 'accent' => 'amber'])</div>
        <div class="col-6 col-xl-3">@include('backend.pos.partials.stat', ['label' => 'Akun staf', 'value' => $staff->where('is_active', true)->count() . ($tenant->plan?->max_users ? ' / ' . $tenant->plan->max_users : ''), 'icon' => 'ki-profile-user', 'accent' => 'violet', 'hint' => 'Akun aktif'])</div>
    </div>

    <div class="row g-5 mb-6">
        <div class="col-12 col-xl-8">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-teal"><span class="pm-dot-icon"><i class="ki-outline ki-chart-simple"></i></span>Omzet 30 hari terakhir</h2>
                </div>
                <div class="card-body pt-0">
                    <div id="chart-tenant" style="min-height: 260px" role="img" aria-label="Grafik omzet 30 hari"></div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-amber"><span class="pm-dot-icon"><i class="ki-outline ki-shop"></i></span>Profil</h2>
                </div>
                <div class="card-body pt-0">
                    <div class="pm-kv"><span class="pm-kv__k">Alamat</span><span class="pm-kv__v">{{ collect([$tenant->address, $tenant->city])->filter()->implode(', ') ?: '-' }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Telepon</span><span class="pm-kv__v">{{ $tenant->phone ?: '-' }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Email</span><span class="pm-kv__v text-break">{{ $tenant->email ?: '-' }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Pajak / layanan</span><span class="pm-kv__v">{{ rtrim(rtrim(number_format($tenant->tax_percent, 2, ',', ''), '0'), ',') }}% / {{ rtrim(rtrim(number_format($tenant->service_percent, 2, ',', ''), '0'), ',') }}%</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Nomor meja</span><span class="pm-kv__v">{{ $tenant->use_tables ? 'Dipakai' : 'Tidak' }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Masa coba sampai</span><span class="pm-kv__v">{{ $tenant->trial_ends_at?->translatedFormat('d M Y') ?? '-' }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Langganan sampai</span><span class="pm-kv__v">{{ $tenant->subscription_ends_at?->translatedFormat('d M Y') ?? '-' }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-5">
        <div class="col-12 col-xl-6">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-violet"><span class="pm-dot-icon"><i class="ki-outline ki-profile-user"></i></span>Staf</h2>
                    <div class="card-toolbar text-muted fs-7">{{ $staff->count() }} akun</div>
                </div>
                <div class="card-body pt-0">
                    @forelse ($staff as $user)
                        @php($role = \App\Enums\Role::tryFrom((string) $user->roles->first()?->name))
                        <div class="d-flex align-items-center gap-3 py-3 {{ ! $loop->last ? 'border-bottom border-gray-200' : '' }}">
                            <span class="pm-avatar {{ $role === \App\Enums\Role::Owner ? 'pm-accent-amber' : 'pm-accent-teal' }}">{{ $user->initials }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold text-gray-900 text-truncate">{{ $user->name }}</div>
                                <div class="text-muted fs-7 text-truncate">{{ $user->email }}</div>
                            </div>
                            <div class="text-end">
                                <div class="badge badge-light-primary">{{ $role?->label() ?? '-' }}</div>
                                @unless ($user->is_active)<div class="badge badge-light mt-1">Nonaktif</div>@endunless
                            </div>
                        </div>
                    @empty
                        <div class="pm-empty"><i class="ki-outline ki-profile-user"></i>Belum ada akun.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-6">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-blue"><span class="pm-dot-icon"><i class="ki-outline ki-crown"></i></span>Riwayat langganan</h2>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-3 mb-0 pm-table">
                            <thead>
                                <tr class="text-start text-gray-500 fw-semibold fs-7">
                                    <th>Tanggal</th>
                                    <th>Paket</th>
                                    <th class="text-end">Jumlah</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subscriptions as $sub)
                                    <tr>
                                        <td>
                                            {{ $sub->created_at->translatedFormat('d M Y') }}
                                            <div class="text-muted fs-8">{{ $sub->starts_at ? $sub->starts_at->format('d/m/y') . ' – ' . $sub->ends_at?->format('d/m/y') : '' }}</div>
                                        </td>
                                        <td>{{ $sub->plan?->name ?? '-' }} <span class="text-muted fs-7">&middot; {{ $sub->period_months }} bln</span></td>
                                        <td class="text-end fw-semibold">{{ $rp($sub->amount) }}</td>
                                        <td>{!! \App\Support\PosBadge::subscription($sub->status) !!}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4"><div class="pm-empty"><i class="ki-outline ki-crown"></i>Belum ada riwayat langganan.</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Aktivasi --}}
    <div class="modal fade" id="modal-activate" tabindex="-1" aria-labelledby="modal-activate-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('platform.tenants.activate', $tenant) }}" data-ajax-form novalidate>
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-activate-title">Aktivasi / perpanjang langganan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12 col-sm-7">
                            <label class="form-label required" for="act-plan">Paket</label>
                            <select class="form-select" id="act-plan" name="plan_id" required>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}" data-price="{{ $plan->price_monthly }}" @selected($tenant->plan_id === $plan->id)>{{ $plan->name }}{{ $plan->is_active ? '' : ' (nonaktif)' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-5">
                            <label class="form-label required" for="act-months">Lama</label>
                            <select class="form-select" id="act-months" name="months" required>
                                @foreach ([1, 3, 6, 12, 24] as $m)
                                    <option value="{{ $m }}">{{ $m }} bulan</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="act-amount">Nominal dibayar (Rp)</label>
                            <input type="text" inputmode="numeric" data-money class="form-control" id="act-amount" name="amount" placeholder="Otomatis dari harga paket">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label" for="act-method">Cara bayar</label>
                            <input type="text" class="form-control" id="act-method" name="payment_method" maxlength="40" placeholder="Mis. transfer">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label" for="act-ref">Referensi</label>
                            <input type="text" class="form-control" id="act-ref" name="payment_reference" maxlength="120">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="act-notes">Catatan</label>
                            <textarea class="form-control" id="act-notes" name="notes" rows="2" maxlength="500"></textarea>
                        </div>
                    </div>
                    <div class="alert alert-info mt-5 mb-0 fs-7">Bila langganan masih aktif, masa baru dihitung dari tanggal berakhir saat ini.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <span class="indicator-label">Aktifkan</span>
                        <span class="indicator-progress">Menyimpan… <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Ubah data --}}
    <div class="modal fade" id="modal-edit-tenant" tabindex="-1" aria-labelledby="modal-edit-tenant-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" action="{{ route('platform.tenants.update', $tenant) }}" data-ajax-form novalidate>
                <input type="hidden" name="_method" value="PUT">
                <div class="modal-header">
                    <h2 class="modal-title fs-4" id="modal-edit-tenant-title">Ubah data toko</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-4">
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="ed-name">Nama toko</label>
                            <input type="text" class="form-control" id="ed-name" name="name" value="{{ $tenant->name }}" maxlength="120" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label required" for="ed-type">Jenis usaha</label>
                            <select class="form-select" id="ed-type" name="business_type" required>
                                @foreach ($businessTypes as $value => $label)
                                    <option value="{{ $value }}" @selected($tenant->business_type?->value === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ed-phone">Telepon</label>
                            <input type="text" class="form-control" id="ed-phone" name="phone" value="{{ $tenant->phone }}" maxlength="30">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ed-email">Email</label>
                            <input type="email" class="form-control" id="ed-email" name="email" value="{{ $tenant->email }}" maxlength="150">
                        </div>
                        <div class="col-12 col-md-8">
                            <label class="form-label" for="ed-address">Alamat</label>
                            <input type="text" class="form-control" id="ed-address" name="address" value="{{ $tenant->address }}" maxlength="500">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="ed-city">Kota</label>
                            <input type="text" class="form-control" id="ed-city" name="city" value="{{ $tenant->city }}" maxlength="80">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ed-plan">Paket</label>
                            <select class="form-select" id="ed-plan" name="plan_id" data-placeholder="Tanpa paket">
                                <option value="">Tanpa paket</option>
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan->id }}" @selected($tenant->plan_id === $plan->id)>{{ $plan->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Mengganti paket di sini tidak mengubah masa aktif.</div>
                        </div>
                        @if ($tenant->status === \App\Enums\TenantStatus::Trial)
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="ed-trial">Akhir masa coba</label>
                                <input type="date" class="form-control" id="ed-trial" name="trial_ends_at" value="{{ $tenant->trial_ends_at?->toDateString() }}">
                            </div>
                        @endif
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

    {{-- Hapus --}}
    <div class="modal fade" id="modal-delete-tenant" tabindex="-1" aria-labelledby="modal-delete-tenant-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" action="{{ route('platform.tenants.destroy', $tenant) }}" data-ajax-form novalidate>
                <input type="hidden" name="_method" value="DELETE">
                <div class="modal-header">
                    <h2 class="modal-title fs-4 text-danger" id="modal-delete-tenant-title">Hapus toko</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="text-gray-700">Toko <strong>{{ $tenant->name }}</strong> akan dihapus dan semua stafnya tidak bisa login lagi. Data transaksi tetap tersimpan.</p>
                    <label class="form-label required" for="confirm_code">Ketik kode toko <strong class="pos-num">{{ $tenant->code }}</strong> untuk melanjutkan</label>
                    <input type="text" class="form-control" id="confirm_code" name="confirm_code" autocomplete="off" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">
                        <span class="indicator-label">Hapus toko</span>
                        <span class="indicator-progress">Menghapus… <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('chart-tenant');
            if (!el || !window.ApexCharts) { return; }
            var daily = @json($daily);
            var styles = getComputedStyle(document.documentElement);
            new ApexCharts(el, {
                chart: { type: 'area', height: 260, toolbar: { show: false }, fontFamily: 'inherit', animations: { enabled: false } },
                series: [{ name: 'Omzet', data: daily.map(function (d) { return d.revenue; }) }],
                xaxis: { categories: daily.map(function (d) { return d.label; }), labels: { rotate: 0, hideOverlappingLabels: true, style: { colors: styles.getPropertyValue('--bs-gray-500') } }, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { formatter: function (v) { return v >= 1e6 ? (v / 1e6).toFixed(1).replace('.', ',') + ' jt' : Math.round(v / 1e3) + ' rb'; }, style: { colors: styles.getPropertyValue('--bs-gray-500') } } },
                stroke: { curve: 'smooth', width: 2 },
                fill: { type: 'gradient', gradient: { opacityFrom: .35, opacityTo: .02 } },
                colors: [styles.getPropertyValue('--bs-primary').trim() || '#0E6B66'],
                dataLabels: { enabled: false },
                grid: { borderColor: styles.getPropertyValue('--bs-gray-200'), strokeDashArray: 4 },
                tooltip: { y: { formatter: function (v, o) { return Pos.rupiah(v) + ' · ' + daily[o.dataPointIndex].orders + ' pesanan'; } } }
            }).render();
        });
    </script>
@endpush
