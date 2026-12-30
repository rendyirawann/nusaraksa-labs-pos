<?php

namespace Tests\Feature\Pos;

use App\Models\Promo;

class PromoManagementTest extends MasterDataTestCase
{
    public function test_owner_manages_promos(): void
    {
        $this->signIn($this->owner)->get(route('pos.promos.index'))->assertOk()->assertSee('Tambah promo');

        $this->signIn($this->owner)->postJson(route('pos.promos.store'), [
            'name' => 'Diskon gajian',
            'code' => 'gajian 10',
            'type' => 'percent',
            'value' => '10',
            'min_subtotal' => '50.000',
            'max_discount' => '20.000',
            'starts_at' => now()->subDay()->format('Y-m-d\TH:i'),
            'ends_at' => now()->addWeek()->format('Y-m-d\TH:i'),
            'usage_limit' => '100',
            'is_active' => '1',
        ])->assertOk();

        $promo = Promo::withoutGlobalScopes()->where('code', 'GAJIAN10')->firstOrFail();
        $this->assertSame(50000, $promo->min_subtotal);
        $this->assertSame(20000, $promo->max_discount);
        $this->assertTrue($promo->isRunning());

        $this->signIn($this->owner)->getJson(route('pos.promos.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->assertJsonPath('data.0.status.label', 'Berjalan');

        // Potongan rupiah: batas maksimal diabaikan.
        $this->signIn($this->owner)->putJson(route('pos.promos.update', $promo), [
            'name' => 'Potongan 5 ribu',
            'code' => 'GAJIAN10',
            'type' => 'fixed',
            'value' => '5.000',
            'max_discount' => '20.000',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'is_active' => '1',
        ])->assertOk();
        $promo->refresh();
        $this->assertSame(5000, $promo->value);
        $this->assertNull($promo->max_discount);

        $this->signIn($this->owner)->getJson(route('pos.promos.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertJsonPath('data.0.status.label', 'Terjadwal');

        $this->signIn($this->owner)->deleteJson(route('pos.promos.destroy', $promo))->assertOk();
        $this->assertDatabaseMissing('promos', ['id' => $promo->id]);
    }

    public function test_validation_rules(): void
    {
        Promo::create($this->owned(['name' => 'Lama', 'code' => 'HEMAT', 'type' => 'fixed', 'value' => 1000]));

        $this->signIn($this->owner)->postJson(route('pos.promos.store'), [
            'name' => 'Baru',
            'code' => 'hemat',
            'type' => 'percent',
            'value' => '150',
            'starts_at' => '2026-12-10T10:00',
            'ends_at' => '2026-12-01T10:00',
        ])->assertStatus(422)->assertJsonValidationErrors(['code', 'value', 'ends_at']);
    }

    public function test_permission_and_tenant_isolation(): void
    {
        $promo = Promo::create($this->owned(['name' => 'Lama', 'code' => 'HEMAT', 'type' => 'fixed', 'value' => 1000]));

        $this->signIn($this->kasir)->postJson(route('pos.promos.store'), ['name' => 'X', 'code' => 'XXX', 'type' => 'fixed', 'value' => 1])->assertForbidden();

        $other = $this->otherOwner();
        $this->signIn($other)->putJson(route('pos.promos.update', $promo), ['name' => 'X', 'code' => 'HEMAT', 'type' => 'fixed', 'value' => 1])->assertNotFound();
        $this->signIn($other)->deleteJson(route('pos.promos.destroy', $promo))->assertNotFound();
        $this->signIn($other)->postJson(route('pos.promos.store'), ['name' => 'Milik sendiri', 'code' => 'HEMAT', 'type' => 'fixed', 'value' => '2000'])->assertOk();
        $this->assertSame('Lama', $promo->fresh()->name);
    }
}
