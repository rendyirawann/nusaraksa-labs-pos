{{-- Satu baris resep: bahan + takaran per porsi. $i, $selected (id bahan|null), $quantity. Memakai $ingredients dari form. --}}
<div class="rounded border border-gray-300 p-3" data-recipe-row>
    <div class="row g-3 align-items-start">
        <div class="col-12 col-sm-6">
            <select class="form-select form-select-sm" name="recipe[{{ $i }}][ingredient_id]" data-placeholder="Cari bahan" aria-label="Bahan">
                <option value=""></option>
                @foreach ($ingredients as $ingredient)
                    <option value="{{ $ingredient->id }}" data-unit="{{ $ingredient->unit }}" data-cost="{{ (float) $ingredient->cost_per_unit }}" @selected((string) $selected === (string) $ingredient->id)>
                        {{ $ingredient->name }}{{ $ingredient->is_active ? '' : ' (nonaktif)' }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-8 col-sm-4">
            <div class="input-group input-group-sm">
                <input type="number" class="form-control" name="recipe[{{ $i }}][quantity]" min="0" step="any" value="{{ $quantity }}"
                    placeholder="Takaran" aria-label="Takaran per porsi" data-recipe-qty>
                <span class="input-group-text" data-recipe-unit>satuan</span>
            </div>
            <div class="text-muted fs-8 mt-1 ps-1" data-recipe-cost></div>
        </div>
        <div class="col-4 col-sm-2 d-flex justify-content-end">
            <button type="button" class="btn btn-icon btn-sm btn-light btn-active-light-danger" data-remove-row aria-label="Hapus bahan" title="Hapus">
                <i class="ki-outline ki-trash fs-5"></i>
            </button>
        </div>
    </div>
</div>
