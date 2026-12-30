<?php

namespace App\Http\Middleware;

use App\Support\Security\Turnstile;
use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Anti-spam untuk form publik (login, registrasi, lupa password, kontak).
 *
 * Tiga lapis, dari yang paling murah:
 * 1. Honeypot: field tersembunyi yang hanya diisi bot.
 * 2. Time-trap: stempel waktu terenkripsi; form yang terkirim < N detik
 *    setelah dibuka, atau sudah terlalu lama, ditolak.
 * 3. Cloudflare Turnstile, hanya bila diaktifkan lewat .env.
 *
 * Pesan error sengaja umum agar bot tidak tahu lapis mana yang menolak.
 * Pasang komponen <x-honeypot /> di dalam form yang memakai middleware ini.
 */
class ProtectAgainstSpam
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $config = config('security.spam');

        if (filled($request->input($config['honeypot_field']))) {
            return $this->reject($request, 'honeypot');
        }

        if (! $this->passesTimeTrap((string) $request->input($config['timestamp_field']), $config)) {
            return $this->reject($request, 'time-trap');
        }

        if (Turnstile::enabled() && ! Turnstile::verify((string) $request->input('cf-turnstile-response'), $request->ip())) {
            return $this->reject($request, 'turnstile');
        }

        return $next($request);
    }

    /** @param  array{min_seconds:int, max_minutes:int}  $config */
    private function passesTimeTrap(string $token, array $config): bool
    {
        if ($token === '') {
            return false;
        }

        try {
            $startedMs = (int) Crypt::decryptString($token);
        } catch (DecryptException) {
            return false;
        }

        // Milidetik, bukan detik: pembulatan detik bisa meloloskan kiriman
        // yang sebenarnya baru ~1 detik setelah form dibuka.
        $elapsedMs = now()->getTimestampMs() - $startedMs;

        return $elapsedMs >= $config['min_seconds'] * 1000 && $elapsedMs <= $config['max_minutes'] * 60_000;
    }

    private function reject(Request $request, string $layer): Response
    {
        Log::channel('security')->info('Form spam ditolak', [
            'layer' => $layer,
            'route' => $request->route()?->getName(),
            'ip' => $request->ip(),
        ]);

        throw ValidationException::withMessages([
            'form' => 'Form gagal dikirim. Muat ulang halaman, tunggu sebentar, lalu coba lagi.',
        ]);
    }
}
