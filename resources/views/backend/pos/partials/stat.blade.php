{{-- Kartu statistik berikon: $label, $value, $icon, $accent (teal|amber|blue|rose|violet|green|slate), $hint?, $id? --}}
<div class="pm-stat pm-accent-{{ $accent ?? 'teal' }}">
    <span class="pm-stat__icon" aria-hidden="true"><i class="ki-outline {{ $icon ?? 'ki-chart-simple' }}"></i></span>
    <div class="pm-stat__body">
        <div class="pm-stat__label">{{ $label }}</div>
        <div class="pm-stat__value" @isset($id) id="{{ $id }}" @endisset>{{ $value }}</div>
        @isset($hint)<div class="pm-stat__hint" @isset($hintId) id="{{ $hintId }}" @endisset>{!! $hint !!}</div>@endisset
    </div>
</div>
