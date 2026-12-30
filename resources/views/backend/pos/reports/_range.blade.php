{{-- Pilihan rentang tanggal laporan: $route, $from, $to, $quick, $csvRoute --}}
<div class="card pm-card mb-6 pm-no-print">
    <div class="card-body py-4 d-flex flex-column flex-xl-row gap-4 align-items-xl-end justify-content-between">
        <div>
            <div class="text-muted fs-7 mb-2">Rentang cepat</div>
            <nav class="pm-segment" aria-label="Rentang cepat">
                @foreach ($quick as $range)
                    @php($active = $range['from'] === $from && $range['to'] === $to)
                    <a href="{{ route($route, ['date_from' => $range['from'], 'date_to' => $range['to']]) }}" class="{{ $active ? 'active' : '' }}" @if ($active) aria-current="true" @endif>{{ $range['label'] }}</a>
                @endforeach
            </nav>
        </div>
        <form method="GET" action="{{ route($route) }}" class="d-flex flex-column flex-sm-row gap-3 align-items-sm-end">
            <div>
                <label class="form-label fs-7 text-muted mb-1" for="date_from">Dari</label>
                <input type="date" class="form-control" id="date_from" name="date_from" value="{{ $from }}" max="{{ today()->toDateString() }}">
            </div>
            <div>
                <label class="form-label fs-7 text-muted mb-1" for="date_to">Sampai</label>
                <input type="date" class="form-control" id="date_to" name="date_to" value="{{ $to }}">
            </div>
            <button type="submit" class="btn btn-primary"><i class="ki-outline ki-filter fs-4"></i>Terapkan</button>
            <div class="btn-group">
                <a href="{{ route($csvRoute, ['date_from' => $from, 'date_to' => $to]) }}" class="btn btn-light"><i class="ki-outline ki-file-down fs-4"></i>CSV</a>
                <button type="button" class="btn btn-light" onclick="window.print()"><i class="ki-outline ki-printer fs-4"></i>Cetak</button>
            </div>
        </form>
    </div>
</div>

<div class="pm-print-only mb-5">
    <h2 class="mb-1">{{ $tenant?->name }}</h2>
    <div>Periode {{ \Illuminate\Support\Carbon::parse($from)->translatedFormat('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($to)->translatedFormat('d M Y') }}</div>
</div>
