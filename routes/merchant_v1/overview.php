<?php

use Illuminate\Support\Facades\Route;

/*
 * Merchant API v1 — overview module.
 * Loaded by routes/api.php inside the store-scoped group (prefix stores/{store}, store-access middleware).
 * Each module is its own file: editing or breaking one never touches the others.
 */

Route::get('/overview', [\App\Http\Controllers\Api\Merchant\V1\MerchantDashboardController::class, 'show'])->name('stores.overview');
