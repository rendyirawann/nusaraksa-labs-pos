<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pelanggan toko. Statistik belanja diperbarui saat pesanan lunas.
 */
class Customer extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = ['tenant_id', 'name', 'phone', 'email', 'notes', 'total_orders', 'total_spent', 'last_order_at'];

    protected function casts(): array
    {
        return ['total_orders' => 'integer', 'total_spent' => 'integer', 'last_order_at' => 'datetime'];
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
