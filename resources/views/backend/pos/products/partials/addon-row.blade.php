{{-- Satu baris add-on di form produk. $i = indeks baris, $addon = ProductAddon|null. --}}
<div class="rounded border border-gray-300 p-3" data-addon-row>
    @if ($addon)<input type="hidden" name="addons[{{ $i }}][id]" value="{{ $addon->id }}">@endif
    <div class="row g-3 align-items-center">
        <div class="col-12 col-sm-6">
            <input type="text" class="form-control form-control-sm" name="addons[{{ $i }}][name]" maxlength="80"
                value="{{ $addon?->name }}" placeholder="Nama add-on, mis. Extra shot" aria-label="Nama add-on">
        </div>
        <div class="col-7 col-sm-3">
            <div class="input-group input-group-sm">
                <span class="input-group-text">Rp</span>
                <input type="text" inputmode="numeric" class="form-control" name="addons[{{ $i }}][price]" data-money
                    value="{{ $addon ? number_format($addon->price, 0, ',', '.') : '' }}" placeholder="0" aria-label="Harga add-on">
            </div>
        </div>
        <div class="col-5 col-sm-3 d-flex align-items-center justify-content-end gap-3">
            <input type="hidden" name="addons[{{ $i }}][is_active]" value="0">
            <label class="form-check form-switch form-check-custom form-check-solid form-check-sm" title="Aktif">
                <input class="form-check-input h-20px w-35px" type="checkbox" name="addons[{{ $i }}][is_active]" value="1" @checked($addon?->is_active ?? true) aria-label="Add-on aktif">
                <span class="form-check-label fs-7 d-none d-md-inline">Aktif</span>
            </label>
            <button type="button" class="btn btn-icon btn-sm btn-light btn-active-light-danger" data-remove-row aria-label="Hapus add-on" title="Hapus">
                <i class="ki-outline ki-trash fs-5"></i>
            </button>
        </div>
    </div>
</div>
