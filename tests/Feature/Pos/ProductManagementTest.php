<?php

namespace Tests\Feature\Pos;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductAddon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProductManagementTest extends MasterDataTestCase
{
    private function category(): Category
    {
        return Category::create($this->owned(['name' => 'Kopi', 'slug' => 'kopi']));
    }

    private function ingredient(string $name, string $unit, float $cost): Ingredient
    {
        return Ingredient::create($this->owned(['name' => $name, 'unit' => $unit, 'cost_per_unit' => $cost, 'stock' => 1000]));
    }

    public function test_pages_render_for_owner(): void
    {
        $product = Product::create($this->owned(['name' => 'Es teh', 'price' => 5000]));

        $this->signIn($this->owner)->get(route('pos.products.index'))->assertOk()->assertSee('Tambah produk');
        $this->signIn($this->owner)->get(route('pos.products.create'))->assertOk()->assertSee('Resep bahan');
        $this->signIn($this->owner)->get(route('pos.products.edit', $product))->assertOk()->assertSee('Es teh');
        $this->signIn($this->owner)->getJson(route('pos.products.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->assertJsonPath('data.0.name', 'Es teh')->assertJsonPath('data.0.unit_cost', 0);
    }

    public function test_owner_creates_product_with_addons_recipe_and_image(): void
    {
        Storage::fake('public');
        $category = $this->category();
        $coffee = $this->ingredient('Biji kopi', 'gram', 250);
        $milk = $this->ingredient('Susu', 'ml', 20);

        $this->signIn($this->owner)->post(route('pos.products.store'), [
            'name' => 'Kopi Susu Aren',
            'category_id' => $category->id,
            'price' => '22.000',
            'cost_price' => '5.000',
            'is_available' => '1',
            'image' => UploadedFile::fake()->image('kopi.jpg', 600, 400),
            'addons' => [
                ['name' => 'Extra shot', 'price' => '5.000', 'is_active' => '1'],
                ['name' => '', 'price' => ''],
            ],
            'recipe' => [
                ['ingredient_id' => $coffee->id, 'quantity' => '18'],
                ['ingredient_id' => $milk->id, 'quantity' => '150'],
            ],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('status', 'success');

        $product = Product::withoutGlobalScopes()->where('name', 'Kopi Susu Aren')->firstOrFail();
        $this->assertSame($this->tenant->id, $product->tenant_id);
        $this->assertSame(22000, $product->price);
        $this->assertSame('KSA-001', $product->sku);
        $this->assertStringStartsWith('products/' . $this->tenant->id . '/', $product->image);
        Storage::disk('public')->assertExists($product->image);
        $this->assertSame(1, $product->addons()->count());
        $this->assertSame(5000, $product->addons()->first()->price);

        $product->load('ingredients');
        $this->assertCount(2, $product->ingredients);
        $this->assertSame(18 * 250 + 150 * 20, $product->unitCost());
    }

    public function test_update_syncs_addons_recipe_and_replaces_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/' . $this->tenant->id . '/lama.jpg', 'x');
        $sugar = $this->ingredient('Gula', 'gram', 15);
        $tea = $this->ingredient('Teh', 'gram', 100);

        $product = Product::create($this->owned(['name' => 'Es teh', 'sku' => 'ET-1', 'price' => 5000, 'image' => 'products/' . $this->tenant->id . '/lama.jpg']));
        $keep = $product->addons()->create(['name' => 'Less sugar', 'price' => 0]);
        $drop = $product->addons()->create(['name' => 'Jelly', 'price' => 3000]);
        $product->ingredients()->attach($sugar->id, ['quantity' => 10]);

        $this->signIn($this->owner)->put(route('pos.products.update', $product), [
            'name' => 'Es teh manis',
            'sku' => 'et-1',
            'price' => '6.000',
            'is_available' => '1',
            'image' => UploadedFile::fake()->image('baru.png', 300, 300),
            'addons' => [
                ['id' => $keep->id, 'name' => 'Tanpa gula', 'price' => '0', 'is_active' => '1'],
                ['name' => 'Lemon', 'price' => '2.000', 'is_active' => '0'],
            ],
            'recipe' => [['ingredient_id' => $tea->id, 'quantity' => '5']],
        ], ['Accept' => 'application/json'])->assertOk();

        $product->refresh();
        $this->assertSame('Es teh manis', $product->name);
        $this->assertSame('ET-1', $product->sku);
        $this->assertSame(6000, $product->price);
        $this->assertSame('Tanpa gula', $keep->fresh()->name);
        $this->assertNull(ProductAddon::find($drop->id));
        $this->assertFalse((bool) ProductAddon::where('name', 'Lemon')->value('is_active'));
        $this->assertSame([$tea->id], $product->ingredients()->pluck('ingredients.id')->all());
        Storage::disk('public')->assertMissing('products/' . $this->tenant->id . '/lama.jpg');
        Storage::disk('public')->assertExists($product->image);
    }

    public function test_upload_rejects_svg_and_disguised_files(): void
    {
        Storage::fake('public');
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $php = UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo "hai"; ?>');

        foreach ([$svg, $php] as $file) {
            $this->signIn($this->owner)->post(route('pos.products.store'), [
                'name' => 'Produk aneh',
                'price' => '1000',
                'image' => $file,
            ], ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('image');
        }

        $this->assertSame(0, Product::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_validation_and_duplicate_recipe_rows(): void
    {
        $sugar = $this->ingredient('Gula', 'gram', 15);
        Product::create($this->owned(['name' => 'Lama', 'sku' => 'DUP-1', 'price' => 1000]));

        $this->signIn($this->owner)->post(route('pos.products.store'), [
            'name' => '',
            'sku' => 'dup-1',
            'price' => '',
            'addons' => [['name' => '', 'price' => '1.000']],
            'recipe' => [
                ['ingredient_id' => $sugar->id, 'quantity' => '1'],
                ['ingredient_id' => $sugar->id, 'quantity' => '0'],
            ],
        ], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'sku', 'price', 'addons.0.name', 'recipe.1.ingredient_id', 'recipe.1.quantity']);
    }

    public function test_toggle_and_soft_delete(): void
    {
        $product = Product::create($this->owned(['name' => 'Roti', 'price' => 8000, 'is_available' => true]));

        $this->signIn($this->owner)->patchJson(route('pos.products.toggle', $product))
            ->assertOk()->assertJsonPath('is_available', false);
        $this->assertFalse($product->fresh()->is_available);

        $this->signIn($this->owner)->deleteJson(route('pos.products.destroy', $product))->assertOk();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_kasir_cannot_write_products(): void
    {
        $product = Product::create($this->owned(['name' => 'Roti', 'price' => 8000]));

        // Admin punya izin kelola produk, kasir tidak.
        $this->signIn($this->admin)->patchJson(route('pos.products.toggle', $product))->assertOk();

        $this->signIn($this->kasir)->postJson(route('pos.products.store'), ['name' => 'X', 'price' => 1])->assertForbidden();
        $this->signIn($this->kasir)->putJson(route('pos.products.update', $product), ['name' => 'X', 'price' => 1])->assertForbidden();
        $this->signIn($this->kasir)->patchJson(route('pos.products.toggle', $product))->assertForbidden();
        $this->signIn($this->kasir)->deleteJson(route('pos.products.destroy', $product))->assertForbidden();
        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_other_tenant_cannot_see_or_touch_product(): void
    {
        $product = Product::create($this->owned(['name' => 'Rahasia', 'sku' => 'RHS-1', 'price' => 8000]));
        $other = $this->otherOwner();

        $this->signIn($other)->get(route('pos.products.edit', $product))->assertNotFound();
        $this->signIn($other)->putJson(route('pos.products.update', $product), ['name' => 'Curi', 'price' => 1])->assertNotFound();
        $this->signIn($other)->patchJson(route('pos.products.toggle', $product))->assertNotFound();
        $this->signIn($other)->deleteJson(route('pos.products.destroy', $product))->assertNotFound();
        $this->signIn($other)->getJson(route('pos.products.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()->assertJsonPath('recordsTotal', 0);

        // SKU yang sama boleh dipakai di toko lain.
        $this->signIn($other)->postJson(route('pos.products.store'), ['name' => 'Punya sendiri', 'sku' => 'RHS-1', 'price' => '1000'])->assertOk();
        $this->assertSame('Rahasia', $product->fresh()->name);
    }

    public function test_cannot_attach_ingredient_from_other_tenant(): void
    {
        $other = $this->otherOwner();
        $foreign = Ingredient::create(['tenant_id' => $other->tenant_id, 'name' => 'Asing', 'unit' => 'gram']);

        $this->signIn($this->owner)->postJson(route('pos.products.store'), [
            'name' => 'Coba',
            'price' => '1000',
            'recipe' => [['ingredient_id' => $foreign->id, 'quantity' => '1']],
        ])->assertStatus(422)->assertJsonValidationErrors('recipe.0.ingredient_id');
    }
}
