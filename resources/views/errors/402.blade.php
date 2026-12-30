@extends('errors.layout')

@section('title', 'Masa aktif toko berakhir')
@section('code', '402')
@section('heading', 'Masa aktif toko sudah berakhir')
@section('message', 'Data toko Anda tetap aman. Perpanjang langganan dari menu Langganan agar kasir, dapur, dan laporan bisa dipakai lagi.')
@section('action')
    <a href="{{ \Illuminate\Support\Facades\Route::has('pos.billing.index') ? route('pos.billing.index') : url('/') }}" class="btn btn-primary">Buka langganan</a>
@endsection
