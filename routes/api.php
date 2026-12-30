<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\KitchenController;
use App\Http\Controllers\Api\V1\MetaController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ShiftController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 (aplikasi Android & integrasi)
|--------------------------------------------------------------------------
|
| Token Sanctum, respons {status, message, data, meta?}. Dokumentasi:
| /api/documentation. Limiter "api" dihitung per route per user, jadi
| polling dapur tidak mengurangi kuota kasir. Lihat docs/API.md.
|
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('health', [MetaController::class, 'health'])->middleware('throttle:public')->name('health');

    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('meta', [MetaController::class, 'meta'])->name('meta');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password');

        // Semua endpoint toko: tenant aktif + masa langganan berlaku.
        Route::middleware(['tenant', 'subscribed'])->group(function () {
            Route::get('dashboard', [DashboardController::class, 'index'])->middleware('can:view_dashboard')->name('dashboard');

            Route::middleware(['can:view_report', 'module:report_sales'])->group(function () {
                Route::get('reports/sales', [DashboardController::class, 'sales'])->name('reports.sales');
                Route::get('reports/items', [DashboardController::class, 'items'])->middleware('module:report_items')->name('reports.items');
            });

            Route::middleware('module:kasir')->group(function () {
                Route::middleware('can:view_kasir')->group(function () {
                    Route::get('categories', [CatalogController::class, 'categories'])->name('categories');
                    Route::get('products', [CatalogController::class, 'products'])->name('products');
                    Route::get('tables', [CatalogController::class, 'tables'])->name('tables');
                    Route::get('customers', [CatalogController::class, 'customers'])->name('customers');
                });
                Route::patch('products/{product}/availability', [CatalogController::class, 'availability'])->middleware('can:product.manage')->name('products.availability');
                Route::post('customers', [CatalogController::class, 'storeCustomer'])->middleware('can:customer.manage')->name('customers.store');

                Route::post('orders/preview', [OrderController::class, 'preview'])->name('orders.preview');
                Route::get('orders', [OrderController::class, 'index'])->middleware('can:view_orders')->name('orders.index');
                Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
                Route::get('orders/{order}', [OrderController::class, 'show'])->middleware('can:view_orders')->name('orders.show');
                Route::post('orders/{order}/items', [OrderController::class, 'addItems'])->name('orders.items');
                Route::post('orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
                Route::post('orders/{order}/complete', [OrderController::class, 'complete'])->middleware('can:order.pay')->name('orders.complete');
                Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

                Route::middleware('can:shift.operate')->group(function () {
                    Route::get('shifts/current', [ShiftController::class, 'current'])->name('shifts.current');
                    Route::post('shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
                    Route::post('shifts/{shift}/close', [ShiftController::class, 'close'])->name('shifts.close');
                });
            });

            Route::middleware(['module:kitchen', 'can:view_kitchen'])->group(function () {
                Route::get('kitchen/orders', [KitchenController::class, 'index'])->middleware('throttle:poll')->name('kitchen.orders');
                Route::patch('kitchen/items/{item}', [KitchenController::class, 'updateItem'])->whereNumber('item')->name('kitchen.items');
                Route::patch('kitchen/orders/{order}', [KitchenController::class, 'updateOrder'])->name('kitchen.orders.update');
            });

            Route::middleware(['module:expenses', 'can:view_expense'])->group(function () {
                Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
                Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');
            });
        });
    });
});
