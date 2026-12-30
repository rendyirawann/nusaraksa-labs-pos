<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleAccountSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API v1 untuk aplikasi Android: login token, shift, dan pesanan idempoten.
 */
class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolePermissionSeeder::class, PlanSeeder::class, RoleAccountSeeder::class]);
        $this->tenant = Tenant::where('code', RoleAccountSeeder::TENANT_CODE)->firstOrFail();

        app(TenantContext::class)->set($this->tenant);
        $category = Category::create(['tenant_id' => $this->tenant->id, 'name' => 'Kopi', 'slug' => 'kopi', 'is_active' => true]);
        $this->product = Product::create([
            'tenant_id' => $this->tenant->id, 'category_id' => $category->id, 'sku' => 'KOP-001',
            'name' => 'Kopi susu', 'price' => 22000, 'cost_price' => 8000, 'is_available' => true,
        ]);
        app(TenantContext::class)->forget();
    }

    private function token(string $email): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => $email, 'password' => 'admin123', 'device_name' => 'tes',
        ])->assertOk()->json('data.token');
    }

    public function test_login_rejects_wrong_password_in_indonesian(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'kasir@gmail.com', 'password' => 'salah', 'device_name' => 'tes'])
            ->assertStatus(422)
            ->assertJsonPath('status', 'error')
            ->assertJsonValidationErrors('email');
    }

    public function test_order_with_same_client_txn_id_is_created_once(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->token('kasir@gmail.com')];

        $this->withHeaders($headers)->postJson('/api/v1/shifts/open', ['opening_cash' => 200000])->assertSuccessful();

        $payload = [
            'order_type' => 'take_away',
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'pay_now' => true,
            'payment_method' => 'cash',
            'paid_amount' => 50000,
            'client_txn_id' => 'android-uji-0001',
        ];

        $first = $this->withHeaders($headers)->postJson('/api/v1/orders', $payload)->assertCreated();
        $again = $this->withHeaders($headers)->postJson('/api/v1/orders', $payload)->assertOk();

        $this->assertSame($first->json('data.id'), $again->json('data.id'));
        // Subtotal 2 x 22.000; total memuat pajak toko demo, jadi yang dicek subtotalnya.
        $this->assertSame(44000, $first->json('data.subtotal'));
        $this->assertSame(1, Order::withoutGlobalScopes()->where('client_txn_id', 'android-uji-0001')->count());
    }

    public function test_kitchen_account_cannot_create_orders(): void
    {
        $headers = ['Authorization' => 'Bearer '.$this->token('kitchen@gmail.com')];

        $this->withHeaders($headers)->postJson('/api/v1/orders', [
            'order_type' => 'take_away',
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ])->assertForbidden()->assertJsonPath('status', 'error');
    }

    public function test_orders_of_another_store_are_not_visible(): void
    {
        $other = Tenant::create(['code' => 'LAIN01', 'name' => 'Toko Lain', 'plan_id' => $this->tenant->plan_id, 'status' => 'active', 'subscription_ends_at' => now()->addMonth()]);
        $order = Order::withoutGlobalScopes()->forceCreate([
            'tenant_id' => $other->id, 'invoice_no' => 'INV-LAIN-0001', 'queue_number' => 1,
            'order_type' => 'take_away', 'status' => 'pending', 'payment_status' => 'unpaid',
            'subtotal' => 10000, 'total' => 10000,
        ]);

        $headers = ['Authorization' => 'Bearer '.$this->token('owner@gmail.com')];

        $this->withHeaders($headers)->getJson("/api/v1/orders/{$order->id}")->assertNotFound();
    }
}
