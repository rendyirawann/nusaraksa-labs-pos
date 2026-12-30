<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Penghitung nomor urut harian per tenant (nomor antrian & nota).
 */
class DailySequence extends Model
{
    protected $fillable = ['tenant_id', 'date', 'last_number'];

    protected function casts(): array
    {
        return ['date' => 'date', 'last_number' => 'integer'];
    }
}
