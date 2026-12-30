<?php

use App\Http\Controllers\Backend\Platform\PlanController;
use App\Http\Controllers\Backend\Platform\SubscriptionController;
use App\Http\Controllers\Backend\Platform\TenantController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Panel platform (Superadmin)
|--------------------------------------------------------------------------
| Kelola toko pelanggan, paket, dan pengajuan langganan. Dimuat dari
| routes/web.php di dalam grup auth.
*/

Route::prefix('admin/platform')->name('platform.')->group(function () {

    Route::middleware('can:view_tenants')->group(function () {
        Route::get('toko/data', [TenantController::class, 'data'])->middleware('throttle:web')->name('tenants.data');
        Route::post('toko/{tenant}/operasikan', [TenantController::class, 'operate'])->middleware('throttle:write')->name('tenants.operate');
        Route::post('toko/keluar', [TenantController::class, 'leave'])->middleware('throttle:write')->name('tenants.leave');
        Route::post('toko/{tenant}/aktivasi', [TenantController::class, 'activate'])->middleware('throttle:write')->name('tenants.activate');
        Route::post('toko/{tenant}/status', [TenantController::class, 'status'])->middleware('throttle:write')->name('tenants.status');
        Route::resource('toko', TenantController::class)->only(['index', 'store', 'show', 'update', 'destroy'])
            ->parameters(['toko' => 'tenant'])->names('tenants')->middleware('throttle:write');
    });

    Route::middleware('can:view_plans')->group(function () {
        Route::get('paket/data', [PlanController::class, 'data'])->middleware('throttle:web')->name('plans.data');
        Route::resource('paket', PlanController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['paket' => 'plan'])->names('plans')->middleware('throttle:write');
    });

    Route::middleware('can:view_subscriptions')->group(function () {
        Route::get('langganan', [SubscriptionController::class, 'index'])->middleware('throttle:web')->name('subscriptions.index');
        Route::get('langganan/data', [SubscriptionController::class, 'data'])->middleware('throttle:web')->name('subscriptions.data');
        Route::post('langganan/{subscription}/setujui', [SubscriptionController::class, 'approve'])->middleware('throttle:write')->name('subscriptions.approve');
        Route::post('langganan/{subscription}/tolak', [SubscriptionController::class, 'reject'])->middleware('throttle:write')->name('subscriptions.reject');
    });
});
