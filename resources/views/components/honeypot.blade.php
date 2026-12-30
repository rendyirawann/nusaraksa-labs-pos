{{-- Anti-spam: honeypot + time-trap (+ Turnstile bila aktif). Pasang di dalam <form>. --}}
@props(['errorClass' => 'text-danger fs-7 mt-2'])
@php
    $spam = config('security.spam');
@endphp
<div aria-hidden="true" style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden">
    <label for="{{ $spam['honeypot_field'] }}">Jangan isi kolom ini</label>
    <input type="text" id="{{ $spam['honeypot_field'] }}" name="{{ $spam['honeypot_field'] }}" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="{{ $spam['timestamp_field'] }}" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) now()->getTimestampMs()) }}">
@if (\App\Support\Security\Turnstile::enabled())
    <div class="cf-turnstile my-3" data-sitekey="{{ config('security.turnstile.site_key') }}" data-theme="light"></div>
    @once
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endonce
@endif
@error('form')
    <div class="{{ $errorClass }}" role="alert">{{ $message }}</div>
@enderror
