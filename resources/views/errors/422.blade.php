@extends('errors.layout')

@section('title', 'Data belum valid')
@section('code', '422')
@section('heading', 'Data belum valid')
@section('message')
    @php($custom = isset($exception) ? trim((string) $exception->getMessage()) : '')
    {{ $custom !== '' && ! in_array($custom, ['This action is unauthorized.', 'Unauthorized.', 'Forbidden', 'Bad Request', 'User does not have the right permissions.', 'User does not have the right roles.'], true) ? $custom : 'Beberapa isian belum sesuai. Kembali ke halaman sebelumnya dan periksa isian yang ditandai.' }}
@endsection
