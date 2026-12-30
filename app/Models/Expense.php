<?php

namespace App\Models;

use App\Enums\ExpenseCategory;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pengeluaran operasional toko.
 *
 * @property ExpenseCategory $category
 * @property int $amount
 * @property bool $from_cash_drawer
 */
class Expense extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = ['tenant_id', 'shift_id', 'user_id', 'category', 'description', 'amount', 'from_cash_drawer', 'spent_at'];

    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'amount' => 'integer',
            'from_cash_drawer' => 'boolean',
            'spent_at' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Shift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
