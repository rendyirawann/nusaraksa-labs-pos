@extends('errors.layout')

@section('title', 'Sedang dalam pemeliharaan')
@section('code', '503')
@section('heading', 'Sedang dalam pemeliharaan')
@section('message', 'Kami sedang memperbarui sistem. Silakan kembali beberapa saat lagi.')
@section('action')
    <a href="{{ url()->current() }}" class="btn btn-primary">Muat ulang</a>
@endsection
