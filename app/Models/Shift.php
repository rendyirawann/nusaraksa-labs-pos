<?php

namespace App\Models;

use App\Enums\ShiftStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Shift kasir: modal awal, rekap penjualan, dan selisih kas saat ditutup.
 *
 * @property ShiftStatus $status
 * @property int $opening_cash
 * @property int|null $expected_cash
 * @property int|null $actual_cash
 * @property int|null $cash_difference
 * @property \Illuminate\Support\Carbon $opened_at
 * @property \Illuminate\Support\Carbon|null $closed_at
 */
class Shift extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id', 'user_id', 'status', 'opened_at', 'closed_at', 'opening_cash', 'expected_cash',
        'actual_cash', 'cash_difference', 'total_sales', 'cash_sales', 'non_cash_sales',
        'cash_expenses', 'total_orders', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShiftStatus::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'opening_cash' => 'integer',
            'expected_cash' => 'integer',
            'actual_cash' => 'integer',
            'cash_difference' => 'integer',
            'total_sales' => 'integer',
            'cash_sales' => 'integer',
            'non_cash_sales' => 'integer',
            'cash_expenses' => 'integer',
            'total_orders' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /**
     * @param  Builder<Shift>  $query
     * @return Builder<Shift>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', ShiftStatus::Open);
    }
}
