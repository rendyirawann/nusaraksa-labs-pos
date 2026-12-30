<?php

namespace Tests\Feature\Pos;

use App\Models\Plan;
use App\Models\User;

class StaffModuleTest extends ModuleTestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rina Kasir',
            'email' => 'rina@example.com',
            'username' => 'rina',
            'no_wa' => '081299990000',
            'role' => 'kasir',
            'password' => 'rahasia123',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_owner_lists_and_creates_staff(): void
    {
        $owner = $this->account('owner');

        $this->actingAs($owner)->get(route('pos.staff.index'))->assertOk()->assertSee('Staf toko');

        $this->actingAs($owner)
            ->getJson(route('pos.staff.data', ['draw' => 1, 'start' => 0, 'length' => 25]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 4);

        $this->actingAs($owner)
            ->postJson(route('pos.staff.store'), $this->payload())
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $user = User::where('email', 'rina@example.com')->firstOrFail();
        $this->assertSame($this->tenant->id, (int) $user->tenant_id);
        $this->assertTrue($user->hasRole('kasir'));
    }

    public function test_owner_role_cannot_be_assigned(): void
    {
        $this->actingAs($this->account('owner'))
            ->postJson(route('pos.staff.store'), $this->payload(['role' => 'owner']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('role');

        $this->actingAs($this->account('owner'))
            ->postJson(route('pos.staff.store'), $this->payload(['role' => 'Superadmin']))
            ->assertStatus(422);
    }

    public function test_plan_user_limit_is_enforced(): void
    {
        Plan::where('code', 'business')->update(['max_users' => 4]);

        $this->actingAs($this->account('owner'))
            ->postJson(route('pos.staff.store'), $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('quota');

        // Akun nonaktif tidak dihitung.
        $this->actingAs($this->account('owner'))
            ->postJson(route('pos.staff.store'), $this->payload(['is_active' => '0']))
            ->assertOk();
    }

    public function test_owner_cannot_edit_staff_of_another_tenant(): void
    {
        $other = $this->otherTenant();
        $kasirA = $this->account('kasir');

        $this->actingAs($this->ownerOf($other))
            ->putJson(route('pos.staff.update', $kasirA), $this->payload(['email' => $kasirA->email, 'username' => $kasirA->username]))
            ->assertNotFound();

        $this->actingAs($this->ownerOf($other))
            ->deleteJson(route('pos.staff.destroy', $kasirA))
            ->assertNotFound();

        $this->actingAs($this->ownerOf($other))
            ->getJson(route('pos.staff.data', ['draw' => 1, 'start' => 0, 'length' => 25]))
            ->assertJsonPath('recordsTotal', 1);
    }

    public function test_owner_account_keeps_role_and_cannot_be_deleted(): void
    {
        $owner = $this->account('owner');

        $this->actingAs($owner)
            ->putJson(route('pos.staff.update', $owner), [
                'name' => 'Raka P.', 'email' => $owner->email, 'username' => $owner->username,
                'role' => 'kasir', 'is_active' => '0',
            ])
            ->assertOk();

        $owner->refresh();
        $this->assertTrue($owner->isOwner());
        $this->assertFalse($owner->hasRole('kasir'));
        $this->assertTrue($owner->is_active);
        $this->assertSame('Raka P.', $owner->name);

        $this->actingAs($owner)->deleteJson(route('pos.staff.destroy', $owner))->assertStatus(422);
    }

    public function test_delete_hard_deletes_without_history_and_deactivates_with_history(): void
    {
        $owner = $this->account('owner');
        $kitchen = $this->account('kitchen');
        $kasir = $this->account('kasir');
        $this->makeOrder(cashier: $kasir);

        $this->actingAs($owner)->deleteJson(route('pos.staff.destroy', $kitchen))->assertOk();
        $this->assertNull(User::find($kitchen->id));

        $this->actingAs($owner)->deleteJson(route('pos.staff.destroy', $kasir))
            ->assertOk()
            ->assertJsonPath('status', 'success');
        $this->assertFalse(User::find($kasir->id)->is_active);
    }

    public function test_admin_cannot_manage_staff(): void
    {
        $this->actingAs($this->account('admin'))->get(route('pos.staff.index'))->assertForbidden();
    }
}
