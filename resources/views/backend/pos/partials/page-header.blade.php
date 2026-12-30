{{-- Judul halaman modul: $title, $subtitle?, slot tombol lewat $actions (HTML). --}}
<div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-5">
    <div class="min-w-0">
        <h1 class="fs-2 fw-semibold text-gray-900 mb-1">{{ $title }}</h1>
        @isset($subtitle)<p class="text-muted fs-6 mb-0">{{ $subtitle }}</p>@endisset
    </div>
    @isset($actions)<div class="d-flex flex-wrap gap-2">{!! $actions !!}</div>@endisset
</div>
