<?php

use Illuminate\Support\Facades\Route;

/*
 * Merchant API v1 — staff module.
 * Loaded by routes/api.php inside the store-scoped group (prefix stores/{store}, store-access middleware).
 * Each module is its own file: editing or breaking one never touches the others.
 */

Route::get('/staff', [\App\Http\Controllers\Api\Merchant\V1\MerchantStaffController::class, 'index'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':staff.manage')->name('stores.staff.index');
Route::post('/staff', [\App\Http\Controllers\Api\Merchant\V1\MerchantStaffController::class, 'store'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':staff.manage')->name('stores.staff.store');
Route::put('/staff/{user}', [\App\Http\Controllers\Api\Merchant\V1\MerchantStaffController::class, 'update'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':staff.manage')->name('stores.staff.update');
Route::delete('/staff/{user}', [\App\Http\Controllers\Api\Merchant\V1\MerchantStaffController::class, 'destroy'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':staff.manage')->name('stores.staff.destroy');
