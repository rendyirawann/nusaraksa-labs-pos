<?php

namespace Tests\Feature\Pos;

use App\Enums\SubscriptionStatus;
use App\Enums\TenantStatus;
use App\Models\Plan;
use App\Models\Subscription;

class BillingModuleTest extends ModuleTestCase
{
    public function test_owner_requests_a_subscription_once(): void
    {
        $owner = $this->account('owner');
        $basic = Plan::where('code', 'basic')->firstOrFail();

        $this->actingAs($owner)->get(route('pos.billing.index'))
            ->assertOk()
            ->assertSee('Pilihan paket')
            ->assertSee('Hubungi kami');

        $this->actingAs($owner)
            ->post(route('pos.billing.store'), [
                'plan_id' => $basic->id, 'period_months' => 3, 'payment_method' => 'transfer', 'payment_reference' => 'BCA 123',
            ])
            ->assertRedirect(route('pos.billing.index'))
            ->assertSessionHas('success');

        $sub = Subscription::where('tenant_id', $this->tenant->id)->firstOrFail();
        $this->assertSame(SubscriptionStatus::Pending, $sub->status);
        $this->assertSame($basic->price_monthly * 3, $sub->amount);
        $this->assertSame($owner->id, $sub->requested_by);

        $this->actingAs($owner)
            ->post(route('pos.billing.store'), ['plan_id' => $basic->id, 'period_months' => 1, 'payment_method' => 'qris'])
            ->assertSessionHas('error');
        $this->assertSame(1, Subscription::count());
    }

    public function test_contact_only_plan_and_bad_period_are_rejected(): void
    {
        $custom = Plan::where('code', 'custom')->firstOrFail();

        $this->actingAs($this->account('owner'))
            ->post(route('pos.billing.store'), ['plan_id' => $custom->id, 'period_months' => 2, 'payment_method' => 'transfer'])
            ->assertSessionHasErrors(['plan_id', 'period_months']);
    }

    public function test_billing_is_reachable_after_expiry(): void
    {
        $this->tenant->forceFill(['status' => TenantStatus::Expired, 'subscription_ends_at' => now()->subDay()])->save();

        $this->actingAs($this->account('owner'))->get(route('pos.billing.index'))
            ->assertOk()
            ->assertSee('Masa aktif sudah berakhir');
    }

    public function test_cashier_cannot_see_billing(): void
    {
        $this->actingAs($this->account('kasir'))->get(route('pos.billing.index'))->assertForbidden();
    }
}
