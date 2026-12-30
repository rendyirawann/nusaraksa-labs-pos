<?php

namespace App\Services\Pos;

use App\Models\DailySequence;
use Illuminate\Support\Facades\DB;

/**
 * Nomor urut harian per tenant. Baris penghitung dikunci (SELECT ... FOR UPDATE)
 * sehingga dua kasir yang menyimpan bersamaan tidak mendapat nomor yang sama.
 * Wajib dipanggil di dalam DB::transaction().
 */
class SequenceService
{
    public function next(int $tenantId): int
    {
        $date = now()->toDateString();

        DB::table('daily_sequences')->insertOrIgnore([
            'tenant_id' => $tenantId,
            'date' => $date,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        /** @var DailySequence $row */
        $row = DailySequence::query()
            ->where('tenant_id', $tenantId)
            ->whereDate('date', $date)
            ->lockForUpdate()
            ->firstOrFail();

        $row->increment('last_number');

        return $row->last_number;
    }
}
