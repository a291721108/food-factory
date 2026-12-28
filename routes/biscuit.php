<?php

use App\Http\Controllers\Biscuit\DashboardController;
use App\Http\Controllers\Biscuit\DailyManagementController;
use App\Http\Controllers\Biscuit\QualityInspectionController;
use App\Http\Controllers\Biscuit\PendingModuleController;
use App\Http\Controllers\Biscuit\MaterialInboundController;
use App\Http\Controllers\Biscuit\MasterDataController;
use App\Http\Controllers\Biscuit\SalesOrderController;
use App\Http\Controllers\Biscuit\StockController;
use Illuminate\Support\Facades\Route;

// The sole biscuit route file. Load once from routes/web.php (web / CSRF).
// Local/testing permit development before login is wired. Other environments require login.
Route::prefix('biscuit')->name('biscuit.')
    ->middleware(app()->environment('local', 'testing') ? [] : ['auth'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('orders', [SalesOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create', [SalesOrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [SalesOrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}/edit', [SalesOrderController::class, 'edit'])->whereNumber('order')->name('orders.edit');
        Route::put('orders/{order}', [SalesOrderController::class, 'update'])->whereNumber('order')->name('orders.update');
        Route::post('orders/{order}/cancel', [SalesOrderController::class, 'cancel'])->whereNumber('order')->name('orders.cancel');
        Route::get('orders/{order}', [SalesOrderController::class, 'show'])->whereNumber('order')->name('orders.show');

        Route::get('inbound', [MaterialInboundController::class, 'index'])->name('inbound.index');
        Route::get('inbound/create', [MaterialInboundController::class, 'create'])->name('inbound.create');
        Route::post('inbound', [MaterialInboundController::class, 'store'])->name('inbound.store');
        Route::get('inbound/{receipt}', [MaterialInboundController::class, 'show'])->name('inbound.show');
        Route::post('inbound/{receipt}/reverse', [MaterialInboundController::class, 'reverse'])->name('inbound.reverse');

        Route::get('stock', [StockController::class, 'index'])->name('stock.index');
        Route::get('stock-log', [StockController::class, 'logs'])->name('stock.logs');

        foreach (['material', 'recipe', 'product'] as $kind) {
            Route::get($kind, [MasterDataController::class, 'index'])->name($kind . '.index');
            Route::get($kind . '/create', [MasterDataController::class, 'create'])->name($kind . '.create');
            Route::post($kind, [MasterDataController::class, 'store'])->name($kind . '.store');
            Route::get($kind . '/{id}/edit', [MasterDataController::class, 'edit'])->whereNumber('id')->name($kind . '.edit');
            Route::put($kind . '/{id}', [MasterDataController::class, 'update'])->whereNumber('id')->name($kind . '.update');
        }
        Route::get('daily', [DailyManagementController::class, 'index'])->name('daily.index');
        Route::get('daily/create', [DailyManagementController::class, 'create'])->name('daily.create');
        Route::post('daily', [DailyManagementController::class, 'store'])->name('daily.store');
        Route::get('daily/{id}', [DailyManagementController::class, 'show'])->whereNumber('id')->name('daily.show');
        Route::post('daily/{id}/void', [DailyManagementController::class, 'voidRecord'])->whereNumber('id')->name('daily.void');

        Route::get('quality', [QualityInspectionController::class, 'index'])->name('quality.index');
        Route::get('quality/create', [QualityInspectionController::class, 'create'])->name('quality.create');
        Route::post('quality', [QualityInspectionController::class, 'store'])->name('quality.store');
        Route::get('quality/{id}', [QualityInspectionController::class, 'show'])->whereNumber('id')->name('quality.show');
        Route::post('quality/{id}/void', [QualityInspectionController::class, 'voidRecord'])->whereNumber('id')->name('quality.void');

        // Pending pages use explicit URLs. Replace each controller action as the module is implemented.
        foreach (['production', 'shipment', 'baking', 'energy', 'labor', 'equipment', 'sanitation', 'invoice'] as $module) {
            Route::get($module, [PendingModuleController::class, 'index'])->name($module . '.index');
            Route::get($module . '/create', [PendingModuleController::class, 'create'])->name($module . '.create');
            Route::post($module, [PendingModuleController::class, 'store'])->name($module . '.store');
        }
        Route::get('trace', [PendingModuleController::class, 'trace'])->name('trace.index');
    });
