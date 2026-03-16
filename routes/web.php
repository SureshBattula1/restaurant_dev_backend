<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\POS\SaleController;
use App\Http\Controllers\Kitchen\OrderController;

Route::get('/', function () {
    return redirect('/pos');
});

// POS Routes
Route::middleware(['auth'])->group(function () {
    Route::prefix('pos')->name('pos.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');
        Route::post('/sales/{id}/complete', [SaleController::class, 'complete'])->name('sales.complete');
        Route::get('/sales/{id}', [SaleController::class, 'show'])->name('sales.show');
    });

    // Kitchen Routes
    Route::prefix('kitchen')->name('kitchen.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::put('/orders/{id}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
        Route::put('/order-items/{id}/status', [OrderController::class, 'updateItemStatus'])->name('items.updateStatus');
    });
});

// Receipt route - accessible without session auth (for printing)
Route::prefix('pos')->name('pos.')->group(function () {
    Route::get('/sales/{id}/receipt', [SaleController::class, 'printReceipt'])->name('sales.receipt');
});
