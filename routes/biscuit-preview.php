<?php

use App\Http\Controllers\BiscuitPreview\PreviewController;
use Illuminate\Support\Facades\Route;

// 本组路由应从 routes/web.php 加载（使用 web/session/CSRF 中间件）。
Route::prefix('biscuit-preview')->name('biscuit.preview.')->group(function () {
    Route::get('/', [PreviewController::class, 'page'])->name('home');
    Route::get('/{page}/create', [PreviewController::class, 'create'])->name('create');
    Route::post('/{page}', [PreviewController::class, 'store'])->name('store');
    Route::get('/{page}', [PreviewController::class, 'page'])->name('page');
});
