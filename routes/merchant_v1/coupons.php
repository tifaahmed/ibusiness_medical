<?php

use Illuminate\Support\Facades\Route;

/*
 * Merchant API v1 — coupons module.
 * Loaded by routes/api.php inside the store-scoped group (prefix stores/{store}, store-access middleware).
 * Each module is its own file: editing or breaking one never touches the others.
 */

Route::middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':coupons.manage')->group(function () {
    $coupons = \App\Http\Controllers\Api\Merchant\V1\MerchantCouponController::class;
    Route::get('/coupon-products', [$coupons, 'products'])->name('stores.coupons.products');
    Route::get('/coupons', [$coupons, 'index'])->name('stores.coupons.index');
    Route::get('/coupons/{coupon}', [$coupons, 'show'])->whereNumber('coupon')->name('stores.coupons.show');
    Route::middleware('throttle:30,1,api.merchant.coupons.write')->group(function () use ($coupons) {
        Route::post('/coupons', [$coupons, 'store'])->name('stores.coupons.store');
        Route::put('/coupons/{coupon}', [$coupons, 'update'])->whereNumber('coupon')->name('stores.coupons.update');
        Route::post('/coupons/{coupon}/toggle', [$coupons, 'toggle'])->whereNumber('coupon')->name('stores.coupons.toggle');
        Route::post('/coupons/{coupon}/restore', [$coupons, 'restore'])->whereNumber('coupon')->name('stores.coupons.restore');
        Route::delete('/coupons/{coupon}', [$coupons, 'destroy'])->whereNumber('coupon')->name('stores.coupons.destroy');
    });
});
