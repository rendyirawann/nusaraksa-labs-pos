<?php

use App\Http\Controllers\Backend\Pos\BillingController;
use App\Http\Controllers\Backend\Pos\CashierController;
use App\Http\Controllers\Backend\Pos\CategoryController;
use App\Http\Controllers\Backend\Pos\CustomerController;
use App\Http\Controllers\Backend\Pos\DiningTableController;
use App\Http\Controllers\Backend\Pos\ExpenseController;
use App\Http\Controllers\Backend\Pos\IngredientController;
use App\Http\Controllers\Backend\Pos\KitchenController;
use App\Http\Controllers\Backend\Pos\OrderController;
use App\Http\Controllers\Backend\Pos\ProductController;
use App\Http\Controllers\Backend\Pos\PromoController;
use App\Http\Controllers\Backend\Pos\ReportController;
use App\Http\Controllers\Backend\Pos\ShiftController;
use App\Http\Controllers\Backend\Pos\StaffController;
use App\Http\Controllers\Backend\Pos\StockMovementController;
use App\Http\Controllers\Backend\Pos\StoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Panel toko (POS)
|--------------------------------------------------------------------------
| Dimuat dari routes/web.php di dalam grup auth. Semua route di sini
| memakai toko aktif (middleware tenant). Pembacaan memakai limiter "web",
| penulisan "write", polling "poll" — semuanya dihitung per route.
*/

