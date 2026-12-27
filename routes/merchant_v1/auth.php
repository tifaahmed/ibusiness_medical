<?php

use Illuminate\Support\Facades\Route;

/* Merchant API v1 — sign-in module (public, throttled). */

Route::post('/auth/login', [\App\Http\Controllers\Api\Merchant\V1\Auth\MerchantAuthController::class, 'login'])
    ->middleware('throttle:10,1,api.merchant.auth.login')
    ->name('auth.login');
