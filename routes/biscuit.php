<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Biscuit\FoundationController;
use App\Http\Controllers\Biscuit\FoundationAuthController;
use App\Http\Middleware\BiscuitRequireAuth;

// Load once from routes/web.php. Never also load old preview/business route files.
Route::prefix('biscuit')->name('biscuit.')->group(function () {
    Route::get('login',[FoundationAuthController::class,'show'])->name('login');
    Route::post('login',[FoundationAuthController::class,'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::middleware(BiscuitRequireAuth::class)->group(function () {
        Route::get('/',[FoundationController::class,'dashboard'])->name('dashboard');
        Route::post('logout',[FoundationAuthController::class,'logout'])->name('logout');
        foreach (['customer','material','product'] as $kind) {
            Route::get($kind,[FoundationController::class,'index'])->defaults('kind',$kind)->name($kind.'.index');
            Route::get($kind.'/create',[FoundationController::class,'create'])->defaults('kind',$kind)->name($kind.'.create');
            Route::post($kind,[FoundationController::class,'store'])->defaults('kind',$kind)->name($kind.'.store');
            Route::get($kind.'/{id}',[FoundationController::class,'show'])->whereNumber('id')->defaults('kind',$kind)->name($kind.'.show');
            Route::get($kind.'/{id}/edit',[FoundationController::class,'edit'])->whereNumber('id')->defaults('kind',$kind)->name($kind.'.edit');
            Route::put($kind.'/{id}',[FoundationController::class,'update'])->whereNumber('id')->defaults('kind',$kind)->name($kind.'.update');
            Route::patch($kind.'/{id}/status',[FoundationController::class,'status'])->whereNumber('id')->defaults('kind',$kind)->name($kind.'.status');
        }
        Route::get('product/{id}/image',[FoundationController::class,'image'])->whereNumber('id')->name('product.image');
    });
});
