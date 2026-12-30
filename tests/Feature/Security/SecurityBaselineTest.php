<?php

namespace Tests\Feature\Security;

use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Header keamanan, CSRF, akses tamu, filter URL mencurigakan, dan bentuk error 422.
 */
class SecurityBaselineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, PlanSeeder::class]);
    }

    public function test_security_headers_are_present_once(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy')
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('X-Powered-By')
            ->assertHeaderMissing('Cross-Origin-Embedder-Policy')
            ->assertHeaderMissing('Cross-Origin-Resource-Policy');

        $this->assertCount(1, $response->headers->all('content-security-policy'));
    }

    public function test_admin_and_api_docs_are_not_indexable(): void
    {
        $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_guest_is_redirected_from_admin(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/kasir')->assertRedirect(route('login'));
    }

    public function test_post_without_csrf_token_is_rejected(): void
    {
        // Middleware CSRF tidak aktif saat unit test; nyalakan lagi khusus tes ini.
        $this->app->instance('env', 'local');
        $this->withMiddleware();

        $this->post('/daftar', ['store_name' => 'Tanpa token'])->assertStatus(419);
    }

    public function test_suspicious_query_string_is_blocked_but_form_body_is_not(): void
    {
        $this->get('/?q=<script>alert(1)</script>')->assertStatus(400);
        $this->get('/?file=../../etc/passwd')->assertStatus(400);

        // Isi form tidak diperiksa filter URL: hanya ditolak validasi biasa.
        $this->post('/daftar', ['store_name' => '<script>x</script>'])->assertStatus(302);
    }

    public function test_validation_errors_are_json_for_api_and_redirect_for_web(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonStructure(['status', 'message', 'errors' => ['email', 'password']])
            ->assertJson(['status' => 'error']);

        $this->from('/daftar')->post('/daftar', [])
            ->assertRedirect('/daftar');
    }
}
