<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Biscuit\FoundationController;
use App\Http\Controllers\Biscuit\LedgerController;
use App\Http\Controllers\Biscuit\OrderController;
use App\Http\Controllers\Biscuit\InboundController;
use App\Http\Controllers\Biscuit\StockController;
use App\Http\Controllers\Biscuit\ProductionController;
use App\Http\Controllers\Biscuit\ShipmentController;
use App\Http\Controllers\Biscuit\TraceController;
use App\Http\Controllers\Biscuit\SummaryController;
use App\Http\Controllers\Biscuit\FoundationAuthController;
use App\Http\Middleware\BiscuitRequireAuth;

// Load once from routes/web.php. Never also load old preview/business route files.
Route::prefix('biscuit')->name('biscuit.')->group(function () {
    Route::get('login',[FoundationAuthController::class,'show'])->name('login');
    Route::post('login',[FoundationAuthController::class,'login'])->middleware('throttle:6,1')->name('login.submit');
    Route::get('trace/s/{code}',[TraceController::class,'scan'])->where('code','[A-Fa-f0-9]{32}')->middleware('throttle:120,1')->name('trace.scan');
    Route::get('trace/s/{code}/photo/{asset}',[TraceController::class,'publicPhoto'])->where(['code'=>'[A-Fa-f0-9]{32}','asset'=>'[a-z0-9-]{1,80}'])->middleware('throttle:180,1')->name('trace.publicPhoto');
    Route::middleware(BiscuitRequireAuth::class)->group(function () {
        Route::get('/',[SummaryController::class,'dashboard'])->name('dashboard');
        Route::get('summary',[SummaryController::class,'index'])->name('summary.index');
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
        Route::get('inbound',[InboundController::class,'index'])->name('inbound.index');
        Route::get('inbound/create',[InboundController::class,'create'])->name('inbound.create');
        Route::post('inbound',[InboundController::class,'store'])->name('inbound.store');
        Route::get('inbound/{id}',[InboundController::class,'show'])->whereNumber('id')->name('inbound.show');
        Route::patch('inbound/{id}/reverse',[InboundController::class,'reverse'])->whereNumber('id')->name('inbound.reverse');
        Route::get('inbound/{id}/photo/{index}',[InboundController::class,'photo'])->whereNumber(['id','index'])->name('inbound.photo');
        Route::get('inbound/{id}/report',[InboundController::class,'report'])->whereNumber('id')->name('inbound.report');
        Route::get('production',[ProductionController::class,'index'])->name('production.index');
        Route::get('production/create',[ProductionController::class,'create'])->name('production.create');
        Route::post('production',[ProductionController::class,'store'])->name('production.store');
        Route::get('production/{id}',[ProductionController::class,'show'])->whereNumber('id')->name('production.show');
        Route::get('production/{id}/photo/{group}/{index}',[ProductionController::class,'photo'])->whereNumber(['id','index'])->where('group','[a-z0-9-]+')->name('production.photo');
        Route::patch('production/{id}/reverse',[ProductionController::class,'reverse'])->whereNumber('id')->name('production.reverse');
        Route::post('production/{id}/ledger',[ProductionController::class,'linkLedger'])->whereNumber('id')->name('production.ledger');
        Route::get('shipment',[ShipmentController::class,'index'])->name('shipment.index');
        Route::get('shipment/create',[ShipmentController::class,'create'])->name('shipment.create');
        Route::post('shipment',[ShipmentController::class,'store'])->name('shipment.store');
        Route::get('shipment/{id}',[ShipmentController::class,'show'])->whereNumber('id')->name('shipment.show');
        Route::patch('shipment/{id}/logistics',[ShipmentController::class,'logistics'])->whereNumber('id')->name('shipment.logistics');
        Route::patch('shipment/{id}/reverse',[ShipmentController::class,'reverse'])->whereNumber('id')->name('shipment.reverse');
        Route::get('trace',[TraceController::class,'index'])->name('trace.index');
        Route::get('trace/batch/{id}',[TraceController::class,'batch'])->whereNumber('id')->name('trace.batch');
        Route::post('trace/batch/{id}/generate',[TraceController::class,'generate'])->whereNumber('id')->name('trace.generate');
        Route::post('trace/batch/{id}/action',[TraceController::class,'action'])->whereNumber('id')->name('trace.action');
        Route::get('trace/batch/{id}/print/{event}',[TraceController::class,'printPage'])->whereNumber(['id','event'])->name('trace.print');
        Route::get('trace/production/{id}',[TraceController::class,'detail'])->whereNumber('id')->name('trace.detail');
        Route::get('trace/raw/{id}',[TraceController::class,'raw'])->whereNumber('id')->name('trace.raw');
        Route::get('trace/batch/{id}/publication',[TraceController::class,'publication'])->whereNumber('id')->name('trace.publication');
        Route::post('trace/batch/{id}/publication',[TraceController::class,'publish'])->whereNumber('id')->name('trace.publish');
        Route::get('stock',[StockController::class,'index'])->name('stock.index');
        Route::get('stock/logs',[StockController::class,'logs'])->name('stock.logs');
        Route::get('stock/{id}',[StockController::class,'show'])->whereNumber('id')->name('stock.show');
        Route::post('stock/{id}/adjust',[StockController::class,'adjust'])->whereNumber('id')->name('stock.adjust');
        Route::patch('stock/{id}/quality',[StockController::class,'quality'])->whereNumber('id')->name('stock.quality');
        Route::get('product/{id}/image',[FoundationController::class,'image'])->whereNumber('id')->name('product.image');
    });
});
