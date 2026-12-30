<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel `bans` dari paket cybercog/laravel-ban memakai bigint untuk ID model,
 * padahal user memakai UUID. Tanpa perbaikan ini, menonaktifkan user gagal
 * di PostgreSQL karena UUID tidak bisa dimasukkan ke kolom bigint.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bans')) {
            return;
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE bans ALTER COLUMN bannable_id TYPE varchar(64) USING bannable_id::varchar');
            DB::statement('ALTER TABLE bans ALTER COLUMN created_by_id TYPE varchar(64) USING created_by_id::varchar');
        } elseif (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE bans MODIFY bannable_id VARCHAR(64) NOT NULL');
            DB::statement('ALTER TABLE bans MODIFY created_by_id VARCHAR(64) NULL');
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: mengubah kembali ke bigint akan merusak data UUID.
    }
};
