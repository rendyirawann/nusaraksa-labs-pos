<?php

namespace Tests\Feature\Pos;

use App\Models\DiningTable;
use App\Models\Order;

class DiningTableManagementTest extends MasterDataTestCase
{
    public function test_owner_manages_tables(): void
    {
        $this->signIn($this->owner)->get(route('pos.tables.index'))->assertOk()->assertSee('Tambah meja');

        $this->signIn($this->owner)->postJson(route('pos.tables.store'), ['code' => 'a1', 'area' => 'Teras', 'capacity' => 4, 'is_active' => '1'])
            ->assertOk()->assertJsonPath('status', 'success');
        $table = DiningTable::withoutGlobalScopes()->where('code', 'A1')->firstOrFail();
        $this->assertSame($this->tenant->id, $table->tenant_id);

        $this->signIn($this->owner)->postJson(route('pos.tables.store'), ['code' => 'A1', 'capacity' => 2])
            ->assertStatus(422)->assertJsonValidationErrors('code');

        $this->signIn($this->owner)->putJson(route('pos.tables.update', $table), ['code' => 'A1', 'area' => 'Indoor', 'capacity' => 6, 'is_active' => '0'])->assertOk();
        $table->refresh();
        $this->assertSame('Indoor', $table->area);
        $this->assertFalse($table->is_active);

        $this->signIn($this->owner)->getJson(route('pos.tables.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->assertJsonPath('data.0.code', 'A1')->assertJsonPath('data.0.running_orders_count', 0);

        $this->signIn($this->owner)->deleteJson(route('pos.tables.destroy', $table))->assertOk();
        $this->assertDatabaseMissing('dining_tables', ['id' => $table->id]);
    }

    public function test_cannot_delete_table_with_running_order(): void
    {
        $table = DiningTable::create($this->owned(['code' => 'B2', 'capacity' => 4]));
        Order::create($this->owned(['dining_table_id' => $table->id, 'invoice_no' => 'INV-1', 'queue_number' => 1, 'status' => 'pending']));

        $this->signIn($this->owner)->deleteJson(route('pos.tables.destroy', $table))
            ->assertStatus(422)->assertJsonPath('status', 'error');
        $this->assertDatabaseHas('dining_tables', ['id' => $table->id]);
    }

    public function test_permission_and_tenant_isolation(): void
    {
        $table = DiningTable::create($this->owned(['code' => 'C3', 'capacity' => 4]));

        $this->signIn($this->kasir)->postJson(route('pos.tables.store'), ['code' => 'Z9', 'capacity' => 2])->assertForbidden();

        $other = $this->otherOwner();
        $this->signIn($other)->putJson(route('pos.tables.update', $table), ['code' => 'C3', 'capacity' => 9])->assertNotFound();
        $this->signIn($other)->deleteJson(route('pos.tables.destroy', $table))->assertNotFound();
        // Kode sama boleh dipakai toko lain.
        $this->signIn($other)->postJson(route('pos.tables.store'), ['code' => 'C3', 'capacity' => 2])->assertOk();
        $this->assertSame(4, $table->fresh()->capacity);
    }
}
