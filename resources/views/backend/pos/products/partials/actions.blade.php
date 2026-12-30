{{-- Aksi baris produk: ubah (halaman form) & hapus. --}}
<div class="d-flex justify-content-end gap-1">
    <a href="{{ route('pos.products.edit', $product) }}" class="btn btn-icon btn-sm btn-light btn-active-light-primary" aria-label="Ubah {{ $product->name }}" title="Ubah">
        <i class="ki-outline ki-pencil fs-5"></i>
    </a>
    <button type="button" class="btn btn-icon btn-sm btn-light btn-active-light-danger"
        data-product-delete data-url="{{ route('pos.products.destroy', $product) }}" data-name="{{ $product->name }}" aria-label="Hapus {{ $product->name }}" title="Hapus">
        <i class="ki-outline ki-trash fs-5"></i>
    </button>
</div>
