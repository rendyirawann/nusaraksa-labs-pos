@extends('backend.layout.app')

@section('title', 'Layar dapur')

@push('stylesheets')
    <link href="{{ asset('assets/css/pos-kitchen.css') }}?v={{ @filemtime(public_path('assets/css/pos-kitchen.css')) }}" rel="stylesheet" type="text/css" />
@endpush

@section('content')
    @php
        $kdsConfig = [
            'data' => route('pos.kitchen.data'),
            'item' => route('pos.kitchen.item', ['item' => '__ID__']),
            'order' => route('pos.kitchen.order', ['order' => '__ID__']),
        ];
    @endphp
    <div class="kds" id="kds" data-config='@json($kdsConfig)'>
        <div class="kds__top">
            <div class="min-w-0">
                <h1 class="fs-2 fw-semibold text-gray-900 mb-0">Layar dapur</h1>
                <span class="text-muted fs-7" data-kds-sync aria-live="polite">Memuat pesanan…</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <label class="form-check form-switch form-check-custom form-check-solid">
                    <input class="form-check-input" type="checkbox" data-kds-sound>
                    <span class="form-check-label">Bunyi</span>
                </label>
                <button type="button" class="btn btn-sm btn-light" data-kds-fullscreen aria-label="Layar penuh"><i class="ki-outline ki-maximize fs-4"></i></button>
            </div>
        </div>

        <div class="kds__tabs d-xl-none" role="tablist" aria-label="Kolom">
            <button type="button" role="tab" data-kds-tab="pending" aria-selected="true">Baru <span data-count="pending">0</span></button>
            <button type="button" role="tab" data-kds-tab="preparing" aria-selected="false">Dimasak <span data-count="preparing">0</span></button>
            <button type="button" role="tab" data-kds-tab="ready" aria-selected="false">Siap <span data-count="ready">0</span></button>
        </div>

        <div class="kds__board" data-active="pending">
            <section class="kds__col" data-col="pending" aria-labelledby="kds-h-pending">
                <h2 class="kds__col-title" id="kds-h-pending">Baru <span data-count="pending">0</span></h2>
                <div class="kds__list" data-list="pending"></div>
            </section>
            <section class="kds__col" data-col="preparing" aria-labelledby="kds-h-preparing">
                <h2 class="kds__col-title" id="kds-h-preparing">Dimasak <span data-count="preparing">0</span></h2>
                <div class="kds__list" data-list="preparing"></div>
            </section>
            <section class="kds__col" data-col="ready" aria-labelledby="kds-h-ready">
                <h2 class="kds__col-title" id="kds-h-ready">Siap diantar <span data-count="ready">0</span></h2>
                <div class="kds__list" data-list="ready"></div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/pos-kitchen.js') }}?v={{ @filemtime(public_path('assets/js/pos-kitchen.js')) }}"></script>
@endpush
