<?php

use App\Http\Controllers\AdminOrderController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

// ─── Guest only ─────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    // OWASP A04 — throttle: max 6 attempts per minute
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1');
});

// ─── Authenticated (any role) ────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    // Products
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

    // My Orders
    Route::get('/my-orders', [OrderController::class, 'index'])->name('orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::post('/orders/{order}/detail', [OrderController::class, 'updateDetail'])->name('orders.updateDetail');
    Route::post('/orders/{order}/address', [OrderController::class, 'saveAddress'])->name('orders.saveAddress');
});

// ─── Admin only ──────────────────────────────────────────────────────────────
Route::middleware(['auth', \App\Http\Middleware\EnsureIsAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::post('/orders/bulk-approve', [AdminOrderController::class, 'bulkApprove'])->name('orders.bulkApprove');
});

// ─── Default redirect ────────────────────────────────────────────────────────
Route::get('/', fn () => redirect()->route('login'));
