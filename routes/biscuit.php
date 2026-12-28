<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Biscuit\FoundationController;
use App\Http\Controllers\Biscuit\LedgerController;
use App\Http\Controllers\Biscuit\OrderController;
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
        foreach (['baking','quality','energy','labor','equipment','sanitation','invoice'] as $ledger) {
            $path='ledger/'.$ledger;
            $name='ledger.'.$ledger.'.';
            Route::get($path,[LedgerController::class,'index'])->defaults('ledger',$ledger)->name($name.'index');
            Route::get($path.'/create',[LedgerController::class,'create'])->defaults('ledger',$ledger)->name($name.'create');
            Route::post($path,[LedgerController::class,'store'])->defaults('ledger',$ledger)->name($name.'store');
            Route::get($path.'/{id}',[LedgerController::class,'show'])->whereNumber('id')->defaults('ledger',$ledger)->name($name.'show');
            Route::get($path.'/{id}/edit',[LedgerController::class,'edit'])->whereNumber('id')->defaults('ledger',$ledger)->name($name.'edit');
            Route::put($path.'/{id}',[LedgerController::class,'update'])->whereNumber('id')->defaults('ledger',$ledger)->name($name.'update');
            if (in_array($ledger,['quality','invoice'],true)) Route::get($path.'/{id}/attachment',[LedgerController::class,'attachment'])->whereNumber('id')->defaults('ledger',$ledger)->name($name.'attachment');
        }
        Route::get('order',[OrderController::class,'index'])->name('order.index');
        Route::get('order/create',[OrderController::class,'create'])->name('order.create');
        Route::post('order',[OrderController::class,'store'])->name('order.store');
        Route::get('order/{id}',[OrderController::class,'show'])->whereNumber('id')->name('order.show');
        Route::get('order/{id}/edit',[OrderController::class,'edit'])->whereNumber('id')->name('order.edit');
        Route::put('order/{id}',[OrderController::class,'update'])->whereNumber('id')->name('order.update');
        Route::patch('order/{id}/cancel',[OrderController::class,'cancel'])->whereNumber('id')->name('order.cancel');
        Route::get('product/{id}/image',[FoundationController::class,'image'])->whereNumber('id')->name('product.image');
    });
});
