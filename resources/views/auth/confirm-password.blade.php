@extends('auth.app')

@section('title', 'Konfirmasi kata sandi')

@section('content')
    <div class="auth-card">
        <div class="auth-card__brand">
            <img src="{{ $brand['logo_url'] }}" alt="" width="56" height="56" />
        </div>

        <h1 class="auth-card__title">Konfirmasi kata sandi</h1>
        <p class="auth-card__subtitle">Bagian ini sensitif. Masukkan kata sandi Anda sekali lagi untuk melanjutkan.</p>

        @if ($errors->any())
            <div class="auth-alert" role="alert">
                <i class="ki-outline ki-shield-cross fs-4 mt-1" aria-hidden="true"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <div class="auth-field">
                <label class="auth-label" for="confirm-password">Kata sandi</label>
                <div class="auth-input-wrap">
                    <input type="password" name="password" id="confirm-password" class="auth-input auth-input--password"
                        autocomplete="current-password" required autofocus
                        @if ($errors->has('password')) aria-invalid="true" @endif />
                    <button type="button" class="auth-toggle" data-auth-toggle-password="confirm-password"
                        aria-label="Tampilkan kata sandi" aria-pressed="false">
                        <i class="ki-outline ki-eye fs-4" data-eye aria-hidden="true"></i>
                        <i class="ki-outline ki-eye-slash fs-4" data-eye-off style="display:none" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="auth-submit">Konfirmasi</button>
        </form>

        <p class="auth-foot">
            <a href="{{ route('dashboard') }}" class="text-decoration-none">Kembali ke dashboard</a>
        </p>
    </div>
@endsection
