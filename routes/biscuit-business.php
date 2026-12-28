<?php

use App\Http\Controllers\Biscuit\MaterialInboundController;
use App\Http\Controllers\Biscuit\MasterDataController;
use App\Http\Controllers\Biscuit\SalesOrderController;
use App\Http\Controllers\Biscuit\StockController;
use Illuminate\Support\Facades\Route;

// Register BEFORE routes/biscuit-preview.php, under routes/web.php (web/CSRF).
// Local/testing permit development before login is wired. Other environments require login.
Route::prefix('biscuit-preview')->name('biscuit.business.')
    ->middleware(app()->environment('local', 'testing') ? [] : ['auth'])
    ->group(function () {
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
            Route::get($kind, [MasterDataController::class, 'index'])->defaults('kind', $kind)->name($kind . '.index');
            Route::get($kind . '/create', [MasterDataController::class, 'create'])->defaults('kind', $kind)->name($kind . '.create');
            Route::post($kind, [MasterDataController::class, 'store'])->defaults('kind', $kind)->name($kind . '.store');
            Route::get($kind . '/{id}/edit', [MasterDataController::class, 'edit'])->defaults('kind', $kind)->whereNumber('id')->name($kind . '.edit');
            Route::put($kind . '/{id}', [MasterDataController::class, 'update'])->defaults('kind', $kind)->whereNumber('id')->name($kind . '.update');
        }
    });
