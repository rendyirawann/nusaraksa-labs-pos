<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Produk/menu yang dijual. Harga dalam rupiah (bilangan bulat).
 *
 * @property int $id
 * @property string $name
 * @property int $price
 * @property int $cost_price
 * @property bool $is_available
 * @property bool $track_stock
 * @property int $stock
 * @property string|null $image
 */
class Product extends Model
{
    use BelongsToTenant, HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id', 'category_id', 'sku', 'name', 'description', 'price', 'cost_price',
        'image', 'is_available', 'track_stock', 'stock', 'sort_order',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'cost_price' => 'integer',
            'stock' => 'integer',
            'is_available' => 'boolean',
            'track_stock' => 'boolean',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductAddon, $this> */
    public function addons(): HasMany
    {
        return $this->hasMany(ProductAddon::class)->orderBy('sort_order')->orderBy('name');
    }

    /** @return BelongsToMany<Ingredient, $this> */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class)->withPivot('quantity')->withTimestamps();
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** Produk bisa dijual: tersedia dan (bila stok dilacak) stok masih ada. */
    public function isSellable(int $quantity = 1): bool
    {
        return $this->is_available && (! $this->track_stock || $this->stock >= $quantity);
    }

    /** HPP per porsi: dari resep bila ada, selain itu HPP manual. */
    public function unitCost(): int
    {
        if ($this->relationLoaded('ingredients') && $this->ingredients->isNotEmpty()) {
            return (int) round($this->ingredients->sum(fn (Ingredient $i) => (float) $i->pivot->quantity * (float) $i->cost_per_unit));
        }

        return $this->cost_price;
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], mb_strtolower($term)) . '%';

        return $query->where(fn (Builder $q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(sku) LIKE ?', [$like]));
    }
}
