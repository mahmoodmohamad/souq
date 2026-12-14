<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::post('webhooks/payments/{gateway}', [WebhookController::class, 'handle'])->name('api.webhooks.payments');

Route::post('register', [AuthController::class, 'register'])->name('api.register');
Route::post('login', [AuthController::class, 'login'])->name('api.login');

Route::get('products', [CatalogController::class, 'products'])->name('api.products.index');
Route::get('products/{slug}', [CatalogController::class, 'product'])->name('api.products.show');
Route::get('categories', [CatalogController::class, 'categories'])->name('api.categories.index');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('me', [AuthController::class, 'me'])->name('api.me');
    Route::post('logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::get('cart', [CartController::class, 'show'])->name('api.cart.show');
    Route::post('cart', [CartController::class, 'add'])->name('api.cart.add');
    Route::patch('cart/{item}', [CartController::class, 'update'])->name('api.cart.update');
    Route::delete('cart/{item}', [CartController::class, 'remove'])->name('api.cart.remove');
    Route::post('cart/coupon', [CartController::class, 'coupon'])->name('api.cart.coupon');

    Route::post('checkout', [CheckoutController::class, 'store'])->name('api.checkout.store');

    Route::get('orders', [OrderController::class, 'index'])->name('api.orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('api.orders.show');
});
