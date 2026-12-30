@extends('backend.layout.app')

@section('title', 'Pesanan ' . $order->invoice_no)

@include('backend.pos.partials.module-assets')

@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
    $isCancelled = $order->status === \App\Enums\OrderStatus::Cancelled;
    $showPay = $canPay && ! $order->isPaid() && $order->isOpen() && Route::has('pos.cashier.pay');
    $showComplete = $canPay && $order->isPaid() && $order->isOpen() && Route::has('pos.cashier.complete');
    $showCancel = $canVoid && ! $isCancelled && Route::has('pos.cashier.cancel');
    $customerName = $order->customer_name ?: $order->customer?->name;
@endphp

@section('content')
    <div class="d-flex flex-wrap align-items-center gap-2 mb-4 pm-no-print">
        <a href="{{ route('pos.orders.index') }}" class="btn btn-sm btn-light"><i class="ki-outline ki-arrow-left fs-4"></i>Riwayat pesanan</a>
    </div>

    <div class="pm-hero {{ $isCancelled ? 'pm-hero--slate' : (! $order->isPaid() ? 'pm-hero--amber' : '') }} mb-6">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-4">
            <div class="min-w-0">
                <div class="pm-hero__eyebrow">Antrean #{{ $order->queue_number }} &middot; {{ $order->order_type?->label() }}</div>
                <h1 class="pm-hero__title">{{ $order->invoice_no }}</h1>
                <div class="pm-hero__meta">
                    {{ $order->created_at->translatedFormat('l, d F Y · H.i') }}
                    &middot; {{ $customerName ?: 'Tamu' }}@if ($order->diningTable) &middot; Meja {{ $order->diningTable->code }}@endif
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-start gap-2 pm-no-print">
                @if ($showPay)
                    <button type="button" class="btn btn-hero-solid" data-bs-toggle="modal" data-bs-target="#modal-pay"><i class="ki-outline ki-wallet fs-4"></i>Bayar</button>
                @endif
                @if ($showComplete)
                    <button type="button" class="btn btn-hero-solid" data-action-post="{{ route('pos.cashier.complete', $order) }}"
                        data-title="Selesaikan pesanan ini?" data-text="Status pesanan berubah menjadi selesai." data-confirm="Selesaikan" data-danger="0" data-icon="question">
                        <i class="ki-outline ki-check-circle fs-4"></i>Selesaikan
                    </button>
                @endif
                <div class="btn-group">
                    <a href="{{ route('pos.orders.receipt', ['order' => $order, 'w' => 58, 'print' => 1]) }}" target="_blank" rel="noopener" class="btn btn-hero"><i class="ki-outline ki-printer fs-4"></i>Cetak struk</a>
                    <button type="button" class="btn btn-hero dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Pilih ukuran kertas"></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" target="_blank" rel="noopener" href="{{ route('pos.orders.receipt', ['order' => $order, 'w' => 58, 'print' => 1]) }}">Kertas 58 mm</a></li>
                        <li><a class="dropdown-item" target="_blank" rel="noopener" href="{{ route('pos.orders.receipt', ['order' => $order, 'w' => 80, 'print' => 1]) }}">Kertas 80 mm</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" target="_blank" rel="noopener" href="{{ route('pos.orders.receipt', ['order' => $order, 'w' => 58]) }}">Lihat tanpa cetak</a></li>
                    </ul>
                </div>
                @if ($showCancel)
                    <button type="button" class="btn btn-hero" data-action-post="{{ route('pos.cashier.cancel', $order) }}" data-reason="1"
                        data-title="Batalkan {{ $order->invoice_no }}?"
                        data-text="{{ $order->isPaid() ? 'Pesanan sudah lunas, pembatalan akan mencatat void dan stok dikembalikan.' : 'Pesanan dibatalkan dan stok dikembalikan.' }}"
                        data-placeholder="Alasan pembatalan" data-confirm="Batalkan pesanan">
                        <i class="ki-outline ki-cross-circle fs-4"></i>Batalkan
                    </button>
                @endif
            </div>
        </div>
        <div class="pm-hero__grid">
            <div class="pm-hero__cell">
                <div class="pm-hero__cell-label">Total</div>
                <div class="pm-hero__cell-value">{{ $rp($order->total) }}</div>
            </div>
            <div class="pm-hero__cell">
                <div class="pm-hero__cell-label">Status pesanan</div>
                <div class="pm-hero__cell-value">{{ $order->status?->label() }}</div>
            </div>
            <div class="pm-hero__cell">
                <div class="pm-hero__cell-label">Pembayaran</div>
                <div class="pm-hero__cell-value">{{ $order->payment_status?->label() }}{{ $order->payment_method ? ' · ' . $order->payment_method->label() : '' }}</div>
            </div>
            <div class="pm-hero__cell">
                <div class="pm-hero__cell-label">Kasir</div>
                <div class="pm-hero__cell-value">{{ $order->cashier?->name ?? '-' }}</div>
            </div>
        </div>
    </div>

    @if ($isCancelled && $order->cancel_reason)
        <div class="alert alert-danger d-flex align-items-start gap-3 mb-6">
            <i class="ki-outline ki-information-5 fs-2 text-danger"></i>
            <div>
                <div class="fw-semibold">Alasan pembatalan</div>
                <div>{{ $order->cancel_reason }}</div>
            </div>
        </div>
    @endif

    <div class="row g-5">
        <div class="col-12 col-xl-8">
            <div class="card pm-card h-100">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-teal"><span class="pm-dot-icon"><i class="ki-outline ki-basket"></i></span>Item pesanan</h2>
                    <div class="card-toolbar text-muted fs-7">{{ $order->items->sum('quantity') }} item</div>
                </div>
                <div class="card-body pt-0">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-3 mb-0">
                            <thead>
                                <tr class="text-start text-gray-500 fw-semibold fs-7">
                                    <th class="min-w-175px">Produk</th>
                                    <th class="text-end">Harga</th>
                                    <th class="text-end">Jumlah</th>
                                    <th class="text-end min-w-100px">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-gray-900">{{ $item->product_name }}</div>
                                            @foreach ($item->addons ?? [] as $addon)
                                                <div class="text-muted fs-7">+ {{ $addon['name'] ?? '' }} <span class="pos-money">({{ $rp($addon['price'] ?? 0) }})</span></div>
                                            @endforeach
                                            @if ($item->notes)
                                                <div class="fs-7 text-warning mt-1"><i class="ki-outline ki-notepad fs-7 text-warning"></i> {{ $item->notes }}</div>
                                            @endif
                                            <div class="fs-8 text-muted mt-1">Dapur: {{ $item->kitchen_status?->label() }}</div>
                                        </td>
                                        <td class="text-end">{{ $rp($item->unit_price + $item->addons_total) }}</td>
                                        <td class="text-end">{{ $item->quantity }}</td>
                                        <td class="text-end fw-semibold">{{ $rp($item->subtotal) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($order->notes)
                        <div class="mt-4 p-4 rounded bg-light-warning">
                            <div class="fw-semibold text-gray-800 mb-1">Catatan pesanan</div>
                            <div class="text-gray-700">{{ $order->notes }}</div>
                        </div>
                    @endif

                    <div class="ms-auto mt-5" style="max-width: 380px">
                        <div class="pm-kv"><span class="pm-kv__k">Subtotal</span><span class="pm-kv__v">{{ $rp($order->subtotal) }}</span></div>
                        @if ($order->discount > 0)
                            <div class="pm-kv"><span class="pm-kv__k">Diskon{{ $order->promo ? ' (' . $order->promo->code . ')' : '' }}</span><span class="pm-kv__v text-danger">-{{ $rp($order->discount) }}</span></div>
                        @endif
                        @if ($order->service_charge > 0)
                            <div class="pm-kv"><span class="pm-kv__k">Biaya layanan</span><span class="pm-kv__v">{{ $rp($order->service_charge) }}</span></div>
                        @endif
                        @if ($order->tax > 0)
                            <div class="pm-kv"><span class="pm-kv__k">Pajak</span><span class="pm-kv__v">{{ $rp($order->tax) }}</span></div>
                        @endif
                        <div class="pm-kv pm-kv--total"><span class="pm-kv__k">Total</span><span class="pm-kv__v">{{ $rp($order->total) }}</span></div>
                        @if ($order->isPaid() || $order->paid_amount > 0)
                            <div class="pm-kv"><span class="pm-kv__k">Dibayar</span><span class="pm-kv__v">{{ $rp($order->paid_amount) }}</span></div>
                            <div class="pm-kv"><span class="pm-kv__k">Kembalian</span><span class="pm-kv__v">{{ $rp($order->change_amount) }}</span></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card pm-card mb-5">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-violet"><span class="pm-dot-icon"><i class="ki-outline ki-time"></i></span>Riwayat status</h2>
                </div>
                <div class="card-body pt-0">
                    <ul class="pm-timeline">
                        <li class="pm-accent-blue">
                            <span class="pm-timeline__dot"></span>
                            <div class="pm-timeline__title">Pesanan dibuat</div>
                            <div class="pm-timeline__time">{{ $order->created_at->translatedFormat('d M Y, H.i') }} &middot; {{ $order->cashier?->name ?? 'Sistem' }}</div>
                        </li>
                        @if ($order->paid_at)
                            <li class="pm-accent-green">
                                <span class="pm-timeline__dot"></span>
                                <div class="pm-timeline__title">Dibayar &middot; {{ $order->payment_method?->label() }}</div>
                                <div class="pm-timeline__time">{{ $order->paid_at->translatedFormat('d M Y, H.i') }}</div>
                            </li>
                        @endif
                        @if ($order->completed_at)
                            <li class="pm-accent-teal">
                                <span class="pm-timeline__dot"></span>
                                <div class="pm-timeline__title">Selesai</div>
                                <div class="pm-timeline__time">{{ $order->completed_at->translatedFormat('d M Y, H.i') }}</div>
                            </li>
                        @endif
                        @if ($order->cancelled_at)
                            <li class="pm-accent-rose">
                                <span class="pm-timeline__dot"></span>
                                <div class="pm-timeline__title">Dibatalkan{{ $order->payment_status === \App\Enums\PaymentStatus::Void ? ' (void)' : '' }}</div>
                                <div class="pm-timeline__time">{{ $order->cancelled_at->translatedFormat('d M Y, H.i') }}</div>
                            </li>
                        @endif
                        @if (! $order->paid_at && ! $order->cancelled_at)
                            <li class="pm-accent-amber">
                                <span class="pm-timeline__dot"></span>
                                <div class="pm-timeline__title">Menunggu pembayaran</div>
                                <div class="pm-timeline__time">Belum ada pembayaran tercatat</div>
                            </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="card pm-card">
                <div class="card-header border-0 pt-5">
                    <h2 class="pm-card__title pm-accent-amber"><span class="pm-dot-icon"><i class="ki-outline ki-information-2"></i></span>Info lain</h2>
                </div>
                <div class="card-body pt-0">
                    <div class="pm-kv"><span class="pm-kv__k">Pelanggan</span><span class="pm-kv__v">{{ $customerName ?: 'Tamu' }}</span></div>
                    @if ($order->customer?->phone)
                        <div class="pm-kv"><span class="pm-kv__k">Telepon</span><span class="pm-kv__v">{{ $order->customer->phone }}</span></div>
                    @endif
                    <div class="pm-kv"><span class="pm-kv__k">Meja</span><span class="pm-kv__v">{{ $order->diningTable?->code ?? '-' }}</span></div>
                    <div class="pm-kv"><span class="pm-kv__k">Sumber</span><span class="pm-kv__v">{{ $order->source === 'mobile' ? 'Aplikasi Android' : 'Kasir web' }}</span></div>
                    <div class="pm-kv">
                        <span class="pm-kv__k">Shift</span>
                        <span class="pm-kv__v">
                            @if ($order->shift && Route::has('pos.shifts.show') && auth()->user()->can('shift.operate'))
                                <a href="{{ route('pos.shifts.show', $order->shift) }}">{{ $order->shift->opened_at->translatedFormat('d M, H.i') }}</a>
                            @else
                                {{ $order->shift?->opened_at?->translatedFormat('d M, H.i') ?? '-' }}
                            @endif
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if ($showPay)
        <div class="modal fade" id="modal-pay" tabindex="-1" aria-labelledby="modal-pay-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" id="form-pay" action="{{ route('pos.cashier.pay', $order) }}" novalidate>
                    <div class="modal-header">
                        <h2 class="modal-title fs-4" id="modal-pay-title">Terima pembayaran</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="pm-diff pm-diff--ok d-flex justify-content-between align-items-center mb-5">
                            <span class="fw-semibold">Total tagihan</span>
                            <span class="fs-3 fw-bold pos-money">{{ $rp($order->total) }}</span>
                        </div>
                        <div class="mb-5">
                            <label class="form-label required" for="pay-method">Metode bayar</label>
                            <select class="form-select" id="pay-method" name="payment_method" required>
                                @foreach ($methods as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3" id="pay-cash-group">
                            <label class="form-label required" for="pay-amount">Uang diterima</label>
                            <input type="text" inputmode="numeric" data-money class="form-control form-control-lg" id="pay-amount" name="paid_amount" placeholder="0" autocomplete="off">
                            <div class="d-flex flex-wrap gap-2 mt-3" id="pay-quick">
                                <button type="button" class="btn btn-sm btn-light-primary" data-amount="{{ $order->total }}">Uang pas</button>
                                @foreach ([20000, 50000, 100000] as $nominal)
                                    @if ($nominal > $order->total)
                                        <button type="button" class="btn btn-sm btn-light" data-amount="{{ $nominal }}">{{ $rp($nominal) }}</button>
                                    @endif
                                @endforeach
                            </div>
                            <div class="mt-4 fs-6">Kembalian: <strong class="pos-money" id="pay-change">Rp0</strong></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="indicator-label">Simpan pembayaran</span>
                            <span class="indicator-progress">Menyimpan… <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@if ($showPay)
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var total = {{ (int) $order->total }};
                var form = document.getElementById('form-pay');
                var amount = document.getElementById('pay-amount');
                var method = document.getElementById('pay-method');
                var cashGroup = document.getElementById('pay-cash-group');
                var change = document.getElementById('pay-change');

                function refresh() {
                    var isCash = method.value === 'cash';
                    cashGroup.style.display = isCash ? '' : 'none';
                    var paid = Pos.parseNumber(amount.value);
                    change.textContent = Pos.rupiah(Math.max(0, paid - total));
                    change.classList.toggle('text-danger', isCash && paid > 0 && paid < total);
                }

                $(method).on('change', refresh);
                amount.addEventListener('input', refresh);
                document.getElementById('pay-quick').addEventListener('click', function (e) {
                    var b = e.target.closest('[data-amount]');
                    if (!b) { return; }
                    amount.value = Number(b.getAttribute('data-amount')).toLocaleString('id-ID');
                    refresh();
                });
                refresh();

                form.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var button = form.querySelector('[type="submit"]');
                    var body = { payment_method: method.value };
                    body.paid_amount = method.value === 'cash' ? Pos.parseNumber(amount.value) : total;

                    if (method.value === 'cash' && body.paid_amount < total) {
                        Pos.showErrors(form, { paid_amount: ['Uang diterima kurang dari total tagihan.'] });
                        return;
                    }

                    button.disabled = true;
                    button.setAttribute('data-kt-indicator', 'on');
                    Pos.ajax(form.getAttribute('action'), { method: 'POST', body: body })
                        .then(function (res) {
                            bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-pay')).hide();
                            Pos.toast('success', res.message || 'Pembayaran tersimpan.');
                            setTimeout(function () { window.location.reload(); }, 450);
                        })
                        .catch(function (err) {
                            button.disabled = false;
                            button.removeAttribute('data-kt-indicator');
                            if (err.status === 422 && err.errors && Object.keys(err.errors).length) {
                                Pos.showErrors(form, err.errors);
                            } else {
                                Pos.toast('error', err.message);
                            }
                        });
                });
            });
        </script>
    @endpush
@endif
