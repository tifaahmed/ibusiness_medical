<?php

use Illuminate\Support\Facades\Route;

/* Merchant API v1 — who am I / my stores module (signed-in, not store-scoped). */

Route::get('/auth/me', [\App\Http\Controllers\Api\Merchant\V1\Auth\MerchantAuthController::class, 'me'])->name('auth.me');
Route::post('/auth/logout', [\App\Http\Controllers\Api\Merchant\V1\Auth\MerchantAuthController::class, 'logout'])->name('auth.logout');
Route::get('/stores', [\App\Http\Controllers\Api\Merchant\V1\MerchantStoreController::class, 'index'])->name('stores.index');
