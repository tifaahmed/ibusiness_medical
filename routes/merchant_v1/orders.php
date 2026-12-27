<?php

use Illuminate\Support\Facades\Route;

/*
 * Merchant API v1 — orders module.
 * Loaded by routes/api.php inside the store-scoped group (prefix stores/{store}, store-access middleware).
 * Each module is its own file: editing or breaking one never touches the others.
 */

Route::get('/orders', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'index'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.view')->name('stores.orders.index');
Route::get('/orders/{order}', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'show'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.view')->name('stores.orders.show');
Route::get('/orders/{order}/print', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'print'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.view')->name('stores.orders.print');
Route::patch('/orders/{order}/mark', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'mark'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.view')->name('stores.orders.mark');
Route::post('/orders/{order}/accept', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'accept'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.manage')->name('stores.orders.accept');
Route::post('/orders/{order}/reject', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'reject'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.manage')->name('stores.orders.reject');
Route::post('/orders/{order}/prepare', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'prepare'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.manage')->name('stores.orders.prepare');
Route::post('/orders/{order}/ship', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'ship'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.manage')->name('stores.orders.ship');
Route::post('/orders/{order}/request-courier', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'requestCourier'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.manage')->middleware('throttle:20,1,api.merchant.orders.request-courier')->name('stores.orders.request-courier');
Route::patch('/orders/{order}/status', [\App\Http\Controllers\Api\Merchant\V1\MerchantOrderController::class, 'updateStatus'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':orders.manage')->name('stores.orders.status');
