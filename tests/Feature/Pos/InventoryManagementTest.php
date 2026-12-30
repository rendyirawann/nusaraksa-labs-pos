<?php

namespace Tests\Feature\Pos;

use App\Enums\StockMovementType;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\StockMovement;

class InventoryManagementTest extends MasterDataTestCase
{
    public function test_owner_manages_ingredients_with_initial_stock(): void
    {
        $this->signIn($this->owner)->get(route('pos.ingredients.index'))->assertOk()->assertSee('Tambah bahan')->assertSee('Catat mutasi stok');

        $this->signIn($this->owner)->postJson(route('pos.ingredients.store'), [
            'name' => 'Susu UHT',
            'unit' => 'ML',
            'min_stock' => '500',
            'cost_per_unit' => '18,5',
            'initial_stock' => '2000',
            'is_active' => '1',
        ])->assertOk();

        $ingredient = Ingredient::withoutGlobalScopes()->where('name', 'Susu UHT')->firstOrFail();
        $this->assertSame('ml', $ingredient->unit);
        $this->assertEquals(2000, (float) $ingredient->stock);
        $this->assertEquals(18.5, (float) $ingredient->cost_per_unit);
        $movement = StockMovement::withoutGlobalScopes()->where('ingredient_id', $ingredient->id)->firstOrFail();
        $this->assertSame(StockMovementType::Purchase, $movement->type);
        $this->assertSame('Stok awal', $movement->notes);

        // Stok tidak bisa diubah dari form bahan.
        $this->signIn($this->owner)->putJson(route('pos.ingredients.update', $ingredient), [
            'name' => 'Susu UHT', 'unit' => 'liter', 'stock' => '99999', 'initial_stock' => '5',
        ])->assertStatus(422)->assertJsonValidationErrors('initial_stock');

        $this->signIn($this->owner)->putJson(route('pos.ingredients.update', $ingredient), [
            'name' => 'Susu segar', 'unit' => 'ml', 'stock' => '99999', 'min_stock' => '100', 'is_active' => '1',
        ])->assertOk();
        $ingredient->refresh();
        $this->assertSame('Susu segar', $ingredient->name);
        $this->assertEquals(2000, (float) $ingredient->stock);

        $this->signIn($this->owner)->getJson(route('pos.ingredients.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->assertJsonPath('data.0.stock_value', 37000)->assertJsonPath('data.0.is_low', false);

        $this->signIn($this->owner)->postJson(route('pos.ingredients.store'), ['name' => 'Susu segar', 'unit' => 'ml'])
            ->assertStatus(422)->assertJsonValidationErrors('name');
    }

    public function test_cannot_delete_ingredient_used_in_recipe(): void
    {
        $ingredient = Ingredient::create($this->owned(['name' => 'Gula', 'unit' => 'gram']));
        $product = Product::create($this->owned(['name' => 'Es teh', 'price' => 5000]));
        $product->ingredients()->attach($ingredient->id, ['quantity' => 10]);

        $this->signIn($this->owner)->deleteJson(route('pos.ingredients.destroy', $ingredient))->assertStatus(422);

        $product->ingredients()->detach();
        $this->signIn($this->owner)->deleteJson(route('pos.ingredients.destroy', $ingredient))->assertOk();
        $this->assertDatabaseMissing('ingredients', ['id' => $ingredient->id]);
    }

    public function test_record_stock_movements(): void
    {
        $ingredient = Ingredient::create($this->owned(['name' => 'Kopi', 'unit' => 'gram', 'stock' => 100, 'cost_per_unit' => 200]));

        $this->signIn($this->owner)->get(route('pos.stock-movements.index'))->assertOk()->assertSee('Catat mutasi');

        // Pembelian: stok naik, harga rata-rata ikut berubah.
        $this->signIn($this->owner)->postJson(route('pos.stock-movements.store'), [
            'ingredient_id' => $ingredient->id, 'type' => 'purchase', 'quantity' => '100', 'unit_cost' => '300', 'notes' => 'Nota 12',
        ])->assertOk()->assertJsonPath('stock', 200);
        $ingredient->refresh();
        $this->assertEquals(200, (float) $ingredient->stock);
        $this->assertEquals(250, (float) $ingredient->cost_per_unit);

        $this->signIn($this->owner)->postJson(route('pos.stock-movements.store'), [
            'ingredient_id' => $ingredient->id, 'type' => 'waste', 'quantity' => '20',
        ])->assertOk();
        $this->signIn($this->owner)->postJson(route('pos.stock-movements.store'), [
            'ingredient_id' => $ingredient->id, 'type' => 'adjustment', 'quantity' => '150',
        ])->assertOk();
        $this->assertEquals(150, (float) $ingredient->fresh()->stock);

        // Stok tidak cukup & jenis dari pesanan ditolak.
        $this->signIn($this->owner)->postJson(route('pos.stock-movements.store'), [
            'ingredient_id' => $ingredient->id, 'type' => 'usage', 'quantity' => '500',
        ])->assertStatus(422)->assertJsonValidationErrors('quantity');
        $this->signIn($this->owner)->postJson(route('pos.stock-movements.store'), [
            'ingredient_id' => $ingredient->id, 'type' => 'sale', 'quantity' => '1',
        ])->assertStatus(422)->assertJsonValidationErrors('type');

        $this->assertSame(3, StockMovement::withoutGlobalScopes()->where('ingredient_id', $ingredient->id)->count());

        $this->signIn($this->owner)->getJson(route('pos.stock-movements.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'type' => 'waste', 'date_from' => now()->toDateString()]))
            ->assertOk()->assertJsonPath('recordsFiltered', 1)->assertJsonPath('data.0.type_label', 'Rusak / terbuang');
    }

    public function test_permission_and_tenant_isolation(): void
    {
        $ingredient = Ingredient::create($this->owned(['name' => 'Kopi', 'unit' => 'gram', 'stock' => 100]));

        // Kasir tidak punya akses stok sama sekali.
        $this->signIn($this->kasir)->get(route('pos.ingredients.index'))->assertForbidden();
        $this->signIn($this->kasir)->postJson(route('pos.stock-movements.store'), ['ingredient_id' => $ingredient->id, 'type' => 'purchase', 'quantity' => 1])->assertForbidden();

        $other = $this->otherOwner();
        $this->signIn($other)->putJson(route('pos.ingredients.update', $ingredient), ['name' => 'X', 'unit' => 'gram'])->assertNotFound();
        $this->signIn($other)->deleteJson(route('pos.ingredients.destroy', $ingredient))->assertNotFound();
        $this->signIn($other)->postJson(route('pos.stock-movements.store'), ['ingredient_id' => $ingredient->id, 'type' => 'purchase', 'quantity' => 1])
            ->assertStatus(422)->assertJsonValidationErrors('ingredient_id');
        $this->signIn($other)->getJson(route('pos.ingredients.data', ['draw' => 1, 'start' => 0, 'length' => 10]))->assertJsonPath('recordsTotal', 0);

        $this->assertEquals(100, (float) $ingredient->fresh()->stock);
    }
}
