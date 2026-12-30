<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * Target omzet harian toko.
 */
class DailySalesTarget extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'date', 'target_amount'];

    protected function casts(): array
    {
        return ['date' => 'date', 'target_amount' => 'integer'];
    }
}
