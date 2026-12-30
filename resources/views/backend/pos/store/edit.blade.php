@extends('backend.layout.app')

@section('title', 'Profil toko')

@include('backend.pos.partials.module-assets')

@php
    $endsAt = $tenant->accessEndsAt();
    $daysLeft = $tenant->daysLeft();
    $percent = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', ''), '0'), ',');
@endphp

@section('content')
    @include('backend.pos.partials.page-header', [
        'title' => 'Profil toko',
        'subtitle' => 'Identitas toko, pajak, dan teks yang tercetak di struk.',
    ])

    <div class="pm-hero mb-6">
        <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
            <div class="d-flex align-items-center justify-content-center bg-white rounded-3 overflow-hidden flex-none" style="width: 72px; height: 72px">
                @if ($tenant->logo_url)
                    <img src="{{ $tenant->logo_url }}" alt="Logo {{ $tenant->name }}" style="max-width: 100%; max-height: 100%; object-fit: contain">
                @else
                    <i class="ki-outline ki-shop fs-2x text-primary"></i>
                @endif
            </div>
            <div class="flex-grow-1 min-w-0">
                <div class="pm-hero__eyebrow">{{ $tenant->code }} &middot; {{ $tenant->business_type?->label() }}</div>
                <h2 class="pm-hero__title mb-1">{{ $tenant->name }}</h2>
                <div class="pm-hero__meta">{{ collect([$tenant->address, $tenant->city])->filter()->implode(', ') ?: 'Alamat belum diisi' }}</div>
            </div>
            @if (Route::has('pos.billing.index') && auth()->user()->can('view_billing'))
                <a href="{{ route('pos.billing.index') }}" class="btn btn-hero"><i class="ki-outline ki-crown fs-4"></i>Langganan</a>
            @endif
        </div>
        <div class="pm-hero__grid">
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Paket</div><div class="pm-hero__cell-value">{{ $tenant->plan?->name ?? 'Belum ada' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Status</div><div class="pm-hero__cell-value">{{ $tenant->status?->label() }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Aktif sampai</div><div class="pm-hero__cell-value">{{ $endsAt?->translatedFormat('d M Y') ?? 'Tanpa batas' }}</div></div>
            <div class="pm-hero__cell"><div class="pm-hero__cell-label">Sisa hari</div><div class="pm-hero__cell-value">{{ $daysLeft === null ? '–' : $daysLeft . ' hari' }}</div></div>
        </div>
    </div>

    <form method="POST" action="{{ route('pos.store.update') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @method('PUT')

        <div class="row g-5">
            <div class="col-12 col-xl-8">
                <div class="card pm-card mb-5">
                    <div class="card-header border-0 pt-5">
                        <h2 class="pm-card__title pm-accent-teal"><span class="pm-dot-icon"><i class="ki-outline ki-shop"></i></span>Identitas toko</h2>
                    </div>
                    <div class="card-body pt-0">
                        <div class="row g-4">
                            <div class="col-12 col-md-7">
                                <label class="form-label required" for="name">Nama toko</label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $tenant->name) }}" maxlength="120" required data-preview="name">
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label required" for="business_type">Jenis usaha</label>
                                <select class="form-select @error('business_type') is-invalid @enderror" id="business_type" name="business_type" required>
                                    @foreach ($businessTypes as $value => $label)
                                        <option value="{{ $value }}" @selected(old('business_type', $tenant->business_type?->value) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('business_type')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="phone">Telepon / WhatsApp</label>
                                <input type="text" inputmode="tel" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone" value="{{ old('phone', $tenant->phone) }}" maxlength="30" placeholder="08xx" data-preview="phone">
                                @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="email">Email toko</label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $tenant->email) }}" maxlength="150">
                                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-8">
                                <label class="form-label" for="address">Alamat</label>
                                <textarea class="form-control @error('address') is-invalid @enderror" id="address" name="address" rows="2" maxlength="500" data-preview="address">{{ old('address', $tenant->address) }}</textarea>
                                @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="city">Kota</label>
                                <input type="text" class="form-control @error('city') is-invalid @enderror" id="city" name="city" value="{{ old('city', $tenant->city) }}" maxlength="80" data-preview="city">
                                @error('city')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="logo">Logo</label>
                                <input type="file" class="form-control @error('logo') is-invalid @enderror" id="logo" name="logo" accept="image/jpeg,image/png,image/webp">
                                <div class="form-text">JPG, PNG, atau WEBP, maksimal 1 MB. Logo tampil di struk dalam hitam putih.</div>
                                @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @if ($tenant->logo)
                                    <label class="form-check form-check-custom form-check-solid mt-3">
                                        <input class="form-check-input" type="checkbox" name="remove_logo" value="1">
                                        <span class="form-check-label">Hapus logo saat ini</span>
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card pm-card mb-5">
                    <div class="card-header border-0 pt-5">
                        <h2 class="pm-card__title pm-accent-amber"><span class="pm-dot-icon"><i class="ki-outline ki-percentage"></i></span>Pajak & layanan</h2>
                    </div>
                    <div class="card-body pt-0">
                        <div class="row g-4">
                            <div class="col-12 col-md-6">
                                <label class="form-label required" for="tax_percent">Pajak (PB1/PPN)</label>
                                <div class="input-group">
                                    <input type="text" inputmode="decimal" class="form-control @error('tax_percent') is-invalid @enderror" id="tax_percent" name="tax_percent" value="{{ old('tax_percent', $percent($tenant->tax_percent)) }}" required>
                                    <span class="input-group-text">%</span>
                                </div>
                                @error('tax_percent')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <div class="form-text">Isi 0 bila tidak memungut pajak.</div>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label required" for="service_percent">Biaya layanan</label>
                                <div class="input-group">
                                    <input type="text" inputmode="decimal" class="form-control @error('service_percent') is-invalid @enderror" id="service_percent" name="service_percent" value="{{ old('service_percent', $percent($tenant->service_percent)) }}" required>
                                    <span class="input-group-text">%</span>
                                </div>
                                @error('service_percent')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <input type="hidden" name="use_tables" value="0">
                                <label class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" name="use_tables" value="1" @checked(old('use_tables', $tenant->use_tables))>
                                    <span class="form-check-label">Pakai nomor meja di kasir</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card pm-card">
                    <div class="card-header border-0 pt-5">
                        <h2 class="pm-card__title pm-accent-violet"><span class="pm-dot-icon"><i class="ki-outline ki-printer"></i></span>Teks struk</h2>
                    </div>
                    <div class="card-body pt-0">
                        <div class="mb-4">
                            <label class="form-label" for="receipt_header">Kepala struk</label>
                            <input type="text" class="form-control @error('receipt_header') is-invalid @enderror" id="receipt_header" name="receipt_header" value="{{ old('receipt_header', $tenant->receipt_header) }}" maxlength="255" placeholder="Mis. Kopi & roti sejak 2019" data-preview="header">
                            @error('receipt_header')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="receipt_footer">Kaki struk</label>
                            <input type="text" class="form-control @error('receipt_footer') is-invalid @enderror" id="receipt_footer" name="receipt_footer" value="{{ old('receipt_footer', $tenant->receipt_footer) }}" maxlength="255" placeholder="Mis. Terima kasih, sampai ketemu lagi" data-preview="footer">
                            @error('receipt_footer')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Bisa diisi info Wi-Fi, akun Instagram, atau kebijakan penukaran.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-4">
                <div class="card pm-card mb-5 position-sticky" style="top: 90px">
                    <div class="card-header border-0 pt-5">
                        <h2 class="pm-card__title pm-accent-blue"><span class="pm-dot-icon"><i class="ki-outline ki-eye"></i></span>Pratinjau struk</h2>
                    </div>
                    <div class="card-body pt-0">
                        <div class="rounded-3 p-5" style="background: var(--bs-gray-100)">
                            <div class="pm-receipt-preview" aria-live="polite">
                                <div class="text-center">
                                    <div class="fw-bold text-uppercase" style="font-size: 14px" data-out="name">{{ $tenant->name }}</div>
                                    <div data-out="header">{{ $tenant->receipt_header }}</div>
                                    <div><span data-out="address">{{ $tenant->address }}</span><span data-out="city-sep">{{ $tenant->address && $tenant->city ? ', ' : '' }}</span><span data-out="city">{{ $tenant->city }}</span></div>
                                    <div data-out="phone-wrap">{{ $tenant->phone ? 'Telp. ' . $tenant->phone : '' }}</div>
                                </div>
                                <hr>
                                <div class="d-flex justify-content-between"><span>Es kopi susu</span><span>22.000</span></div>
                                <div class="d-flex justify-content-between"><span>Roti bakar</span><span>18.000</span></div>
                                <hr>
                                <div class="d-flex justify-content-between fw-bold"><span>TOTAL</span><span>Rp40.000</span></div>
                                <hr>
                                <div class="text-center" data-out="footer">{{ $tenant->receipt_footer }}</div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mt-5"><i class="ki-outline ki-check fs-3"></i>Simpan profil</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function val(key) {
                var el = document.querySelector('[data-preview="' + key + '"]');
                return el ? el.value.trim() : '';
            }
            function out(key, text) {
                var el = document.querySelector('[data-out="' + key + '"]');
                if (el) { el.textContent = text; }
            }
            function refresh() {
                out('name', val('name') || 'Nama toko');
                out('header', val('header'));
                out('address', val('address'));
                out('city', val('city'));
                out('city-sep', val('address') && val('city') ? ', ' : '');
                out('phone-wrap', val('phone') ? 'Telp. ' + val('phone') : '');
                out('footer', val('footer'));
            }
            document.querySelectorAll('[data-preview]').forEach(function (el) { el.addEventListener('input', refresh); });
        });
    </script>
@endpush
