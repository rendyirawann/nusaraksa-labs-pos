<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tambahan (add-on) untuk satu produk, mis. "Extra shot" atau "Telur".
 *
 * @property int $price
 */
class ProductAddon extends Model
{
    protected $fillable = ['product_id', 'name', 'price', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'is_active' => 'boolean'];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
