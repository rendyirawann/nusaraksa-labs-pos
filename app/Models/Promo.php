<?php

namespace App\Models;

use App\Enums\PromoType;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Promo/voucher potongan harga.
 *
 * @property PromoType $type
 * @property int $value
 * @property int $min_subtotal
 * @property int|null $max_discount
 * @property int|null $usage_limit
 * @property int $used_count
 */
class Promo extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id', 'name', 'code', 'type', 'value', 'min_subtotal', 'max_discount',
        'starts_at', 'ends_at', 'usage_limit', 'used_count', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => PromoType::class,
            'value' => 'integer',
            'min_subtotal' => 'integer',
            'max_discount' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** Promo sedang berlaku (aktif, dalam periode, kuota belum habis). */
    public function isRunning(): bool
    {
        return $this->is_active
            && ($this->starts_at === null || $this->starts_at->isPast())
            && ($this->ends_at === null || $this->ends_at->isFuture())
            && ($this->usage_limit === null || $this->used_count < $this->usage_limit);
    }

    /** Nilai potongan untuk subtotal tertentu (0 bila syarat tidak terpenuhi). */
    public function discountFor(int $subtotal): int
    {
        if (! $this->isRunning() || $subtotal < $this->min_subtotal) {
            return 0;
        }

        $discount = $this->type === PromoType::Percent
            ? (int) floor($subtotal * min(100, $this->value) / 100)
            : $this->value;

        if ($this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        return min($discount, $subtotal);
    }

    /**
     * @param  Builder<Promo>  $query
     * @return Builder<Promo>
     */
    public function scopeRunning(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }
}
