<?php

namespace Tests\Feature\Pos;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantService;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleAccountSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Dasar test modul panel toko & platform: seed peran, paket, toko demo, Superadmin.
 */
abstract class ModuleTestCase extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);

        $this->seed([RolePermissionSeeder::class, PlanSeeder::class, RoleAccountSeeder::class, SuperAdminSeeder::class]);
        $this->tenant = Tenant::where('code', RoleAccountSeeder::TENANT_CODE)->firstOrFail();
    }

    /**
     * Ganti user login. Sesi dikosongkan dulu karena AuthenticateSession
     * menyimpan hash kata sandi user sebelumnya di sesi.
     */
    public function actingAs(Authenticatable $user, $guard = null)
    {
        if ($this->app->bound('session')) {
            $this->flushSession();
        }

        return parent::actingAs($user, $guard);
    }

    protected function account(string $role): User
    {
        return User::where('email', RoleAccountSeeder::ACCOUNTS[$role]['email'])->firstOrFail();
    }

    protected function superadmin(): User
    {
        return User::where('email', SuperAdminSeeder::EMAIL)->firstOrFail();
    }

    /** Toko kedua beserta pemiliknya (untuk uji isolasi). */
    protected function otherTenant(): Tenant
    {
        return app(TenantService::class)->register(
            ['name' => 'Warung Lain', 'business_type' => 'cafe', 'plan_id' => Plan::where('code', 'business')->value('id')],
            ['name' => 'Pemilik Lain', 'email' => 'lain'.Str::random(4).'@example.com', 'password' => 'rahasia123'],
        );
    }

    protected function ownerOf(Tenant $tenant): User
    {
        return User::where('tenant_id', $tenant->id)->role(Role::Owner->value)->firstOrFail();
    }

    /** @param  array<string, mixed>  $attributes */
    protected function makeOrder(?Tenant $tenant = null, ?User $cashier = null, array $attributes = []): Order
    {
        $tenant ??= $this->tenant;
        $cashier ??= $this->account('kasir');
        static $seq = 0;
        $seq++;

        $order = Order::withoutGlobalScopes()->forceCreate(array_merge([
            'tenant_id' => $tenant->id,
            'user_id' => $cashier->id,
            'invoice_no' => 'INV-T-'.str_pad((string) $seq, 5, '0', STR_PAD_LEFT).Str::random(3),
            'queue_number' => $seq,
            'customer_name' => 'Budi',
            'order_type' => OrderType::DineIn,
            'status' => OrderStatus::Completed,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => PaymentMethod::Cash,
            'subtotal' => 40000,
            'discount' => 0,
            'tax' => 4000,
            'service_charge' => 0,
            'total' => 44000,
            'paid_amount' => 50000,
            'change_amount' => 6000,
            'paid_at' => now(),
            'completed_at' => now(),
        ], $attributes));

        OrderItem::create([
            'order_id' => $order->id,
            'product_name' => 'Es kopi susu',
            'unit_price' => 20000,
            'quantity' => 2,
            'addons' => [['id' => 1, 'name' => 'Extra shot', 'price' => 0]],
            'addons_total' => 0,
            'unit_cost' => 8000,
            'subtotal' => 40000,
            'notes' => 'Kurang manis',
        ]);

        return $order;
    }
}
