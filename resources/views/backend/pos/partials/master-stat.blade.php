{{-- Kartu ringkasan berikon untuk halaman master data: $label, $value, $icon, $tone (primary|success|warning|danger|info), $hint?, $attr? --}}
@php($tone = $tone ?? 'primary')
<div class="pos-stat d-flex align-items-center gap-4">
    <div class="symbol symbol-45px flex-shrink-0">
        <span class="symbol-label bg-light-{{ $tone }}">
            <i class="ki-outline {{ $icon }} fs-2 text-{{ $tone }}"></i>
        </span>
    </div>
    <div class="min-w-0">
        <div class="pos-stat__label text-truncate">{{ $label }}</div>
        <div class="pos-stat__value text-truncate" {!! $attr ?? '' !!}>{{ $value }}</div>
        @isset($hint)<div class="pos-stat__hint text-truncate">{{ $hint }}</div>@endisset
    </div>
</div>
