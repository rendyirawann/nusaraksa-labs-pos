<?php

namespace Tests\Feature\Pos;

use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleAccountSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Dasar tes modul master data POS: toko demo + akun tiap peran,
 * dan helper untuk membuat toko kedua (uji isolasi tenant).
 */
abstract class MasterDataTestCase extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected User $owner;

    protected User $admin;

    protected User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, PlanSeeder::class, RoleAccountSeeder::class]);

        $this->tenant = Tenant::where('code', RoleAccountSeeder::TENANT_CODE)->firstOrFail();
        $this->owner = User::where('email', 'owner@gmail.com')->firstOrFail();
        $this->admin = User::where('email', 'admin@gmail.com')->firstOrFail();
        $this->kasir = User::where('email', 'kasir@gmail.com')->firstOrFail();
    }

    /** Login sebagai user tertentu dan lepas konteks toko dari request sebelumnya. */
    protected function signIn(User $user): static
    {
        app(TenantContext::class)->forget();
        // Sesi lama (hash sandi user sebelumnya) akan memaksa logout bila tidak dibersihkan.
        $this->flushSession();

        return $this->actingAs($user);
    }

    /** Toko kedua beserta pemiliknya. */
    protected function otherOwner(): User
    {
        $tenant = Tenant::create([
            'code' => 'LAIN' . Str::upper(Str::random(4)),
            'name' => 'Toko Lain',
            'plan_id' => Plan::where('code', 'business')->value('id'),
            'status' => TenantStatus::Active,
            'subscription_ends_at' => now()->addYear(),
        ]);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'username' => 'lain' . Str::lower(Str::random(6)),
        ]);
        $user->assignRole('owner');

        return $user;
    }

    /** Atribut tenant_id toko demo, untuk membuat data langsung di tes. */
    protected function owned(array $attributes = []): array
    {
        return $attributes + ['tenant_id' => $this->tenant->id];
    }
}
