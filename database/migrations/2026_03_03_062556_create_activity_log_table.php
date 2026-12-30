<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateActivityLogTable extends Migration
{
    public function up()
    {
        Schema::create(config('activitylog.table_name'), function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('log_name')->nullable();
            $table->string('event')->nullable(); // Memastikan kolom event juga ada
            $table->text('description');

            // ID disimpan sebagai string: user memakai UUID, sedangkan model POS
            // (order, produk, dsb.) memakai ID angka. Kolom uuid akan menolak ID angka.
            $table->string('subject_type')->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->index(['subject_type', 'subject_id'], 'subject');
            $table->string('causer_type')->nullable();
            $table->string('causer_id', 64)->nullable();
            $table->index(['causer_type', 'causer_id'], 'causer');

            $table->json('properties')->nullable();
            $table->uuid('batch_uuid')->nullable(); // Ini yang tadi bikin bentrok
            $table->timestamps();

            $table->index('log_name');
        });
    }

    public function down()
    {
        Schema::connection(config('activitylog.database_connection'))->dropIfExists(config('activitylog.table_name'));
    }
}
