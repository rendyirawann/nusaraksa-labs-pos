<?php

namespace App\Support\Security;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Verifikasi Cloudflare Turnstile. Nonaktif bila key belum diisi.
 */
class Turnstile
{
    public static function enabled(): bool
    {
        return (bool) config('security.turnstile.enabled')
            && filled(config('security.turnstile.site_key'))
            && filled(config('security.turnstile.secret_key'));
    }

    public static function verify(string $token, ?string $ip = null): bool
    {
        if ($token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('security.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]);

            return (bool) $response->json('success', false);
        } catch (\Throwable $e) {
            // Jangan kunci pengguna asli saat Cloudflare tidak terjangkau.
            Log::channel('security')->warning('Turnstile tidak dapat diverifikasi', ['error' => $e->getMessage()]);

            return true;
        }
    }
}
