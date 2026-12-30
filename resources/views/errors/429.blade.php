@extends('errors.layout')

@section('title', 'Terlalu banyak permintaan')
@section('code', '429')
@section('heading', 'Terlalu banyak permintaan')
@section('message')
    @php($retry = (int) ($retryAfter ?? (isset($exception) && method_exists($exception, 'getHeaders') ? ($exception->getHeaders()['Retry-After'] ?? 0) : 0)))
    Anda mengirim terlalu banyak permintaan dalam waktu singkat.
    @if ($retry > 0)
        Coba lagi dalam {{ $retry }} detik.
    @else
        Tunggu sebentar lalu coba lagi.
    @endif
@endsection
