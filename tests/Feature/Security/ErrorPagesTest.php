<?php

namespace Tests\Feature\Security;

use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Halaman error mandiri: berbahasa Indonesia, tanpa database, dan JSON untuk API.
 */
class ErrorPagesTest extends TestCase
{
    /** @return array<string, array{int, string}> */
    public static function codes(): array
    {
        return [
            '400' => [400, 'Permintaan tidak valid'],
            '402' => [402, 'Masa aktif toko sudah berakhir'],
            '403' => [403, 'Akses ditolak'],
            '404' => [404, 'Halaman tidak ditemukan'],
            '405' => [405, 'Metode'],
            '419' => [419, 'Sesi'],
            '500' => [500, 'Terjadi kesalahan'],
            '503' => [503, 'pemeliharaan'],
        ];
    }

    /** @dataProvider codes */
    public function test_error_page_renders_in_indonesian(int $code, string $text): void
    {
        Route::get('/_uji-error/{code}', fn (int $code) => throw new HttpException($code))->middleware('web');

        $this->get("/_uji-error/{$code}")
            ->assertStatus($code)
            ->assertSee($text, false)
            ->assertSee('noindex, nofollow', false)
            ->assertDontSee('Whoops');
    }

    public function test_unknown_page_is_404_with_standalone_layout(): void
    {
        $this->get('/tidak-ada-halaman-ini')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan');
    }

    public function test_api_errors_use_json_envelope(): void
    {
        $this->getJson('/api/v1/tidak-ada')
            ->assertNotFound()
            ->assertJson(['status' => 'error']);

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJson(['status' => 'error', 'message' => 'Silakan login terlebih dahulu.']);
    }
}
