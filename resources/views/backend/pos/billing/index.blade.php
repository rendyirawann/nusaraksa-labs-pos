@extends('backend.layout.app')

@section('title', 'Langganan')

@include('backend.pos.partials.module-assets')

@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
    $endsAt = $tenant->accessEndsAt();
    $daysLeft = $tenant->daysLeft();
    $hasAccess = $tenant->hasAccess();
    $contactEmail = config('mail.from.address');
    $orderablePlans = $plans->where('is_contact_only', false);
    $heroClass = ! $hasAccess ? 'pm-hero--amber' : ($daysLeft !== null && $daysLeft <= 7 ? 'pm-hero--amber' : '');
@endphp

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Langganan',
        'subtitle' => 'Lihat paket aktif, bandingkan paket, dan ajukan perpanjangan.',
    ])

    <div class="pm-hero {{ $heroClass }} mb-6">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-4">
            <div>
                <div class="pm-hero__eyebrow">Paket saat ini</div>
                <h2 class="pm-hero__title">{{ $tenant->plan?->name ?? 'Belum ada paket' }}</h2>
                <div class="pm-hero__meta">
                    @if (! $hasAccess)
                        Masa aktif sudah berakhir. Kasir dan laporan dikunci sampai langganan diperpanjang.
                    @elseif ($endsAt)
                        {{ $tenant->status === \App\Enums\TenantStatus::Trial ? 'Masa coba' : 'Aktif' }} sampai {{ $endsAt->translatedFormat('d F Y') }}
                    @else
                        Aktif tanpa batas waktu
                    @endif
                </div>
            </div>
            @if (! $pending && $orderablePlans->isNotEmpty())
                <div><a href="#form-billing" class="btn btn-hero-solid"><i class="ki-outline ki-arrow-circle-right fs-4"></i>Perpanjang sekarang</a></div>
            @endif
        </div>
        <div class="pm-hero__grid">
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Status</div><div class="pm-hero__cell-value">{{ $tenant->status?->label() }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Berakhir</div><div class="pm-hero__cell-value">{{ $endsAt?->translatedFormat('d M Y') ?? '–' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Sisa hari</div><div class="pm-hero__cell-value">{{ $daysLeft === null ? '–' : $daysLeft . ' hari' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Biaya bulanan</div><div class="pm-hero__cell-value">{{ $tenant->plan ? $rp($tenant->plan->price_monthly) : '–' }}</div></div>
        </div>
    </div>

    @if ($pending)
        <div class="alert alert-warning d-flex flex-column flex-md-row gap-3 align-items-md-center mb-6">
            <i class="ki-outline ki-time fs-2x text-warning"></i>
            <div class="flex-grow-1">
                <div class="fw-semibold fs-5 text-gray-900">Pengajuan sedang diproses</div>
                <div class="text-gray-700">Paket {{ $pending->plan?->name }} {{ $pending->period_months }} bulan ({{ $rp($pending->amount) }}), diajukan {{ $pending->created_at->translatedFormat('d M Y H.i') }}. Kami akan mengaktifkan setelah pembayaran dicek.</div>
            </div>
        </div>
    @endif

    <h2 class="fs-4 fw-semibold text-gray-900 mb-4">Pilihan paket</h2>
    <div class="row g-5 mb-8">
        @foreach ($plans as $plan)
            @php($isCurrent = $tenant->plan_id === $plan->id)
            <div class="col-12 col-md-6 col-xl-4">
                <div class="pm-plan {{ $plan->is_featured ? 'pm-plan--featured' : '' }} {{ $isCurrent ? 'pm-plan--current' : '' }}">
                    @if ($isCurrent)
                        <span class="pm-plan__badge badge badge-primary">Paket Anda</span>
                    @elseif ($plan->is_featured)
                        <span class="pm-plan__badge badge badge-warning">Paling dipilih</span>
                    @endif
                    <div class="fs-4 fw-bold text-gray-900">{{ $plan->name }}</div>
                    <div class="text-muted mb-4">{{ $plan->tagline }}</div>
                    @if ($plan->is_contact_only)
                        <div class="pm-plan__price mb-4">Harga khusus</div>
                    @else
                        <div class="mb-4"><span class="pm-plan__price">{{ $rp($plan->price_monthly) }}</span><span class="text-muted"> / bulan</span></div>
                    @endif
                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <span class="badge badge-light-primary"><i class="ki-outline ki-profile-user fs-7 me-1 text-primary"></i>{{ $plan->max_users ? $plan->max_users . ' staf' : 'Staf tanpa batas' }}</span>
                        <span class="badge badge-light-warning"><i class="ki-outline ki-coffee fs-7 me-1 text-warning"></i>{{ $plan->max_products ? number_format($plan->max_products, 0, ',', '.') . ' produk' : 'Produk tanpa batas' }}</span>
                    </div>
                    <ul>
                        @foreach ($plan->features ?? [] as $feature)
                            <li><i class="ki-outline ki-check-circle fs-5"></i><span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                    <div class="mt-auto">
                        @if ($plan->is_contact_only)
                            <a href="mailto:{{ $contactEmail }}?subject={{ rawurlencode('Paket ' . $plan->name . ' untuk ' . $tenant->name) }}" class="btn btn-light-primary w-100"><i class="ki-outline ki-sms fs-4"></i>Hubungi kami</a>
                        @elseif (! $pending)
                            <button type="button" class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-light-primary' }} w-100" data-pick-plan="{{ $plan->id }}">{{ $isCurrent ? 'Perpanjang paket ini' : 'Pilih paket ini' }}</button>
                        @else
                            <button type="button" class="btn btn-light w-100" disabled>Menunggu pengajuan diproses</button>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-5">
        <div class="col-12 col-xl-5">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-green"><span class="pm-dot-icon"><i class="ki-outline ki-send"></i></span>Ajukan perpanjangan</h2>
                </div>
                <div class="card-body pt-0">
                    @if ($pending)
                        <div class="pm-empty"><i class="ki-outline ki-time"></i>Pengajuan baru bisa dibuat setelah pengajuan sebelumnya diproses.</div>
                    @elseif ($orderablePlans->isEmpty())
                        <div class="pm-empty"><i class="ki-outline ki-information-2"></i>Belum ada paket yang bisa diajukan.</div>
                    @else
                        <form method="POST" action="{{ route('pos.billing.store') }}" id="form-billing" novalidate>
                            @csrf
                            <div class="mb-4">
                                <label class="form-label required" for="plan_id">Paket</label>
                                <select class="form-select @error('plan_id') is-invalid @enderror" id="plan_id" name="plan_id" required>
                                    @foreach ($orderablePlans as $plan)
                                        <option value="{{ $plan->id }}" data-price="{{ $plan->price_monthly }}" @selected((int) old('plan_id', $tenant->plan_id ?: $orderablePlans->first()->id) === $plan->id)>{{ $plan->name }} — {{ $rp($plan->price_monthly) }}/bulan</option>
                                    @endforeach
                                </select>
                                @error('plan_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="row g-4 mb-4">
                                <div class="col-12 col-sm-6">
                                    <label class="form-label required" for="period_months">Lama langganan</label>
                                    <select class="form-select @error('period_months') is-invalid @enderror" id="period_months" name="period_months" required>
                                        @foreach ($periods as $months)
                                            <option value="{{ $months }}" @selected((int) old('period_months', 1) === $months)>{{ $months }} bulan</option>
                                        @endforeach
                                    </select>
                                    @error('period_months')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label required" for="payment_method">Cara bayar</label>
                                    <select class="form-select @error('payment_method') is-invalid @enderror" id="payment_method" name="payment_method" required>
                                        @foreach ($methods as $value => $label)
                                            <option value="{{ $value }}" @selected(old('payment_method', 'transfer') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('payment_method')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="mb-4">
                                <label class="form-label" for="payment_reference">Nomor referensi / nama pengirim</label>
                                <input type="text" class="form-control @error('payment_reference') is-invalid @enderror" id="payment_reference" name="payment_reference" value="{{ old('payment_reference') }}" maxlength="120" placeholder="Mis. BCA a.n. Raka, ref 123456">
                                @error('payment_reference')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-5">
                                <label class="form-label" for="notes">Catatan</label>
                                <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="2" maxlength="500">{{ old('notes') }}</textarea>
                                @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="pm-diff pm-diff--ok d-flex justify-content-between align-items-center mb-5">
                                <span class="fw-semibold">Total bayar</span>
                                <span class="fs-3 fw-bold pos-money" id="billing-total">Rp0</span>
                            </div>
                            <button type="submit" class="btn btn-primary w-100"><i class="ki-outline ki-send fs-4"></i>Kirim pengajuan</button>
                            <p class="text-muted fs-7 mt-3 mb-0">Setelah transfer, isi nomor referensinya agar pembayaran cepat dicocokkan. Masa aktif baru dihitung dari akhir masa aktif sekarang.</p>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-7">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-blue"><span class="pm-dot-icon"><i class="ki-outline ki-document"></i></span>Riwayat langganan</h2>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-3 mb-0 pm-table">
                            <thead>
                                <tr class="text-start text-gray-500 fw-semibold fs-7">
                                    <th class="min-w-100px">Diajukan</th>
                                    <th>Paket</th>
                                    <th class="text-end">Jumlah</th>
                                    <th>Status</th>
                                    <th class="min-w-125px">Periode</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subscriptions as $sub)
                                    <tr>
                                        <td>
                                            <div>{{ $sub->created_at->translatedFormat('d M Y') }}</div>
                                            <div class="text-muted fs-7">{{ $sub->requester?->name ?? 'Platform' }}</div>
                                        </td>
                                        <td>{{ $sub->plan?->name ?? '-' }} <span class="text-muted fs-7">&middot; {{ $sub->period_months }} bln</span></td>
                                        <td class="text-end fw-semibold">{{ $rp($sub->amount) }}</td>
                                        <td>
                                            {!! \App\Support\PosBadge::subscription($sub->status) !!}
                                            @if ($sub->status === \App\Enums\SubscriptionStatus::Rejected && $sub->notes)
                                                <div class="text-muted fs-8 mt-1">{{ \Illuminate\Support\Str::limit($sub->notes, 80) }}</div>
                                            @endif
                                        </td>
                                        <td class="fs-7">{{ $sub->starts_at ? $sub->starts_at->translatedFormat('d M Y') . ' – ' . $sub->ends_at?->translatedFormat('d M Y') : '–' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><div class="pm-empty"><i class="ki-outline ki-document"></i>Belum ada riwayat langganan.</div></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var plan = document.getElementById('plan_id');
            var period = document.getElementById('period_months');
            var total = document.getElementById('billing-total');
            if (!plan) { return; }

            function refresh() {
                var option = plan.options[plan.selectedIndex];
                var price = option ? Number(option.getAttribute('data-price')) : 0;
                total.textContent = Pos.rupiah(price * Number(period.value || 1));
            }
            $(plan).on('change', refresh);
            $(period).on('change', refresh);
            refresh();

            document.querySelectorAll('[data-pick-plan]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    $(plan).val(btn.getAttribute('data-pick-plan')).trigger('change');
                    document.getElementById('form-billing').scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            });
        });
    </script>
@endpush
