@if ($active)
    <span class="badge badge-light-success">{{ $on ?? 'Aktif' }}</span>
@else
    <span class="badge badge-light">{{ $off ?? 'Nonaktif' }}</span>
@endif
