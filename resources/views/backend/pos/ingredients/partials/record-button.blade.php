{{-- Tombol "Catat stok" di baris bahan: membuka modal mutasi dengan bahan terpilih. --}}
<button type="button" class="btn btn-sm btn-light-primary text-nowrap px-3" data-stock-open
    data-ingredient-id="{{ $ingredient->id }}" data-name="{{ $ingredient->name }}" data-unit="{{ $ingredient->unit }}" data-stock="{{ (float) $ingredient->stock }}"
    aria-label="Catat stok {{ $ingredient->name }}" title="Catat stok">
    <i class="ki-outline ki-arrow-up-down fs-5"></i><span class="d-none d-sm-inline ms-1">Catat stok</span>
</button>
