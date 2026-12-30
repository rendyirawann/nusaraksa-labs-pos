{{-- Saklar tampil di kasir. Tanpa izin kelola, hanya badge. --}}
@if ($canManage)
    <label class="form-check form-switch form-check-custom form-check-solid">
        <input class="form-check-input h-20px w-35px" type="checkbox" data-product-toggle
            data-url="{{ route('pos.products.toggle', $product) }}" @checked($product->is_available)
            aria-label="Tampilkan {{ $product->name }} di kasir">
    </label>
@else
    @include('backend.pos.partials.status-badge', ['active' => $product->is_available, 'on' => 'Tersedia', 'off' => 'Disembunyikan'])
@endif
