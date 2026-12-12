<?php

use App\Http\Controllers\Admin\AdminAuditLogController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminReportController;
use App\Http\Controllers\Admin\AdminTableController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Barista\BaristaController;
use App\Http\Controllers\Cashier\CashierController;
use App\Http\Controllers\Customer\CustomerOrderController;
use App\Http\Controllers\Customer\OrderTrackingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Customer Routes (No authentication required)
|--------------------------------------------------------------------------
*/
Route::get('/', function () {
    return redirect()->route('customer.menu');
})->name('home');

Route::get('/menu', [CustomerOrderController::class, 'menu'])->name('customer.menu');
Route::get('/meja/{tableToken}', [CustomerOrderController::class, 'menu'])->name('customer.menu.table');
Route::get('/api/products/{id}', [CustomerOrderController::class, 'productDetail'])->name('customer.product.detail');
Route::post('/checkout', [CustomerOrderController::class, 'checkout'])->name('customer.checkout');

// Tracking with unique secure token
Route::get('/pesanan/lacak/{token}', [OrderTrackingController::class, 'show'])->name('customer.tracking');
Route::get('/pesanan/lacak/{token}/status', [OrderTrackingController::class, 'statusJson'])->name('customer.tracking.status');
Route::post('/pesanan/lacak/{token}/items/{itemId}/replace', [OrderTrackingController::class, 'submitReplacement'])->name('customer.tracking.replace');
Route::get('/pesanan/lacak/{token}/nota', [OrderTrackingController::class, 'downloadReceipt'])->name('customer.receipt.download');
Route::get('/pesanan/lacak/{token}/nota/cetak', [OrderTrackingController::class, 'printReceipt'])->name('customer.receipt.print');

/*
|--------------------------------------------------------------------------
| Staff Authentication Routes
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

/*
|--------------------------------------------------------------------------
| Cashier Routes (Cashier & Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:cashier,admin'])->prefix('kasir')->name('cashier.')->group(function () {
    Route::get('/', [CashierController::class, 'index'])->name('dashboard');
    Route::get('/orders-hash', [CashierController::class, 'ordersHash'])->name('orders-hash');
    Route::get('/pesanan/baru', [CashierController::class, 'create'])->name('create');
    Route::post('/pesanan', [CashierController::class, 'store'])->name('store');
    Route::get('/pesanan/{id}', [CashierController::class, 'show'])->name('show');
    Route::post('/pesanan/{id}/verifikasi-pembayaran', [CashierController::class, 'verifyPayment'])->name('verify-payment');
    Route::post('/pesanan/{id}/items/{itemId}/ganti-menu', [CashierController::class, 'assistReplacement'])->name('assist-replacement');
    Route::post('/pesanan/{id}/batal', [CashierController::class, 'cancelOrder'])->name('cancel');

    // Menu Availability Management for Cashier
    Route::get('/menu', [CashierController::class, 'menu'])->name('menu');
    Route::post('/menu/{id}/toggle-availability', [CashierController::class, 'toggleProductAvailability'])->name('menu.toggle');
    Route::post('/menu/options/{id}/toggle-availability', [CashierController::class, 'toggleOptionAvailability'])->name('menu.option.toggle');
});

/*
|--------------------------------------------------------------------------
| Barista Routes (Barista & Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:barista,admin'])->prefix('barista')->name('barista.')->group(function () {
    Route::get('/', [BaristaController::class, 'queue'])->name('queue');
    Route::get('/queue-hash', [BaristaController::class, 'queueHash'])->name('queue-hash');
    Route::get('/queue-json', [BaristaController::class, 'queueJson'])->name('queue-json');
    Route::post('/items/{itemId}/status', [BaristaController::class, 'updateItemStatus'])->name('item-status');
    Route::post('/pesanan/{id}/status', [BaristaController::class, 'updateOrderStatus'])->name('order-status');
    Route::post('/items/{itemId}/kendala', [BaristaController::class, 'reportProblem'])->name('report-problem');
});

/*
|--------------------------------------------------------------------------
| Admin Routes (Admin Only)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard-hash', [AdminDashboardController::class, 'dashboardHash'])->name('dashboard-hash');

    // Products
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/products/create', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/products/{id}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/products/{id}', [AdminProductController::class, 'update'])->name('products.update');
    Route::post('/products/{id}/toggle-availability', [AdminProductController::class, 'toggleAvailability'])->name('products.toggle');
    Route::delete('/products/{id}', [AdminProductController::class, 'destroy'])->name('products.destroy');

    // Categories
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{id}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{id}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // Tables & QR
    Route::get('/tables', [AdminTableController::class, 'index'])->name('tables.index');
    Route::post('/tables', [AdminTableController::class, 'store'])->name('tables.store');
    Route::put('/tables/{id}', [AdminTableController::class, 'update'])->name('tables.update');
    Route::post('/tables/{id}/regenerate-qr', [AdminTableController::class, 'regenerateQr'])->name('tables.regenerate-qr');
    Route::get('/tables/{id}/print-qr', [AdminTableController::class, 'printQr'])->name('tables.print-qr');
    Route::get('/tables/{id}/download-qr', [AdminTableController::class, 'downloadQr'])->name('tables.download-qr');
    Route::delete('/tables/{id}', [AdminTableController::class, 'destroy'])->name('tables.destroy');

    // Users
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{id}', [AdminUserController::class, 'update'])->name('users.update');
    Route::delete('/users/{id}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // Reports
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [AdminReportController::class, 'exportCsv'])->name('reports.export');

    // Audit Logs
    Route::get('/audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs.index');
});
