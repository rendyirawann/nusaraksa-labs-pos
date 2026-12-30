@extends('backend.layout.app')

@section('title', 'Kasir')

@push('stylesheets')
    <link href="{{ asset('assets/css/pos-cashier.css') }}?v={{ @filemtime(public_path('assets/css/pos-cashier.css')) }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
    @php
        $kasirConfig = [
            'catalog' => $catalog,
            'tenant' => ['use_tables' => (bool) $tenant->use_tables && $tables->isNotEmpty(), 'tax' => (float) $tenant->tax_percent, 'service' => (float) $tenant->service_percent],
            'canVoid' => $canVoid,
            'canPay' => $canPay,
            'urls' => [
                'catalog' => route('pos.cashier.catalog'),
                'running' => route('pos.cashier.running'),
                'customers' => route('pos.cashier.customers'),
                'preview' => route('pos.cashier.preview'),
                'store' => route('pos.cashier.store'),
                'addItems' => route('pos.cashier.add-items', ['order' => '__ID__']),
                'pay' => route('pos.cashier.pay', ['order' => '__ID__']),
                'complete' => route('pos.cashier.complete', ['order' => '__ID__']),
                'cancel' => route('pos.cashier.cancel', ['order' => '__ID__']),
                'receipt' => route('pos.orders.receipt', ['order' => '__ID__']),
                'shiftOpen' => Route::has('pos.shifts.open') ? route('pos.shifts.open') : null,
            ],
        ];
    @endphp
    <div class="kasir" id="kasir" data-config='@json($kasirConfig)'>

        {{-- Bar atas: status shift & pesanan berjalan --}}
        <div class="kasir__top">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <h1 class="fs-3 fw-semibold text-gray-900 mb-0">Kasir</h1>
                @if ($shift)
                    <span class="badge badge-light-success fs-7" title="Shift dibuka {{ \Illuminate\Support\Carbon::parse($shift['opened_at'])->format('H.i') }}">Shift berjalan</span>
                @elseif (! $needsShift)
                    <span class="badge badge-light fs-7">Tanpa shift</span>
                @endif
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-light" data-kasir-refresh aria-label="Muat ulang menu" title="Muat ulang menu">
                    <i class="ki-outline ki-arrows-circle fs-4"></i><span class="d-none d-sm-inline">Muat ulang</span>
                </button>
                <button type="button" class="btn btn-sm btn-light-primary" data-bs-toggle="offcanvas" data-bs-target="#kasir-running">
                    <i class="ki-outline ki-receipt-square fs-4"></i>Berjalan <span class="badge badge-primary ms-1" data-running-count>0</span>
                </button>
            </div>
        </div>

        @if ($needsShift)
            <div class="kasir__gate card mb-5" data-shift-gate>
                <div class="card-body d-flex flex-column flex-md-row align-items-md-center gap-4">
                    <div class="flex-grow-1">
                        <h2 class="fs-4 fw-semibold mb-1">Buka shift dulu</h2>
                        <p class="text-muted mb-0">Hitung uang di laci, lalu masukkan sebagai modal awal. Penjualan tunai shift ini akan dicocokkan saat tutup.</p>
                    </div>
                    <form class="d-flex gap-2 flex-wrap" data-shift-form novalidate>
                        <div>
                            <label class="visually-hidden" for="opening_cash">Modal awal</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" data-money class="form-control w-150px" id="opening_cash" name="opening_cash" placeholder="300.000" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Buka shift</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="kasir__body {{ $needsShift ? 'is-locked' : '' }}">
            {{-- Katalog --}}
            <section class="kasir__catalog" aria-label="Menu">
                <div class="kasir__search">
                    <i class="ki-outline ki-magnifier fs-3"></i>
                    <input type="search" class="form-control form-control-solid" placeholder="Cari menu atau SKU" data-kasir-search aria-label="Cari menu" autocomplete="off">
                </div>
                <div class="kasir__chips" role="tablist" aria-label="Kategori" data-kasir-categories></div>
                <div class="kasir__grid" data-kasir-grid aria-live="polite"></div>
            </section>

            {{-- Keranjang --}}
            <aside class="kasir__cart" id="kasir-cart" aria-label="Pesanan">
                <div class="kasir__cart-head">
                    <div>
                        <h2 class="fs-4 fw-semibold mb-0" data-cart-title>Pesanan baru</h2>
                        <span class="text-muted fs-7" data-cart-subtitle></span>
                    </div>
                    <button type="button" class="btn btn-sm btn-icon btn-light d-lg-none" data-cart-close aria-label="Tutup keranjang"><i class="ki-outline ki-cross fs-3"></i></button>
                </div>

                <div class="kasir__cart-scroll">
                    <div class="kasir__fields" data-cart-fields>
                        <div class="btn-group w-100 mb-3" role="group" aria-label="Jenis pesanan">
                            @foreach ($orderTypes as $value => $label)
                                <input type="radio" class="btn-check" name="order_type" id="ot-{{ $value }}" value="{{ $value }}" @checked($loop->first) autocomplete="off">
                                <label class="btn btn-sm btn-outline btn-outline-primary btn-active-primary" for="ot-{{ $value }}">{{ $label }}</label>
                            @endforeach
                        </div>

                        @if ($tables->isNotEmpty() && $tenant->use_tables)
                            <div class="mb-3" data-table-field>
                                <label class="form-label fs-7 mb-1" for="kasir-table">Meja</label>
                                <select class="form-select form-select-sm" id="kasir-table" data-placeholder="Pilih meja" data-allow-clear>
                                    <option value=""></option>
                                    @foreach ($tables as $t)
                                        <option value="{{ $t->id }}">{{ $t->code }}{{ $t->area ? ' · ' . $t->area : '' }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="row g-2 mb-3">
                            <div class="{{ $customersEnabled ? 'col-6' : 'col-12' }}">
                                <label class="form-label fs-7 mb-1" for="kasir-name">Nama pemesan</label>
                                <input type="text" class="form-control form-control-sm" id="kasir-name" maxlength="100" placeholder="Opsional">
                            </div>
                            @if ($customersEnabled)
                                <div class="col-6">
                                    <label class="form-label fs-7 mb-1" for="kasir-customer">Pelanggan</label>
                                    <select class="form-select form-select-sm" id="kasir-customer" data-ajax-url="{{ route('pos.cashier.customers') }}" data-placeholder="Cari pelanggan" data-allow-clear>
                                        <option value=""></option>
                                    </select>
                                </div>
                            @endif
                        </div>
                    </div>

                    <ul class="kasir__lines" data-cart-lines aria-live="polite"></ul>

                    <div class="kasir__empty" data-cart-empty>
                        <i class="ki-outline ki-handcart fs-2x text-gray-400"></i>
                        <p class="mb-0">Ketuk menu untuk menambahkan.</p>
                    </div>

                    <div class="kasir__extras" data-cart-extras>
                        @if ($promoEnabled)
                            <div class="input-group input-group-sm mb-2">
                                <input type="text" class="form-control text-uppercase" placeholder="Kode promo" data-promo-input maxlength="40" aria-label="Kode promo">
                                <button class="btn btn-light" type="button" data-promo-apply>Pakai</button>
                            </div>
                        @endif
                        <textarea class="form-control form-control-sm" rows="1" maxlength="500" placeholder="Catatan pesanan" data-order-notes aria-label="Catatan pesanan"></textarea>
                    </div>
                </div>

                <div class="kasir__cart-foot">
                    <dl class="kasir__totals" data-cart-totals>
                        <div><dt>Subtotal</dt><dd data-t="subtotal">Rp0</dd></div>
                        <div data-row="discount" hidden><dt>Diskon <span data-promo-name></span></dt><dd data-t="discount">-Rp0</dd></div>
                        <div data-row="service_charge" hidden><dt>Layanan</dt><dd data-t="service_charge">Rp0</dd></div>
                        <div data-row="tax" hidden><dt>Pajak</dt><dd data-t="tax">Rp0</dd></div>
                        <div class="kasir__grand"><dt>Total</dt><dd data-t="total">Rp0</dd></div>
                    </dl>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light flex-grow-1" data-action="save" disabled>Bayar nanti</button>
                        <button type="button" class="btn btn-primary flex-grow-1" data-action="pay" disabled>Bayar</button>
                    </div>
                    <button type="button" class="btn btn-sm btn-link text-muted w-100 mt-1" data-action="reset" hidden>Batalkan tambah item</button>
                </div>
            </aside>
        </div>

        {{-- Bar keranjang di HP --}}
        <button type="button" class="kasir__bar d-lg-none" data-cart-open hidden>
            <span class="kasir__bar-count" data-bar-count>0 item</span>
            <span class="kasir__bar-total" data-bar-total>Rp0</span>
            <span class="kasir__bar-cta">Lihat pesanan <i class="ki-outline ki-arrow-right fs-4"></i></span>
        </button>
        <div class="kasir__backdrop d-lg-none" data-cart-backdrop></div>
    </div>

    {{-- Pilihan tambahan produk --}}
    <div class="modal fade" id="modal-addon" tabindex="-1" aria-labelledby="modal-addon-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title fs-4" id="modal-addon-title" data-addon-name></h2>
                        <span class="text-muted fs-7" data-addon-price></span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <fieldset class="mb-5">
                        <legend class="form-label fs-6">Tambahan</legend>
                        <div class="d-grid gap-2" data-addon-list></div>
                    </fieldset>
                    <label class="form-label" for="addon-notes">Catatan item</label>
                    <input type="text" class="form-control" id="addon-notes" maxlength="200" placeholder="Mis. less ice, tanpa gula" data-addon-notes>
                </div>
                <div class="modal-footer justify-content-between flex-nowrap">
                    <div class="kasir__stepper" aria-label="Jumlah">
                        <button type="button" class="btn btn-icon btn-light" data-addon-qty="-1" aria-label="Kurangi"><i class="ki-outline ki-minus fs-3"></i></button>
                        <output class="fs-4 fw-semibold pos-num" data-addon-qty-value>1</output>
                        <button type="button" class="btn btn-icon btn-light" data-addon-qty="1" aria-label="Tambah"><i class="ki-outline ki-plus fs-3"></i></button>
                    </div>
                    <button type="button" class="btn btn-primary" data-addon-submit>Tambah · <span data-addon-total></span></button>
                </div>
            </div>
        </div>
    </div>

    {{-- Pembayaran --}}
    <div class="modal fade" id="modal-pay" tabindex="-1" aria-labelledby="modal-pay-title" aria-hidden="true" data-bs-backdrop="static">
        <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
            <form class="modal-content" data-pay-form novalidate>
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title fs-4" id="modal-pay-title">Pembayaran</h2>
                        <span class="text-muted fs-7" data-pay-subtitle></span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="kasir__due">
                        <span>Total tagihan</span>
                        <strong class="pos-money" data-pay-total>Rp0</strong>
                    </div>

                    <div class="kasir__methods" role="radiogroup" aria-label="Metode bayar">
                        @foreach ($paymentMethods as $value => $label)
                            <input type="radio" class="btn-check" name="payment_method" id="pm-{{ $value }}" value="{{ $value }}" @checked($loop->first)>
                            <label class="btn btn-outline btn-outline-dashed btn-active-light-primary" for="pm-{{ $value }}">{{ $label }}</label>
                        @endforeach
                    </div>

                    <div data-cash-fields>
                        <label class="form-label mt-5" for="paid_amount">Uang diterima</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text">Rp</span>
                            <input type="text" inputmode="numeric" data-money class="form-control fs-2 fw-semibold pos-num" id="paid_amount" name="paid_amount" autocomplete="off">
                        </div>
                        <div class="kasir__quick" data-quick-amounts></div>
                        <div class="kasir__change">
                            <span>Kembalian</span>
                            <strong class="pos-money" data-pay-change>Rp0</strong>
                        </div>
                    </div>
                    <p class="text-muted fs-7 mt-4 mb-0" data-noncash-hint hidden>Pastikan pembayaran sudah masuk sebelum menekan Konfirmasi.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Kembali</button>
                    <button type="submit" class="btn btn-primary flex-grow-1 flex-sm-grow-0">
                        <span class="indicator-label">Konfirmasi bayar</span>
                        <span class="indicator-progress">Memproses… <span class="spinner-border spinner-border-sm align-middle ms-2"></span></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Selesai --}}
    <div class="modal fade" id="modal-done" tabindex="-1" aria-labelledby="modal-done-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body text-center py-10">
                    <div class="kasir__queue" aria-hidden="true"><span class="pos-dot"></span><span data-done-queue>#0</span></div>
                    <h2 class="fs-3 fw-semibold mt-4 mb-1" id="modal-done-title" data-done-title>Pembayaran diterima</h2>
                    <p class="text-muted mb-0" data-done-detail></p>
                    <p class="fs-2 fw-semibold mt-3 mb-0 pos-money" data-done-change></p>
                </div>
                <div class="modal-footer flex-wrap justify-content-center gap-2">
                    <a href="#" target="_blank" rel="noopener" class="btn btn-light" data-done-print="58"><i class="ki-outline ki-printer fs-4"></i>Struk 58 mm</a>
                    <a href="#" target="_blank" rel="noopener" class="btn btn-light" data-done-print="80"><i class="ki-outline ki-printer fs-4"></i>Struk 80 mm</a>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal" autofocus>Pesanan baru</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Pesanan berjalan --}}
    <div class="offcanvas offcanvas-end kasir__running" tabindex="-1" id="kasir-running" aria-labelledby="kasir-running-title">
        <div class="offcanvas-header border-bottom">
            <h2 class="offcanvas-title fs-4 fw-semibold" id="kasir-running-title">Pesanan berjalan</h2>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
        <div class="offcanvas-body p-0">
            <div class="p-4 border-bottom">
                <input type="search" class="form-control form-control-sm" placeholder="Cari antrean, nama, atau meja" data-running-search aria-label="Cari pesanan berjalan">
            </div>
            <ul class="list-unstyled mb-0" data-running-list></ul>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/pos-cashier.js') }}?v={{ @filemtime(public_path('assets/js/pos-cashier.js')) }}"></script>
@endpush
