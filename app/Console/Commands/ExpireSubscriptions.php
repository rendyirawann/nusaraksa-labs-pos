<?php

namespace App\Console\Commands;

use App\Services\TenantService;
use Illuminate\Console\Command;

/**
 * Tandai toko yang masa coba / langganannya sudah lewat sebagai kedaluwarsa.
 * Dijadwalkan harian di routes/console.php.
 */
class ExpireSubscriptions extends Command
{
    protected $signature = 'subscriptions:expire';

    protected $description = 'Tandai toko yang masa aktifnya sudah habis sebagai kedaluwarsa';

    public function handle(TenantService $tenants): int
    {
        $count = $tenants->expireOverdue();

        $this->info("{$count} toko ditandai kedaluwarsa.");

        return self::SUCCESS;
    }
}
