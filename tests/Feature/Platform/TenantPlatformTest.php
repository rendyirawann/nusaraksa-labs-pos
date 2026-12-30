<?php

namespace Tests\Feature\Platform;

use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Tests\Feature\Pos\ModuleTestCase;

class TenantPlatformTest extends ModuleTestCase
{
    public function test_store_staff_get_403_on_platform_routes(): void
    {
        foreach (['owner', 'admin', 'kasir'] as $role) {
            $user = $this->account($role);
            $this->actingAs($user)->get(route('platform.tenants.index'))->assertForbidden();
            $this->actingAs($user)->get(route('platform.plans.index'))->assertForbidden();
            $this->actingAs($user)->get(route('platform.subscriptions.index'))->assertForbidden();
            $this->actingAs($user)->post(route('platform.tenants.operate', $this->tenant))->assertForbidden();
        }
    }

    public function test_superadmin_lists_and_views_tenants(): void
    {
        $this->makeOrder();
        $admin = $this->superadmin();

        $this->actingAs($admin)->get(route('platform.tenants.index'))->assertOk()->assertSee('Toko pelanggan');

        $this->actingAs($admin)
            ->getJson(route('platform.tenants.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('data.0.users_count', 4)
            ->assertJsonPath('data.0.orders_today_fmt', '1');

        $this->actingAs($admin)->get(route('platform.tenants.show', $this->tenant))
            ->assertOk()
            ->assertSee('Kedai Senja')
            ->assertSee('Rp44.000')
            ->assertSee('Operasikan toko');
    }

    public function test_superadmin_registers_tenant_with_owner(): void
    {
        $this->actingAs($this->superadmin())
            ->postJson(route('platform.tenants.store'), [
                'name' => 'Bakmi Pak Tono',
                'business_type' => 'restaurant',
                'city' => 'Solo',
                'plan_id' => Plan::where('code', 'basic')->value('id'),
                'owner_name' => 'Tono',
                'owner_email' => 'tono@example.com',
                'owner_password' => 'rahasia123',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $tenant = Tenant::where('name', 'Bakmi Pak Tono')->firstOrFail();
        $this->assertSame(TenantStatus::Trial, $tenant->status);
        $owner = User::where('email', 'tono@example.com')->firstOrFail();
        $this->assertSame($tenant->id, (int) $owner->tenant_id);
        $this->assertTrue($owner->isOwner());
    }

    public function test_operate_and_leave_store(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->post(route('platform.tenants.operate', $this->tenant))
            ->assertRedirect(route('pos.cashier'))
            ->assertSessionHas('pos_tenant_id', $this->tenant->id);

        $this->makeOrder();
        $this->actingAs($admin)->withSession(['pos_tenant_id' => $this->tenant->id])
            ->get(route('pos.orders.index'))
            ->assertOk()
            ->assertSee('Anda sedang mengoperasikan');

        $this->actingAs($admin)->withSession(['pos_tenant_id' => $this->tenant->id])
            ->post(route('platform.tenants.leave'))
            ->assertRedirect(route('platform.tenants.index'))
            ->assertSessionMissing('pos_tenant_id');
    }

    public function test_activate_status_and_update(): void
    {
        $admin = $this->superadmin();
        $basic = Plan::where('code', 'basic')->firstOrFail();
        $this->tenant->forceFill(['status' => TenantStatus::Expired, 'subscription_ends_at' => now()->subDays(2)])->save();

        $this->actingAs($admin)
            ->postJson(route('platform.tenants.activate', $this->tenant), ['plan_id' => $basic->id, 'months' => 3])
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $tenant = $this->tenant->fresh();
        $this->assertSame(TenantStatus::Active, $tenant->status);
        $this->assertSame($basic->id, $tenant->plan_id);
        $this->assertTrue($tenant->subscription_ends_at->greaterThan(now()->addMonths(2)));
        $this->assertSame(SubscriptionStatus::Active, Subscription::where('tenant_id', $tenant->id)->first()->status);

        $this->actingAs($admin)->postJson(route('platform.tenants.status', $tenant), ['action' => 'suspend'])->assertOk();
        $this->assertSame(TenantStatus::Suspended, $tenant->fresh()->status);

        $this->actingAs($admin)->postJson(route('platform.tenants.status', $tenant), ['action' => 'reactivate'])->assertOk();
        $this->assertSame(TenantStatus::Active, $tenant->fresh()->status);

        $this->actingAs($admin)
            ->putJson(route('platform.tenants.update', $tenant), ['name' => 'Kedai Senja Pusat', 'business_type' => 'cafe', 'city' => 'Bandung'])
            ->assertOk();
        $this->assertSame('Kedai Senja Pusat', $tenant->fresh()->name);
    }

    public function test_destroy_requires_matching_code(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)
            ->deleteJson(route('platform.tenants.destroy', $this->tenant), ['confirm_code' => 'SALAH'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('confirm_code');

        $this->actingAs($admin)
            ->deleteJson(route('platform.tenants.destroy', $this->tenant), ['confirm_code' => strtolower($this->tenant->code)])
            ->assertOk()
            ->assertJsonPath('redirect', route('platform.tenants.index'));

        $this->assertSoftDeleted($this->tenant);
    }

    public function test_expire_command_marks_overdue_tenants(): void
    {
        $this->tenant->forceFill(['status' => TenantStatus::Active, 'subscription_ends_at' => now()->subMinute()])->save();

        $this->artisan('subscriptions:expire')->assertSuccessful();

        $this->assertSame(TenantStatus::Expired, $this->tenant->fresh()->status);
    }
}
