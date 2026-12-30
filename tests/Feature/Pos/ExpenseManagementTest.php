<?php

namespace Tests\Feature\Pos;

use App\Enums\ShiftStatus;
use App\Models\Expense;
use App\Models\Shift;
use App\Models\User;

class ExpenseManagementTest extends MasterDataTestCase
{
    private function openShift(User $user, ShiftStatus $status = ShiftStatus::Open): Shift
    {
        return Shift::create($this->owned([
            'user_id' => $user->id,
            'status' => $status,
            'opened_at' => now()->subHour(),
            'closed_at' => $status === ShiftStatus::Closed ? now() : null,
            'opening_cash' => 200000,
        ]));
    }

    private function expense(User $user, array $attributes = []): Expense
    {
        return Expense::create($this->owned($attributes + [
            'user_id' => $user->id,
            'category' => 'supplies',
            'description' => 'Plastik',
            'amount' => 15000,
            'spent_at' => today(),
        ]));
    }

    public function test_owner_manages_expenses_and_sees_range_total(): void
    {
        $this->signIn($this->owner)->get(route('pos.expenses.index'))->assertOk()->assertSee('Catat pengeluaran');

        $this->signIn($this->owner)->postJson(route('pos.expenses.store'), [
            'category' => 'utilities', 'description' => 'Token listrik', 'amount' => '250.000', 'spent_at' => today()->toDateString(),
        ])->assertOk();
        $expense = Expense::withoutGlobalScopes()->where('description', 'Token listrik')->firstOrFail();
        $this->assertSame(250000, $expense->amount);
        $this->assertSame($this->owner->id, $expense->user_id);
        $this->assertNull($expense->shift_id);

        $this->expense($this->owner, ['amount' => 50000, 'spent_at' => today()->subMonths(2)]);

        $this->signIn($this->owner)->getJson(route('pos.expenses.data', [
            'draw' => 1, 'start' => 0, 'length' => 10, 'date_from' => today()->subDays(7)->toDateString(), 'date_to' => today()->toDateString(),
        ]))->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('total', 250000);

        $this->signIn($this->owner)->putJson(route('pos.expenses.update', $expense), [
            'category' => 'utilities', 'description' => 'Token listrik April', 'amount' => '300000', 'spent_at' => today()->toDateString(),
        ])->assertOk();
        $this->assertSame(300000, $expense->fresh()->amount);

        $this->signIn($this->owner)->postJson(route('pos.expenses.store'), [
            'category' => 'rent', 'description' => 'Besok', 'amount' => '1', 'spent_at' => today()->addDay()->toDateString(),
        ])->assertStatus(422)->assertJsonValidationErrors('spent_at');

        $this->signIn($this->owner)->deleteJson(route('pos.expenses.destroy', $expense))->assertOk();
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_cash_drawer_needs_open_shift(): void
    {
        $payload = ['category' => 'supplies', 'description' => 'Gas', 'amount' => '25000', 'spent_at' => today()->toDateString(), 'from_cash_drawer' => '1'];

        $this->signIn($this->kasir)->postJson(route('pos.expenses.store'), $payload)
            ->assertStatus(422)->assertJsonValidationErrors('from_cash_drawer');

        $shift = $this->openShift($this->kasir);
        $this->signIn($this->kasir)->postJson(route('pos.expenses.store'), $payload)->assertOk();
        $expense = Expense::withoutGlobalScopes()->where('description', 'Gas')->firstOrFail();
        $this->assertTrue($expense->from_cash_drawer);
        $this->assertSame($shift->id, $expense->shift_id);

        // Laci kas harus bertanggal hari ini.
        $this->signIn($this->kasir)->postJson(route('pos.expenses.store'), ['spent_at' => today()->subDay()->toDateString()] + $payload)
            ->assertStatus(422)->assertJsonValidationErrors('spent_at');
    }

    public function test_kasir_only_edits_own_expenses_from_today(): void
    {
        $own = $this->expense($this->kasir);
        $ownOld = $this->expense($this->kasir, ['description' => 'Kemarin']);
        $ownOld->forceFill(['created_at' => now()->subDay()])->save();
        $ownersExpense = $this->expense($this->owner, ['description' => 'Milik owner']);
        $payload = ['category' => 'supplies', 'description' => 'Ubah', 'amount' => '1000', 'spent_at' => today()->toDateString()];

        $this->signIn($this->kasir)->putJson(route('pos.expenses.update', $own), $payload)->assertOk();
        $this->signIn($this->kasir)->putJson(route('pos.expenses.update', $ownOld), $payload)->assertForbidden();
        $this->signIn($this->kasir)->putJson(route('pos.expenses.update', $ownersExpense), $payload)->assertForbidden();
        $this->signIn($this->kasir)->deleteJson(route('pos.expenses.destroy', $ownersExpense))->assertForbidden();
        $this->signIn($this->kasir)->deleteJson(route('pos.expenses.destroy', $own))->assertOk();

        // Owner boleh mengubah pengeluaran siapa pun.
        $this->signIn($this->owner)->putJson(route('pos.expenses.update', $ownOld), $payload)->assertOk();
    }

    public function test_expense_in_closed_shift_is_locked(): void
    {
        $shift = $this->openShift($this->kasir, ShiftStatus::Closed);
        $expense = $this->expense($this->kasir, ['from_cash_drawer' => true, 'shift_id' => $shift->id]);

        $this->signIn($this->owner)->putJson(route('pos.expenses.update', $expense), [
            'category' => 'supplies', 'description' => 'Ubah', 'amount' => '1', 'spent_at' => today()->toDateString(),
        ])->assertStatus(422);
        $this->signIn($this->owner)->deleteJson(route('pos.expenses.destroy', $expense))->assertStatus(422);
        $this->assertSame(15000, $expense->fresh()->amount);
    }

    public function test_permission_and_tenant_isolation(): void
    {
        $expense = $this->expense($this->owner);
        $kitchen = User::where('email', 'kitchen@gmail.com')->firstOrFail();

        $this->signIn($kitchen)->get(route('pos.expenses.index'))->assertForbidden();
        $this->signIn($kitchen)->postJson(route('pos.expenses.store'), ['category' => 'other', 'description' => 'X', 'amount' => 1, 'spent_at' => today()->toDateString()])->assertForbidden();

        $other = $this->otherOwner();
        $this->signIn($other)->putJson(route('pos.expenses.update', $expense), ['category' => 'other', 'description' => 'X', 'amount' => 1, 'spent_at' => today()->toDateString()])->assertNotFound();
        $this->signIn($other)->deleteJson(route('pos.expenses.destroy', $expense))->assertNotFound();
        $this->signIn($other)->getJson(route('pos.expenses.data', ['draw' => 1, 'start' => 0, 'length' => 10]))->assertJsonPath('recordsTotal', 0)->assertJsonPath('total', 0);
    }
}
