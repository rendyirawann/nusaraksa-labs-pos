{{-- Tombol aksi baris tabel: ubah (buka modal) & hapus. --}}
@if ($canManage)
    <div class="d-flex justify-content-end gap-1">
        @isset($extra){!! $extra !!}@endisset
        @isset($editUrl)
            <button type="button" class="btn btn-icon btn-sm btn-light btn-active-light-primary"
                data-crud-edit='@json($row)' data-url="{{ $editUrl }}" aria-label="Ubah {{ $name }}" title="Ubah">
                <i class="ki-outline ki-pencil fs-5"></i>
            </button>
        @endisset
        @isset($deleteUrl)
            <button type="button" class="btn btn-icon btn-sm btn-light btn-active-light-danger"
                data-crud-delete data-url="{{ $deleteUrl }}" data-name="{{ $name }}" aria-label="Hapus {{ $name }}" title="Hapus">
                <i class="ki-outline ki-trash fs-5"></i>
            </button>
        @endisset
    </div>
@endif
