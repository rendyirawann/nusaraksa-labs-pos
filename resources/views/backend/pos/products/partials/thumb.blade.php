{{-- Foto kecil produk di tabel; tanpa foto tampil inisial berwarna. --}}
@php($tones = ['primary', 'success', 'warning', 'info', 'danger'])
<div class="symbol symbol-45px">
    @if ($product->image_url)
        <img src="{{ $product->image_url }}" alt="" loading="lazy" class="object-fit-cover">
    @else
        @php($tone = $tones[$product->id % count($tones)])
        <span class="symbol-label bg-light-{{ $tone }} text-{{ $tone }} fw-bold fs-5">{{ mb_strtoupper(mb_substr($product->name, 0, 1)) }}</span>
    @endif
</div>
