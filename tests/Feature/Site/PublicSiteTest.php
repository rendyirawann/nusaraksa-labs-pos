<?php

namespace Tests\Feature\Site;

use App\Enums\Role;
use App\Enums\TenantStatus;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

/**
 * Situs publik: landing, SEO, dan pendaftaran toko.
 */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, PlanSeeder::class]);
    }

    public function test_landing_page_renders_plans_and_structured_data(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Kasir yang tetap tenang waktu kedai lagi ramai.')
            ->assertSee('Rp149.000')
            ->assertSee('application/ld+json', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow"', false);
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee("Disallow: /\n", false);
    }

    public function test_sitemap_lists_public_pages(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('<loc>' . route('home') . '</loc>', false)
            ->assertSee('<loc>' . route('signup') . '</loc>', false);
    }

    public function test_signup_creates_trial_tenant_and_logs_owner_in(): void
    {
        $this->get('/daftar')->assertOk()->assertSee('Siapkan toko Anda');

        $response = $this->post('/daftar', $this->signupPayload());

        $response->assertRedirect(route('dashboard'));

        $tenant = Tenant::where('name', 'Warung Uji')->firstOrFail();
        $owner = User::where('email', 'pemilik@example.test')->firstOrFail();

        $this->assertSame(TenantStatus::Trial, $tenant->status);
        $this->assertSame('basic', $tenant->plan->code);
        $this->assertTrue($owner->hasRole(Role::Owner->value));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_signup_rejects_filled_honeypot(): void
    {
        $this->post('/daftar', $this->signupPayload(['website_url' => 'http://spam.test']))
            ->assertSessionHasErrors('form');

        $this->assertDatabaseMissing('users', ['email' => 'pemilik@example.test']);
    }

    public function test_signup_rejects_form_sent_too_fast(): void
    {
        $this->post('/daftar', $this->signupPayload(['_form_started' => $this->startedAt(Carbon::now())]))
            ->assertSessionHasErrors('form');

        $this->assertGuest();
    }

    public function test_signup_rejects_contact_only_plan_and_duplicate_email(): void
    {
        User::factory()->create(['email' => 'pemilik@example.test']);

        $this->post('/daftar', $this->signupPayload(['plan' => 'custom']))
            ->assertSessionHasErrors(['plan', 'email']);
    }

    /** @param  array<string, mixed>  $overrides */
    private function signupPayload(array $overrides = []): array
    {
        return array_merge([
            'website_url' => '',
            '_form_started' => $this->startedAt(Carbon::now()->subSeconds(10)),
            'store_name' => 'Warung Uji',
            'business_type' => 'restaurant',
            'city' => 'Bandung',
            'plan' => 'basic',
            'name' => 'Pemilik Uji',
            'email' => 'pemilik@example.test',
            'no_wa' => '0812 3456 7890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ], $overrides);
    }

    private function startedAt(Carbon $time): string
    {
        return Crypt::encryptString((string) $time->getTimestampMs());
    }
}
