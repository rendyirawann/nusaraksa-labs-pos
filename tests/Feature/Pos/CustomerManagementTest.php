<?php

namespace Tests\Feature\Pos;

use App\Models\Customer;

class CustomerManagementTest extends MasterDataTestCase
{
    public function test_owner_manages_customers(): void
    {
        $this->signIn($this->owner)->get(route('pos.customers.index'))->assertOk()->assertSee('Tambah pelanggan');

        $this->signIn($this->owner)->postJson(route('pos.customers.store'), ['name' => 'Budi', 'phone' => '0812-3456 789', 'email' => 'budi@example.com'])->assertOk();
        $customer = Customer::withoutGlobalScopes()->where('name', 'Budi')->firstOrFail();
        $this->assertSame('08123456789', $customer->phone);
        $this->assertSame($this->tenant->id, $customer->tenant_id);

        $this->signIn($this->owner)->postJson(route('pos.customers.store'), ['name' => 'Budi lain', 'phone' => '08123456789'])
            ->assertStatus(422)->assertJsonValidationErrors('phone');
        // Nomor kosong boleh lebih dari satu.
        $this->signIn($this->owner)->postJson(route('pos.customers.store'), ['name' => 'Tanpa HP 1'])->assertOk();
        $this->signIn($this->owner)->postJson(route('pos.customers.store'), ['name' => 'Tanpa HP 2'])->assertOk();

        $this->signIn($this->owner)->putJson(route('pos.customers.update', $customer), ['name' => 'Budi Santoso', 'phone' => '08123456789', 'notes' => 'Kurang manis'])->assertOk();
        $this->assertSame('Kurang manis', $customer->fresh()->notes);

        $this->signIn($this->owner)->getJson(route('pos.customers.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'search' => ['value' => '0812'],
            'columns' => [['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true', 'search' => ['value' => '']]],
        ]))
            ->assertOk()->assertJsonPath('recordsFiltered', 1);

        $this->signIn($this->owner)->deleteJson(route('pos.customers.destroy', $customer))->assertOk();
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_kasir_can_manage_customers_but_not_other_tenant(): void
    {
        $customer = Customer::create($this->owned(['name' => 'Sari', 'phone' => '0811111']));

        // Kasir punya izin customer.manage tetapi tidak bisa membuka halaman master data.
        $this->signIn($this->kasir)->postJson(route('pos.customers.store'), ['name' => 'Dari kasir'])->assertForbidden();

        $other = $this->otherOwner();
        $this->signIn($other)->putJson(route('pos.customers.update', $customer), ['name' => 'Curi'])->assertNotFound();
        $this->signIn($other)->deleteJson(route('pos.customers.destroy', $customer))->assertNotFound();
        $this->signIn($other)->postJson(route('pos.customers.store'), ['name' => 'Sari juga', 'phone' => '0811111'])->assertOk();
        $this->assertSame('Sari', $customer->fresh()->name);
    }
}
