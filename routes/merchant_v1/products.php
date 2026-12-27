<?php

use Illuminate\Support\Facades\Route;

/*
 * Merchant API v1 — products module.
 * Loaded by routes/api.php inside the store-scoped group (prefix stores/{store}, store-access middleware).
 * Each module is its own file: editing or breaking one never touches the others.
 */

Route::get('/products', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'index'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.view')->name('stores.products.index');
Route::get('/product-options', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'options'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.view')->name('stores.products.options');
Route::post('/products', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'store'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.manage')->name('stores.products.store');
Route::get('/products/{product}', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'show'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.view')->name('stores.products.show');
Route::put('/products/{product}', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'update'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.manage')->name('stores.products.update');
Route::put('/products/{product}/stock', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'updateStock'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.manage')->name('stores.products.stock');
Route::delete('/products/{product}', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'destroy'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.manage')->name('stores.products.destroy');
