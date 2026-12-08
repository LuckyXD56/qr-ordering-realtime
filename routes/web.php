<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductOptionController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\TableController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashierController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ShiftController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/menu/{qr_token}', [MenuController::class, 'index'])->name('menu.index');
Route::post('/menu/{qr_token}/checkout', [MenuController::class, 'checkout'])->middleware('throttle:30,1')->name('menu.checkout');

Route::middleware(['auth'])->group(function () {

    // Kitchen Routes (Admin and Kitchen can access)
    Route::middleware(['role:kitchen'])->group(function () {
        Route::get('/kitchen', [KitchenController::class, 'index'])->name('kitchen.index');
        Route::post('/kitchen/orders/{order}/status', [KitchenController::class, 'updateStatus'])->name('kitchen.update-status');
    });

    Route::prefix('admin')->group(function () {

        // Cashier Routes (Admin and Cashier can access)
        Route::middleware(['role:cashier'])->group(function () {
            Route::get('cashier', [CashierController::class, 'index'])->name('cashier.index');
            Route::post('cashier/{table}/checkout', [CashierController::class, 'checkout'])->name('cashier.checkout');
            Route::post('cashier/merge', [CashierController::class, 'merge'])->name('cashier.merge');
            Route::post('cashier/{table}/split-table', [CashierController::class, 'splitTable'])->name('cashier.split-table');
            Route::post('cashier/{table}/split-bill', [CashierController::class, 'splitBill'])->name('cashier.split-bill');
            Route::get('cashier/invoice/{invoice}', [CashierController::class, 'showInvoice'])->name('cashier.invoice');

            Route::get('shifts', [ShiftController::class, 'index'])->name('shifts.index');
            Route::post('shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
            Route::post('shifts/{shift}/close', [ShiftController::class, 'close'])->name('shifts.close');
        });

        // Admin-only Routes
        Route::middleware(['role:admin'])->group(function () {
            Route::post('tables/{table}/generate-qr', [TableController::class, 'generateQr'])->name('tables.generate-qr');
            Route::resource('tables', TableController::class)->only(['index', 'store', 'update', 'destroy']);

            Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
            Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('products', ProductController::class)->except(['show']);
            Route::resource('options', ProductOptionController::class)->only(['index', 'store', 'update', 'destroy']);

            Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
            Route::post('inventory', [InventoryController::class, 'store'])->name('inventory.store');
            Route::put('inventory/{ingredient}', [InventoryController::class, 'update'])->name('inventory.update');
            Route::delete('inventory/{ingredient}', [InventoryController::class, 'destroy'])->name('inventory.destroy');
            Route::post('inventory/{ingredient}/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
        });
    });
});
