@extends('errors.layout')

@section('title', 'Permintaan tidak valid')
@section('code', '400')
@section('heading', 'Permintaan tidak valid')
@section('message')
    @php($custom = isset($exception) ? trim((string) $exception->getMessage()) : '')
    {{ $custom !== '' && ! in_array($custom, ['This action is unauthorized.', 'Unauthorized.', 'Forbidden', 'Bad Request', 'User does not have the right permissions.', 'User does not have the right roles.'], true) ? $custom : 'Permintaan tidak bisa diproses karena formatnya tidak sesuai.' }}
@endsection
