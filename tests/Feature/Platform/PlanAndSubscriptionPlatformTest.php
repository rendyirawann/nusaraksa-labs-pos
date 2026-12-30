<?php

namespace Tests\Feature\Platform;

use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\Subscription;
use Tests\Feature\Pos\ModuleTestCase;

class PlanAndSubscriptionPlatformTest extends ModuleTestCase
{
    public function test_plan_crud(): void
    {
        $admin = $this->superadmin();

        $this->actingAs($admin)->get(route('platform.plans.index'))->assertOk()->assertSee('Paket langganan');
        $this->actingAs($admin)
            ->getJson(route('platform.plans.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 3);

        $this->actingAs($admin)
            ->postJson(route('platform.plans.store'), [
                'code' => 'Starter Plus',
                'name' => 'Starter',
                'price_monthly' => '99.000',
                'max_users' => 2,
                'max_products' => 50,
                'modules' => ['kasir', 'data_master'],
                'features_text' => "2 akun staf\n\nKasir web",
                'is_active' => '1',
                'is_featured' => '0',
                'is_contact_only' => '0',
                'sort_order' => 5,
            ])
            ->assertOk();

        $plan = Plan::where('code', 'starter_plus')->firstOrFail();
        $this->assertSame(99000, $plan->price_monthly);
        $this->assertSame(['2 akun staf', 'Kasir web'], $plan->features);
        $this->assertSame(['kasir', 'data_master'], $plan->modules);

        $this->actingAs($admin)
            ->putJson(route('platform.plans.update', $plan), [
                'code' => 'starter_plus', 'name' => 'Starter baru', 'price_monthly' => '109000',
                'modules' => ['kasir', 'nonexistent'], 'sort_order' => 5,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('modules.1');

        $this->actingAs($admin)
            ->putJson(route('platform.plans.update', $plan), [
                'code' => 'starter_plus', 'name' => 'Starter baru', 'price_monthly' => '109000',
                'modules' => ['kasir'], 'sort_order' => 5, 'is_active' => '0',
            ])
            ->assertOk();
        $this->assertFalse($plan->fresh()->is_active);

        $this->actingAs($admin)->deleteJson(route('platform.plans.destroy', $plan))->assertOk();
        $this->assertNull(Plan::find($plan->id));
    }

    public function test_plan_in_use_cannot_be_deleted(): void
    {
        $business = Plan::where('code', 'business')->firstOrFail();

        $this->actingAs($this->superadmin())
            ->deleteJson(route('platform.plans.destroy', $business))
            ->assertStatus(422);

        $this->assertNotNull($business->fresh());
    }

    public function test_superadmin_approves_pending_request(): void
    {
        $basic = Plan::where('code', 'basic')->firstOrFail();
        $this->tenant->forceFill(['status' => TenantStatus::Expired, 'subscription_ends_at' => now()->subDay()])->save();

        $this->actingAs($this->account('owner'))
            ->post(route('pos.billing.store'), ['plan_id' => $basic->id, 'period_months' => 6, 'payment_method' => 'qris'])
            ->assertSessionHas('success');
        $sub = Subscription::firstOrFail();

        $admin = $this->superadmin();
        $this->actingAs($admin)->get(route('platform.subscriptions.index'))->assertOk()->assertSee('Pengajuan langganan');
        $this->actingAs($admin)
            ->getJson(route('platform.subscriptions.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'status' => 'pending']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1);

        $this->actingAs($admin)->postJson(route('platform.subscriptions.approve', $sub))->assertOk();

        $sub->refresh();
        $tenant = $this->tenant->fresh();
        $this->assertSame(SubscriptionStatus::Active, $sub->status);
        $this->assertSame($admin->id, $sub->approved_by);
        $this->assertSame(TenantStatus::Active, $tenant->status);
        $this->assertSame($basic->id, $tenant->plan_id);
        $this->assertTrue($tenant->hasAccess());

        // Tidak bisa diproses dua kali.
        $this->actingAs($admin)->postJson(route('platform.subscriptions.approve', $sub))->assertStatus(422);
    }

    public function test_superadmin_rejects_with_reason(): void
    {
        $sub = Subscription::create([
            'tenant_id' => $this->tenant->id,
            'plan_id' => Plan::where('code', 'basic')->value('id'),
            'period_months' => 1,
            'amount' => 149000,
            'status' => SubscriptionStatus::Pending,
        ]);

        $this->actingAs($this->superadmin())
            ->postJson(route('platform.subscriptions.reject', $sub), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('reason');

        $this->actingAs($this->superadmin())
            ->postJson(route('platform.subscriptions.reject', $sub), ['reason' => 'Transfer belum masuk'])
            ->assertOk();

        $sub->refresh();
        $this->assertSame(SubscriptionStatus::Rejected, $sub->status);
        $this->assertStringContainsString('Transfer belum masuk', $sub->notes);
    }
}
