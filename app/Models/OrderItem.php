<?php

namespace App\Models;

use App\Enums\KitchenStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Baris item pesanan. Nama, harga, dan add-on disalin saat transaksi.
 *
 * @property int $quantity
 * @property int $unit_price
 * @property int $addons_total
 * @property int $unit_cost
 * @property int $subtotal
 * @property list<array{id:int,name:string,price:int}>|null $addons
 * @property KitchenStatus $kitchen_status
 */
class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'product_name', 'unit_price', 'quantity', 'addons',
        'addons_total', 'unit_cost', 'subtotal', 'notes', 'kitchen_status',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'addons' => 'array',
            'addons_total' => 'integer',
            'unit_cost' => 'integer',
            'subtotal' => 'integer',
            'kitchen_status' => KitchenStatus::class,
        ];
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }
}
