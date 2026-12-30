<?php

namespace Tests\Feature\Pos;

use App\Enums\ShiftStatus;
use App\Models\Shift;

class ShiftModuleTest extends ModuleTestCase
{
    public function test_cashier_opens_and_closes_a_shift_with_forms(): void
    {
        $kasir = $this->account('kasir');

        $this->actingAs($kasir)->get(route('pos.shifts.index'))->assertOk()->assertSee('Buka shift sekarang');

        $this->actingAs($kasir)
            ->from(route('pos.shifts.index'))
            ->post(route('pos.shifts.open'), ['opening_cash' => 200000])
            ->assertRedirect(route('pos.shifts.index'))
            ->assertSessionHas('success');

        $shift = Shift::where('user_id', $kasir->id)->open()->firstOrFail();
        $this->makeOrder(attributes: ['shift_id' => $shift->id, 'total' => 50000]);

        $this->actingAs($kasir)->get(route('pos.shifts.index'))
            ->assertOk()
            ->assertSee('Shift sedang berjalan')
            ->assertSee('Rp250.000');

        $this->actingAs($kasir)
            ->from(route('pos.shifts.index'))
            ->post(route('pos.shifts.close', $shift), ['actual_cash' => 245000, 'notes' => 'Kurang 5 ribu'])
            ->assertRedirect(route('pos.shifts.index'))
            ->assertSessionHas('success');

        $shift->refresh();
        $this->assertSame(ShiftStatus::Closed, $shift->status);
        $this->assertSame(250000, $shift->expected_cash);
        $this->assertSame(-5000, $shift->cash_difference);

        $this->actingAs($kasir)->get(route('pos.shifts.show', $shift))
            ->assertOk()
            ->assertSee('Kekurangan')
            ->assertSee('Cetak rekap');
    }

    public function test_open_shift_via_json_for_cashier_screen(): void
    {
        $kasir = $this->account('kasir');

        $this->actingAs($kasir)
            ->postJson(route('pos.shifts.open'), ['opening_cash' => 150000, 'notes' => 'Pagi'])
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.opening_cash', 150000)
            ->assertJsonPath('data.status', 'open');

        // Shift kedua ditolak dengan 422.
        $this->actingAs($kasir)
            ->postJson(route('pos.shifts.open'), ['opening_cash' => 1000])
            ->assertStatus(422)
            ->assertJsonValidationErrors('shift');

        $shift = Shift::where('user_id', $kasir->id)->open()->firstOrFail();

        $this->actingAs($kasir)
            ->postJson(route('pos.shifts.close', $shift), ['actual_cash' => 150000])
            ->assertOk()
            ->assertJsonPath('data.status', 'closed')
            ->assertJsonPath('data.cash_difference', 0);
    }

    public function test_history_is_scoped_to_own_shifts_for_cashier(): void
    {
        $kasir = $this->account('kasir');
        $admin = $this->account('admin');

        $adminShift = Shift::create(['user_id' => $admin->id, 'tenant_id' => $this->tenant->id, 'status' => ShiftStatus::Open, 'opened_at' => now(), 'opening_cash' => 0]);
        Shift::create(['user_id' => $kasir->id, 'tenant_id' => $this->tenant->id, 'status' => ShiftStatus::Open, 'opened_at' => now(), 'opening_cash' => 100000]);

        $this->actingAs($kasir)
            ->getJson(route('pos.shifts.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1);

        $this->actingAs($this->account('owner'))
            ->getJson(route('pos.shifts.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2);

        $this->actingAs($kasir)->get(route('pos.shifts.show', $adminShift))->assertForbidden();
        $this->actingAs($kasir)->post(route('pos.shifts.close', $adminShift), ['actual_cash' => 0])->assertForbidden();
        $this->actingAs($this->account('owner'))->get(route('pos.shifts.show', $adminShift))->assertOk();
    }
}