Route::prefix('admin')->name('pos.')->middleware(['tenant'])->group(function () {

    // Langganan & profil toko tetap bisa dibuka walau masa aktif habis.
    Route::middleware('throttle:web')->group(function () {
        Route::get('toko/langganan', [BillingController::class, 'index'])->middleware('can:view_billing')->name('billing.index');
        Route::get('toko/profil', [StoreController::class, 'edit'])->middleware('can:manage_store_settings')->name('store.edit');
    });
    Route::middleware('throttle:write')->group(function () {
        Route::post('toko/langganan', [BillingController::class, 'store'])->middleware('can:view_billing')->name('billing.store');
        Route::put('toko/profil', [StoreController::class, 'update'])->middleware('can:manage_store_settings')->name('store.update');
    });

    Route::middleware('subscribed')->group(function () {

        // --- Kasir ---
        Route::middleware(['module:kasir'])->group(function () {
            Route::get('kasir', [CashierController::class, 'index'])->middleware(['can:view_kasir', 'throttle:web'])->name('cashier');
            Route::get('kasir/produk', [CashierController::class, 'catalog'])->middleware(['can:view_kasir', 'throttle:poll'])->name('cashier.catalog');
            Route::get('kasir/pesanan-berjalan', [CashierController::class, 'running'])->middleware(['can:view_kasir', 'throttle:poll'])->name('cashier.running');
            Route::get('kasir/pelanggan', [CashierController::class, 'customers'])->middleware(['can:view_kasir', 'throttle:poll'])->name('cashier.customers');
            Route::middleware('throttle:write')->group(function () {
                Route::post('kasir/pratinjau', [CashierController::class, 'preview'])->name('cashier.preview');
                Route::post('kasir/pesanan', [CashierController::class, 'store'])->name('cashier.store');
                Route::post('kasir/pesanan/{order}/item', [CashierController::class, 'addItems'])->name('cashier.add-items');
                Route::post('kasir/pesanan/{order}/bayar', [CashierController::class, 'pay'])->name('cashier.pay');
                Route::post('kasir/pesanan/{order}/selesai', [CashierController::class, 'complete'])->middleware('can:order.pay')->name('cashier.complete');
                Route::post('kasir/pesanan/{order}/batal', [CashierController::class, 'cancel'])->name('cashier.cancel');
            });

            // --- Pesanan (riwayat) ---
            Route::middleware(['can:view_orders', 'throttle:web'])->group(function () {
                Route::get('pesanan', [OrderController::class, 'index'])->name('orders.index');
                Route::get('pesanan/data', [OrderController::class, 'data'])->name('orders.data');
                Route::get('pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
                Route::get('pesanan/{order}/struk', [OrderController::class, 'receipt'])->name('orders.receipt');
            });

            // --- Shift ---
            Route::middleware('can:shift.operate')->group(function () {
                Route::get('shift', [ShiftController::class, 'index'])->middleware('throttle:web')->name('shifts.index');
                Route::get('shift/data', [ShiftController::class, 'data'])->middleware('throttle:web')->name('shifts.data');
                Route::get('shift/{shift}', [ShiftController::class, 'show'])->middleware('throttle:web')->name('shifts.show');
                Route::post('shift/buka', [ShiftController::class, 'open'])->middleware('throttle:write')->name('shifts.open');
                Route::post('shift/{shift}/tutup', [ShiftController::class, 'close'])->middleware('throttle:write')->name('shifts.close');
            });
        });

        // --- Layar dapur ---
        Route::middleware(['module:kitchen', 'can:view_kitchen'])->group(function () {
            Route::get('dapur', [KitchenController::class, 'index'])->middleware('throttle:web')->name('kitchen');
            Route::get('dapur/data', [KitchenController::class, 'data'])->middleware('throttle:poll')->name('kitchen.data');
            Route::patch('dapur/item/{item}', [KitchenController::class, 'updateItem'])->whereNumber('item')->middleware('throttle:write')->name('kitchen.item');
            Route::patch('dapur/pesanan/{order}', [KitchenController::class, 'updateOrder'])->middleware('throttle:write')->name('kitchen.order');
        });

        // --- Katalog / master data ---
        Route::middleware('can:view_data_master')->group(function () {
            Route::middleware('module:data_master')->group(function () {
                Route::get('kategori/data', [CategoryController::class, 'data'])->middleware('throttle:web')->name('categories.data');
                Route::resource('kategori', CategoryController::class)->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['kategori' => 'category'])->names('categories')->middleware('throttle:write');

                Route::get('produk/data', [ProductController::class, 'data'])->middleware('throttle:web')->name('products.data');
                Route::patch('produk/{product}/ketersediaan', [ProductController::class, 'toggle'])->middleware('throttle:write')->name('products.toggle');
                Route::resource('produk', ProductController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
                    ->parameters(['produk' => 'product'])->names('products')->middleware('throttle:write');
            });

            Route::middleware('module:tables')->group(function () {
                Route::get('meja/data', [DiningTableController::class, 'data'])->middleware('throttle:web')->name('tables.data');
                Route::resource('meja', DiningTableController::class)->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['meja' => 'table'])->names('tables')->middleware('throttle:write');
            });

            Route::middleware('module:promo')->group(function () {
                Route::get('promo/data', [PromoController::class, 'data'])->middleware('throttle:web')->name('promos.data');
                Route::resource('promo', PromoController::class)->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['promo' => 'promo'])->names('promos')->middleware('throttle:write');
            });

            Route::middleware('module:customers')->group(function () {
                Route::get('pelanggan/data', [CustomerController::class, 'data'])->middleware('throttle:web')->name('customers.data');
                Route::resource('pelanggan', CustomerController::class)->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['pelanggan' => 'customer'])->names('customers')->middleware('throttle:write');
            });
        });

        // --- Stok bahan ---
        Route::middleware(['module:inventory', 'can:view_inventory'])->group(function () {
            Route::get('bahan/data', [IngredientController::class, 'data'])->middleware('throttle:web')->name('ingredients.data');
            Route::resource('bahan', IngredientController::class)->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['bahan' => 'ingredient'])->names('ingredients')->middleware('throttle:write');

            Route::get('mutasi-stok', [StockMovementController::class, 'index'])->middleware('throttle:web')->name('stock-movements.index');
            Route::get('mutasi-stok/data', [StockMovementController::class, 'data'])->middleware('throttle:web')->name('stock-movements.data');
            Route::post('mutasi-stok', [StockMovementController::class, 'store'])->middleware('throttle:write')->name('stock-movements.store');
        });

        // --- Pengeluaran ---
        Route::middleware(['module:expenses', 'can:view_expense'])->group(function () {
            Route::get('pengeluaran/data', [ExpenseController::class, 'data'])->middleware('throttle:web')->name('expenses.data');
            Route::resource('pengeluaran', ExpenseController::class)->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['pengeluaran' => 'expense'])->names('expenses')->middleware('throttle:write');
        });

        // --- Laporan ---
        Route::middleware(['can:view_report', 'throttle:web'])->group(function () {
            Route::get('laporan/penjualan', [ReportController::class, 'sales'])->middleware('module:report_sales')->name('reports.sales');
            Route::get('laporan/penjualan/csv', [ReportController::class, 'salesCsv'])->middleware('module:report_sales')->name('reports.sales.csv');
            Route::get('laporan/produk', [ReportController::class, 'items'])->middleware('module:report_items')->name('reports.items');
            Route::get('laporan/produk/csv', [ReportController::class, 'itemsCsv'])->middleware('module:report_items')->name('reports.items.csv');
        });
        Route::post('target-harian', [ReportController::class, 'target'])->middleware(['can:sales.target', 'throttle:write'])->name('reports.target');

        // --- Staf ---
        Route::middleware(['module:staff', 'can:manage_staff'])->group(function () {
            Route::get('toko/staf/data', [StaffController::class, 'data'])->middleware('throttle:web')->name('staff.data');
            Route::resource('toko/staf', StaffController::class)->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['staf' => 'staff'])->names('staff')->middleware('throttle:write');
        });
    });
});
