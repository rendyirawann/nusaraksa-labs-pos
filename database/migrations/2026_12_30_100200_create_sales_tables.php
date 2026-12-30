<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Transaksi: shift kasir, pesanan beserta itemnya, nomor urut harian,
 * pengeluaran, dan target penjualan harian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('open');
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->unsignedBigInteger('opening_cash')->default(0);
            // Diisi saat tutup shift.
            $table->unsignedBigInteger('expected_cash')->nullable();
            $table->unsignedBigInteger('actual_cash')->nullable();
            $table->bigInteger('cash_difference')->nullable();
            $table->unsignedBigInteger('total_sales')->default(0);
            $table->unsignedBigInteger('cash_sales')->default(0);
            $table->unsignedBigInteger('non_cash_sales')->default(0);
            $table->unsignedBigInteger('cash_expenses')->default(0);
            $table->unsignedInteger('total_orders')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'opened_at']);
        });

        // Penghitung nomor antrian & nomor nota per tenant per hari (dikunci saat dipakai).
        Schema::create('daily_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();

            $table->unique(['tenant_id', 'date']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('dining_table_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('promo_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_no', 40);
            $table->unsignedInteger('queue_number');
            $table->string('customer_name', 120)->nullable();
            $table->string('order_type', 20)->default('dine_in');
            $table->string('status', 20)->default('pending');
            $table->string('payment_status', 20)->default('unpaid');
            $table->string('payment_method', 20)->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('tax')->default(0);
            $table->unsignedBigInteger('service_charge')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);
            $table->unsignedBigInteger('change_amount')->default(0);
            $table->text('notes')->nullable();
            $table->string('source', 20)->default('web');
            // Kunci idempoten dari aplikasi mobile (transaksi offline yang disinkron ulang).
            $table->string('client_txn_id', 64)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'invoice_no']);
            $table->unique(['tenant_id', 'client_txn_id']);
            $table->index(['tenant_id', 'created_at']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'payment_status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // Salinan nama & harga saat transaksi, agar laporan tidak berubah saat produk diedit.
            $table->string('product_name', 120);
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->json('addons')->nullable();
            $table->unsignedBigInteger('addons_total')->default(0);
            $table->unsignedBigInteger('unit_cost')->default(0);
            $table->unsignedBigInteger('subtotal');
            $table->string('notes')->nullable();
            $table->string('kitchen_status', 20)->default('queued');
            $table->timestamps();

            $table->index(['order_id', 'kitchen_status']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 40);
            $table->string('description');
            $table->unsignedBigInteger('amount');
            // true bila uangnya diambil dari laci kas shift yang sedang berjalan.
            $table->boolean('from_cash_drawer')->default(false);
            $table->date('spent_at');
            $table->timestamps();

            $table->index(['tenant_id', 'spent_at']);
        });

        Schema::create('daily_sales_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('target_amount');
            $table->timestamps();

            $table->unique(['tenant_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_sales_targets');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('daily_sequences');
        Schema::dropIfExists('shifts');
    }
};
