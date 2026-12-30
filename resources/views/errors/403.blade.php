@extends('errors.layout')

@section('title', 'Akses ditolak')
@section('code', '403')
@section('heading', 'Akses ditolak')
@section('message')
    @php($custom = isset($exception) ? trim((string) $exception->getMessage()) : '')
    {{ $custom !== '' && ! in_array($custom, ['This action is unauthorized.', 'Unauthorized.', 'Forbidden', 'Bad Request', 'User does not have the right permissions.', 'User does not have the right roles.'], true) ? $custom : 'Akun Anda tidak memiliki izin untuk membuka halaman atau menjalankan tindakan ini.' }}
@endsection
