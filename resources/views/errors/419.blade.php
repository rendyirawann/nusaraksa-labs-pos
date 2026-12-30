@extends('errors.layout')

@section('title', 'Sesi kedaluwarsa')
@section('code', '419')
@section('heading', 'Sesi kedaluwarsa')
@section('message', 'Halaman ini terbuka terlalu lama sehingga sesinya berakhir. Muat ulang halaman lalu kirim lagi.')
@section('action')
    {{-- Kembali ke halaman form (GET) agar token CSRF baru dimuat; jangan kirim ulang POST. --}}
    <a href="{{ url()->previous() }}" class="btn btn-primary">Muat ulang formulir</a>
@endsection
