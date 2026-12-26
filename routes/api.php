<?php

use App\Http\Controllers\Api\Auth\LoginController as ApiLoginController;
use App\Http\Controllers\Api\ContactMessageController;
use App\Http\Controllers\Api\V1\Guest\AboutController as V1AboutController;
use App\Http\Controllers\Api\V1\Guest\AuthController as V1AuthController;
use App\Http\Controllers\Api\V1\Guest\CardSubscriptionController as V1CardSubscriptionController;
use App\Http\Controllers\Api\V1\Guest\ClientErrorController as V1ClientErrorController;
use App\Http\Controllers\Api\V1\Guest\ContactController as V1ContactController;
use App\Http\Controllers\Api\V1\Guest\FacilityBranchCardController as V1FacilityBranchCardController;
use App\Http\Controllers\Api\V1\Guest\FacilityBranchLocationsController as V1FacilityBranchLocationsController;
use App\Http\Controllers\Api\V1\Guest\FacilityBranchMapController as V1FacilityBranchMapController;
use App\Http\Controllers\Api\V1\Guest\FacilityController as V1FacilityController;
use App\Http\Controllers\Api\V1\Guest\FacilitySearchController as V1FacilitySearchController;
use App\Http\Controllers\Api\V1\Guest\HomeController as V1HomeController;
use App\Http\Controllers\Api\V1\Guest\LocationController as V1LocationController;
use App\Http\Controllers\Api\V1\Guest\MembershipCardController as V1MembershipCardController;
use App\Http\Controllers\Api\V1\Guest\MembershipController as V1MembershipController;
use App\Http\Controllers\Api\V1\Guest\MembershipUsageController as V1MembershipUsageController;
use App\Http\Controllers\Api\V1\Guest\NearestBordersController as V1NearestBordersController;
use App\Http\Controllers\Api\V1\Guest\NewsTickerController as V1NewsTickerController;
use App\Http\Controllers\Api\V1\Guest\OfferController as V1OfferController;
use App\Http\Controllers\Api\V1\Guest\PartnerCompanyController as V1PartnerCompanyController;
use App\Http\Controllers\Api\V1\Guest\PartnerOfferController as V1PartnerOfferController;
use App\Http\Controllers\Api\V1\Guest\PartnerOfferRequestController as V1PartnerOfferRequestController;
use App\Http\Controllers\Api\V1\Guest\PartnersController as V1PartnersController;
use App\Http\Controllers\Api\V1\Guest\ProductController as V1ProductController;
use App\Http\Controllers\Api\V1\Guest\ServiceController as V1ServiceController;
use App\Http\Controllers\Api\V1\Guest\StoreBranchMapController as V1StoreBranchMapController;
use App\Http\Controllers\Api\V1\Guest\StoreController as V1StoreController;
use App\Http\Controllers\Api\V1\Guest\StoreListController as V1StoreListController;
use App\Http\Controllers\Api\V1\Guest\StoreSearchController as V1StoreSearchController;
use App\Http\Controllers\Api\V1\Member\AccountController as V1MemberAccountController;
use App\Http\Controllers\Api\V1\Member\AddressController as V1MemberAddressController;
use App\Http\Controllers\Api\V1\Member\FamilyController as V1MemberFamilyController;
use App\Http\Controllers\Api\V1\Member\FamilyOverviewController as V1MemberFamilyOverviewController;
use App\Http\Controllers\Api\V1\Member\LoyaltyController as V1MemberLoyaltyController;
use App\Http\Controllers\Api\V1\Member\TransferController as V1MemberTransferController;
use App\Http\Controllers\Api\V1\Member\MembershipController as V1MemberMembershipController;
use App\Http\Controllers\Api\V1\Member\OrderController as V1MemberOrderController;
use App\Http\Controllers\Api\V1\Mobile\CardController as V1MobileCardController;
use App\Http\Controllers\Api\V1\Mobile\CardLoginController as V1MobileCardLoginController;
use App\Http\Controllers\Api\V1\Mobile\PhysicalCardController as V1MobilePhysicalCardController;
use App\Http\Controllers\Api\V1\Mobile\RelativeFeeController as V1MobileRelativeFeeController;
use App\Http\Controllers\Api\V1\Mobile\FacilityController as V1MobileFacilityController;
use App\Http\Controllers\Api\V1\Mobile\ProductController as V1MobileProductController;
use App\Http\Controllers\Api\V1\Mobile\StoreController as V1MobileStoreController;
use App\Http\Controllers\Api\V1\Partner\ContactMessageController as V1PartnerContactMessageController;
use App\Http\Controllers\Api\V1\Partner\MembershipController as V1PartnerMembershipController;
use App\Http\Controllers\Api\V1\Partner\OrderController as V1PartnerOrderController;
use App\Http\Controllers\Api\V1\Partner\OtpAuthController as V1PartnerOtpAuthController;
use App\Http\Controllers\Api\V1\Paymob\PaymobCallbackController as V1PaymobCallbackController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/auth/login', ApiLoginController::class)->middleware('throttle:10,1,api.auth.legacy')->name('api.auth.login');
Route::post('/v1/auth/login', [V1AuthController::class, 'login'])->middleware('throttle:10,1,api.v1.auth.legacy')->name('api.v1.auth.login');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Public Contact Form API
Route::post('/contact-messages', [ContactMessageController::class, 'store'])
    ->name('api.contact.store');

// Note: /api/membership-number/{generate,check} are registered in routes/web.php
// so they share the admin session/auth stack.

// v1: Public JSON API consumed by the mobile app (membership-app-mobile).
// Same data as the Inertia guest pages, returned as JSON.

// Merchant dashboard API (separate merchant portal; same backend, store-scoped).
Route::prefix('merchant/v1')
    ->middleware([\App\Http\Middleware\SetApiLocale::class])
    ->name('api.merchant.v1.')
    ->group(function () {
        Route::post('/auth/login', [\App\Http\Controllers\Api\Merchant\V1\Auth\MerchantAuthController::class, 'login'])
            ->middleware('throttle:10,1,api.merchant.auth.login')
            ->name('auth.login');

        Route::middleware(['auth:sanctum', 'throttle:120,1,api.merchant'])->group(function () {
            Route::get('/auth/me', [\App\Http\Controllers\Api\Merchant\V1\Auth\MerchantAuthController::class, 'me'])->name('auth.me');
            Route::post('/auth/logout', [\App\Http\Controllers\Api\Merchant\V1\Auth\MerchantAuthController::class, 'logout'])->name('auth.logout');
            Route::get('/stores', [\App\Http\Controllers\Api\Merchant\V1\MerchantStoreController::class, 'index'])->name('stores.index');

            Route::prefix('stores/{store}')
                ->middleware(\App\Http\Middleware\EnsureMerchantStoreAccess::class)
                ->group(function () {
                    Route::get('/overview', [\App\Http\Controllers\Api\Merchant\V1\MerchantDashboardController::class, 'show'])->name('stores.overview');

                    Route::get('/products', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'index'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.view')->name('stores.products.index');
                    Route::get('/product-options', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'options'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.view')->name('stores.products.options');
                    Route::post('/products', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'store'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.manage')->name('stores.products.store');
                    Route::get('/products/{product}', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'show'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.view')->name('stores.products.show');
                    Route::put('/products/{product}', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'update'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.manage')->name('stores.products.update');
                    Route::put('/products/{product}/stock', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'updateStock'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.manage')->name('stores.products.stock');
                    Route::delete('/products/{product}', [\App\Http\Controllers\Api\Merchant\V1\MerchantProductController::class, 'destroy'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':products.manage')->name('stores.products.destroy');

                    Route::get('/staff', [\App\Http\Controllers\Api\Merchant\V1\MerchantStaffController::class, 'index'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':staff.manage')->name('stores.staff.index');
                    Route::post('/staff', [\App\Http\Controllers\Api\Merchant\V1\MerchantStaffController::class, 'store'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':staff.manage')->name('stores.staff.store');
                    Route::put('/staff/{user}', [\App\Http\Controllers\Api\Merchant\V1\MerchantStaffController::class, 'update'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':staff.manage')->name('stores.staff.update');
                    Route::delete('/staff/{user}', [\App\Http\Controllers\Api\Merchant\V1\MerchantStaffController::class, 'destroy'])->middleware(\App\Http\Middleware\EnsureMerchantPermission::class.':staff.manage')->name('stores.staff.destroy');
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
                });
        });
    });

Route::prefix('v1')
    ->middleware(\App\Http\Middleware\SetApiLocale::class)
    ->name('api.v1.')
    ->group(function () {
        /*
         * Paymob → us. Public (the gateway holds no API key): the HMAC on each
         * request is the credential, checked before anything touches an order.
         */
        Route::post('/paymob/callback', [V1PaymobCallbackController::class, 'callback'])
            ->middleware('throttle:120,1,api.paymob.callback')
            ->name('paymob.callback');
        Route::get('/paymob/return/{code}', [V1PaymobCallbackController::class, 'return'])
            ->middleware('throttle:60,1,api.paymob.return')
            ->name('paymob.return');

        /*
         * What a QR scan of a card leads to: its state (trial / expired / active)
         * and a way to pay for it, without signing in. See `CardSubscriptionController`.
         */
        Route::get('/card/{number}/status', [V1CardSubscriptionController::class, 'status'])
            ->middleware(['throttle:60,1,api.card.status', \App\Http\Middleware\ThrottleCardGuessing::class])
            ->name('card.status');
        Route::post('/card/{number}/subscribe', [V1CardSubscriptionController::class, 'subscribe'])
            ->middleware(['throttle:10,1,api.card.subscribe', \App\Http\Middleware\ThrottleCardGuessing::class])
            ->name('card.subscribe');

        Route::get('/home', V1HomeController::class)->name('home');
        Route::get('/services', [V1ServiceController::class, 'index'])->name('services.index');
        Route::get('/services/{service:slug}', [V1ServiceController::class, 'show'])->name('services.show');

        Route::get('/offers', V1OfferController::class)->name('offers.index');
        Route::get('/news-tickers', V1NewsTickerController::class)->name('news-tickers');
        Route::get('/about', V1AboutController::class)->name('about');
        Route::get('/contact', V1ContactController::class)->name('contact.show');

        /*
         * Governorates and the cities inside them, for an address picker on a
         * partner storefront. Public and key-less: place names identify
         * nobody, and the whole list is a few kilobytes shipped in one call.
         */
        Route::get('/locations', V1LocationController::class)->name('locations.index');
        Route::get('/locations/nearest-borders', V1NearestBordersController::class)->name('locations.nearest-borders');

        /*
         * Lean, screen-shaped endpoints for the Deilar mobile app. Same data as
         * the guest endpoints around them, minus everything a phone screen
         * does not draw (filter lists, every-name autocomplete payloads,
         * offers, SEO) — see `Mobile\FacilityController`.
         */
        Route::prefix('mobile')->name('mobile.')->group(function () {
            /*
             * Oldest app build still allowed, for the forced-update screen. Public and
             * never cached: a raised minimum must apply on the app's next launch.
             */
            Route::get('/app-config', function () {
                return response()
                    ->json([
                        'min_version_code' => (int) config('mobile_app.min_version_code'),
                        'store_url' => (string) config('mobile_app.store_url'),
                        'ios_min_build' => (int) config('mobile_app.ios_min_build'),
                        'ios_store_url' => (string) config('mobile_app.ios_store_url'),
                        /* Which floating icons the app draws (/admin/setting). */
                        'floating_icons' => \App\Support\AppIcons::current(),
                    ])
                    ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
            })->name('app-config');

            /* Page/screen views from the apps (platform android|ios). Public like the rest; identity only from the bearer token. */
            Route::post('/visits', [\App\Http\Controllers\Api\V1\VisitController::class, 'store'])
                ->middleware('throttle:120,1,api.mobile.visits.store')
                ->name('visits.store');

            /* The app's push token (FCM), so an admin's notification reaches the phone open or closed. Public; the member is read from a bearer token only. */
            Route::post('/push-token', [\App\Http\Controllers\Api\V1\Mobile\PushTokenController::class, 'store'])
                ->middleware('throttle:30,1,api.mobile.push-token.store')
                ->name('push-token.store');
            Route::delete('/push-token', [\App\Http\Controllers\Api\V1\Mobile\PushTokenController::class, 'destroy'])
                ->middleware('throttle:30,1,api.mobile.push-token.destroy')
                ->name('push-token.destroy');

            /* The quiz's badges, public: what each one needs and pays (a member's own progress is `GET /loyalty`). */
            Route::get('/loyalty/badges', [V1MemberLoyaltyController::class, 'badgeCatalog'])
                ->middleware('throttle:60,1,api.mobile.loyalty.badges')
                ->name('loyalty.badges');

            /* The quiz ranking by current loyalty balance (public; a token adds the caller's own place). */
            Route::get('/loyalty/leaderboard', [V1MemberLoyaltyController::class, 'leaderboard'])
                ->middleware('throttle:60,1,api.mobile.loyalty.leaderboard')
                ->name('loyalty.leaderboard');

            /* First launch after an install: which invitation link was tapped from this IP (see `ReferralLinkController`). */
            Route::post('/referral/match', [\App\Http\Controllers\Api\V1\ReferralLinkController::class, 'match'])
                ->middleware('throttle:10,1,api.mobile.referral.match')
                ->name('referral.match');

            Route::get('/facility-types', [V1MobileFacilityController::class, 'types'])->name('facility-types');
            Route::get('/governorates', [V1MobileFacilityController::class, 'governorates'])->name('governorates');
            Route::get('/home-shelves', \App\Http\Controllers\Api\V1\Mobile\HomeShelvesController::class)->name('home-shelves');
            Route::get('/facilities', [V1MobileFacilityController::class, 'index'])->name('facilities.index');
            Route::get('/facilities/{facility:slug}', [V1MobileFacilityController::class, 'show'])->name('facilities.show');
            /*
             * Phone sign-in for the app itself: same controller, same code
             * policy (cooldown, counted attempts, `OtpSettings`) as the
             * key-gated partner endpoints, but reachable from a phone that
             * cannot keep an API key secret. The per-IP throttle is the only
             * thing added; the per-number limits live in `MemberOtp`.
             */
            Route::post('/auth/otp', [V1PartnerOtpAuthController::class, 'request'])
                ->middleware('throttle:10,1,api.auth.otp.request')
                ->name('auth.otp.request');
            Route::post('/auth/phone-check', [V1PartnerOtpAuthController::class, 'lookup'])
                ->middleware(['throttle:6,1,api.auth.phone.check', 'throttle:60,60,api.auth.phone.check.hour'])
                ->name('auth.phone.check');
            Route::post('/auth/otp/verify', [V1PartnerOtpAuthController::class, 'verify'])
                ->middleware('throttle:10,1,api.auth.otp.verify')
                ->name('auth.otp.verify');
            /* Sign in by CARD NUMBER: the code goes to the phone on the card, or — if the card has none — to a phone being added to it. */
            /* Phone or card number + password; «try another way» is the code. */
            Route::post('/auth/password', \App\Http\Controllers\Api\V1\Mobile\PasswordLoginController::class)
                ->middleware('throttle:10,1,api.mobile.auth.password')->name('auth.password');
            Route::post('/auth/card/otp', [V1MobileCardLoginController::class, 'request'])
                ->middleware('throttle:10,1,api.auth.card.otp')->name('auth.card.otp');
            /* The masked phone ON a card (last 4 digits only), BEFORE any code is texted, so the holder can check it is theirs. Sends nothing. */
            Route::post('/auth/card/phone-hint', [V1MobileCardLoginController::class, 'phoneHint'])
                ->middleware(['throttle:5,1,api.auth.card.hint', 'throttle:30,60,api.auth.card.hint.hour'])->name('auth.card.hint');
            Route::post('/auth/card/otp/verify', [V1MobileCardLoginController::class, 'verify'])
                ->middleware('throttle:10,1,api.auth.card.verify')->name('auth.card.verify');
            Route::post('/auth/card/phone', [V1MobileCardLoginController::class, 'requestPhone'])
                ->middleware('throttle:10,1,api.auth.card.phone')->name('auth.card.phone');
            Route::post('/auth/card/phone/verify', [V1MobileCardLoginController::class, 'verifyPhone'])
                ->middleware('throttle:10,1,api.auth.card.phone.verify')->name('auth.card.phone.verify');
            Route::get('/me', function (Request $request) {
                $user = $request->user();
                $membership = $user->memberships()->latest('id')->first();

                /* The delivery address saved on the member's card, home first — so checkout can open with it filled in.
                   Only here, behind the sign-in token: it is personal, and a card NUMBER alone must never reveal it. */
                $addresses = $membership ? $membership->addresses()->with(['governorate', 'city'])->get() : collect();
                $saved = $addresses->first(fn ($a) => $a->type?->value === 'home') ?? $addresses->first();
                $locale = app()->getLocale();

                return response()->json([
                    'address' => $saved ? [
                        'type' => $saved->type?->value,
                        'street' => $saved->street,
                        'governorate' => $saved->governorate?->getTranslation('name', $locale),
                        'city' => $saved->city?->getTranslation('name', $locale),
                        'building_number' => $saved->building_number,
                        'floor_number' => $saved->floor_number,
                        'apartment_number' => $saved->apartment_number,
                        'special_mark' => $saved->special_mark,
                    ] : null,
                    'user' => ['id' => $user->id, 'name' => $user->name, 'phone' => $user->phone],
                    'membership' => $membership ? [
                        'membership_number' => $membership->membership_number,
                        'is_active' => (bool) ($membership->is_active ?? false),
                        'expiration_date' => $membership->expiration_date?->format('Y-m-d'),
                    ] : null,
                ]);
            })->middleware('auth:sanctum')->name('me');

            /*
             * Orders from the app: the partner order controller, behind
             * `StampMobileOrder` (server-side delivery fee, real buyer IP).
             * The member price still comes from the card number in the body.
             */
            Route::post('/orders', [V1PartnerOrderController::class, 'store'])
                ->middleware([\App\Http\Middleware\StampMobileOrder::class, 'throttle:10,1,api.orders.store'])
                ->name('orders.store');
            Route::post('/orders/quote', \App\Http\Controllers\Api\V1\Partner\OrderQuoteController::class)
                ->middleware('throttle:60,1,api.orders.quote')
                ->name('orders.quote');
            Route::get('/orders/{orderCode}', [V1PartnerOrderController::class, 'show'])
                ->middleware('throttle:60,1,api.orders.show')
                ->name('orders.show');
            Route::post('/orders/{orderCode}/receipt', [V1PartnerOrderController::class, 'receipt'])
                ->middleware('throttle:20,1,api.orders.receipt')
                ->name('orders.receipt');
            Route::post('/orders/{orderCode}/hide', [V1PartnerOrderController::class, 'hide'])
                ->middleware('throttle:20,1,api.orders.hide')
                ->name('orders.hide');
            /* Open the online payment again for an order not yet paid (declined card, closed page). */
            Route::post('/orders/{orderCode}/pay', [V1PartnerOrderController::class, 'pay'])
                ->middleware('throttle:10,1,api.orders.pay')
                ->name('orders.pay');
            /* The buyer drops an unpaid order (cancelled, never deleted). */
            Route::post('/orders/{orderCode}/cancel', [V1PartnerOrderController::class, 'cancel'])
                ->middleware('throttle:10,1,api.orders.cancel')
                ->name('orders.cancel');

            /* «Apply» on a promo code: what it would take off this purchase, nothing written but the log. A token is optional. */
            Route::post('/promo/check', \App\Http\Controllers\Api\V1\PromoCheckController::class)
                ->middleware('throttle:20,1,api.mobile.promo.check')
                ->name('promo.check');

            /* Physical (plastic) cards for the primary member and their relatives: eligibility + prices, and the order (an ordinary `orders` row). */
            Route::get('/physical-cards', [V1MobilePhysicalCardController::class, 'show'])
                ->middleware(['auth:sanctum', 'throttle:60,1,api.physical.show'])->name('physical-cards.show');
            Route::get('/my-cards', [V1MobilePhysicalCardController::class, 'myCards'])
                ->middleware(['auth:sanctum', 'throttle:60,1,api.my-cards'])->name('my-cards');
            Route::post('/physical-cards/orders', [V1MobilePhysicalCardController::class, 'store'])
                ->middleware(['auth:sanctum', 'primary.member', 'throttle:10,1,api.physical.store'])->name('physical-cards.store');

            /* A relative's fee (5 EGP a month, the period paid at once): what it costs, and the order that pays and switches the relative on. */
            Route::get('/relative-fees', [V1MobileRelativeFeeController::class, 'show'])
                ->middleware(['auth:sanctum', 'throttle:60,1,api.relative-fees.show'])->name('relative-fees.show');
            Route::post('/relative-fees/orders', [V1MobileRelativeFeeController::class, 'store'])
                ->middleware(['auth:sanctum', 'throttle:10,1,api.relative-fees.store'])->name('relative-fees.store');

            Route::get('/card/{number}', [V1MobileCardController::class, 'show'])
                ->middleware(['throttle:20,1,api.card.show', \App\Http\Middleware\ThrottleCardGuessing::class])
                ->name('card.show');

            Route::get('/map-pins', [V1MobileFacilityController::class, 'pins'])->name('map-pins');
            Route::get('/branches/{branch}', [V1MobileFacilityController::class, 'branch'])->whereNumber('branch')->name('branches.show');
            Route::get('/facilities/{facility:slug}/branches', [V1MobileFacilityController::class, 'branches'])->name('facilities.branches');

            /* Delivery, the wallet a transfer goes to and the contact points: this application's settings (/admin/setting). */
            Route::get('/shop', function () {
                $delivery = \App\Support\ShopDelivery::current();

                return response()->json(['data' => ['delivery_price' => $delivery['price'], 'cod_fee' => \App\Support\ShopDelivery::codFee(), 'paymob_enabled' => \App\Support\PaymentMethods::online(\App\Support\PaymentMethods::CONTEXT_PRODUCTS), 'payment_methods' => \App\Support\PaymentMethods::flags(\App\Support\PaymentMethods::CONTEXT_PRODUCTS), 'free_delivery_threshold' => $delivery['threshold'], 'promo_enabled' => \App\Support\PromoCodes::offered('products'), 'wallet_number' => \App\Support\ShopDelivery::wallet(), 'contact' => \App\Support\ShopContact::current()]])
                    ->header('Cache-Control', 'public, max-age=60');
            })->name('shop');

            Route::get('/store-categories', [V1MobileStoreController::class, 'categories'])->name('store-categories');
            Route::get('/store-areas', [V1MobileStoreController::class, 'areas'])->name('store-areas');
            Route::get('/store-suggest', [V1MobileStoreController::class, 'suggest'])->name('stores.suggest');
            Route::get('/store-map-pins', [V1MobileStoreController::class, 'pins'])->name('store-map-pins');
            Route::get('/store-map-pins/{branch}', [V1MobileStoreController::class, 'pin'])->whereNumber('branch')->name('store-map-pins.show');
            Route::get('/stores', [V1MobileStoreController::class, 'index'])->name('stores.index');
            Route::get('/stores/{store:slug}', [V1MobileStoreController::class, 'show'])->name('stores.show');
            Route::get('/stores/{store:slug}/branches', [V1MobileStoreController::class, 'branches'])->name('stores.branches');

            Route::get('/product-types', [V1MobileProductController::class, 'types'])->name('product-types');
            Route::get('/products', [V1MobileProductController::class, 'index'])->name('products.index');
            Route::get('/products/{product:slug}', [V1MobileProductController::class, 'show'])->name('products.show');
        });

        Route::get('/facilities', V1PartnersController::class)->name('facilities.index');

        /*
         * The suggestion box behind a storefront's search input: one phrase
         * matched across facilities, branches, phone numbers, addresses,
         * cities, governorates and facility types, grouped by kind.
         *
         * Registered BEFORE `/facilities/{facility:slug}`, which would
         * otherwise swallow it — routes match in declaration order, and
         * "search" is a perfectly good slug.
         */
        Route::get('/facilities/search', V1FacilitySearchController::class)->name('facilities.search');

        /*
         * Every branch on the map at once, merged by proximity into cluster
         * pins — see `ClusterFacilityBranches`. A two-segment path, so it
         * needs no ordering trick against `/facilities/{facility:slug}`
         * below (that route only ever matches one segment).
         */
        Route::get('/facilities/branches/map', V1FacilityBranchMapController::class)->name('facilities.branches-map');

        /*
         * The raw, paginated branch points behind the storefront's client-side
         * clustering — see `FacilityBranchLocationsController`.
         */
        Route::get('/facilities/branches/locations', V1FacilityBranchLocationsController::class)->name('facilities.branches-locations');

        // One branch's popup card (numeric id, so it cannot swallow `map` / `locations`).
        Route::get('/facilities/branches/{branch}', V1FacilityBranchCardController::class)->whereNumber('branch')->name('facilities.branch-card');

        Route::get('/facilities/{facility:slug}', [V1FacilityController::class, 'show'])->name('facilities.show');

        /*
         * The stores directory behind the Deilar storefront. Public and
         * key-less like the facilities above it — same reasoning, same
         * shape: the listing endpoint ships governorate/city options with
         * the grid so a page paints in one call.
         */
        Route::get('/stores', V1StoreListController::class)->name('stores.index');

        /*
         * The stores directory's own suggestion box — mirrors
         * `/facilities/search`. Registered BEFORE `/stores/{store:slug}` for
         * the same ordering reason.
         */
        Route::get('/stores/search', V1StoreSearchController::class)->name('stores.search');

        /*
         * Every store branch on the map at once, merged by proximity into
         * cluster pins — see `ClusterStoreBranches`. A two-segment path, so
         * it needs no ordering trick against `/stores/{store:slug}` below.
         */
        Route::get('/stores/branches/map', V1StoreBranchMapController::class)->name('stores.branches-map');

        Route::get('/stores/{store:slug}', [V1StoreController::class, 'show'])->name('stores.show');

        /*
         * The product catalogue behind the Deilar storefront. Public and
         * key-less like the facilities above it: a shop window carries nothing
         * about a member, and the listing endpoint ships the sidebar's filter
         * options with the grid so a page paints in one call.
         */
        Route::get('/products', [V1ProductController::class, 'index'])->name('products.index');
        Route::get('/products/{product:slug}', [V1ProductController::class, 'show'])->name('products.show');

        Route::post('/membership/lookup', [V1MembershipController::class, 'lookup'])->name('membership.lookup')->middleware(['throttle:20,1,api.membership.lookup', \App\Http\Middleware\ThrottleCardGuessing::class]);
        Route::get('/memberships/{membership}', [V1MembershipController::class, 'show'])->name('membership.show')->middleware(['throttle:60,1,api.membership.show', \App\Http\Middleware\ThrottleCardGuessing::class]);
        Route::get('/memberships/{membership}/card', [V1MembershipCardController::class, 'show'])->name('membership.card.show')->middleware(['throttle:60,1,api.membership.card.show', \App\Http\Middleware\ThrottleCardGuessing::class]);
        Route::get('/memberships/{membership}/card/back', [V1MembershipCardController::class, 'showBack'])->name('membership.card.showBack')->middleware(['throttle:60,1,api.membership.card.showBack', \App\Http\Middleware\ThrottleCardGuessing::class]);
        Route::get('/memberships/{membership}/card/url', [V1MembershipCardController::class, 'url'])->name('membership.card.url')->middleware(['throttle:60,1,api.membership.card.url', \App\Http\Middleware\ThrottleCardGuessing::class]);

        Route::get('/memberships/{membership}/usage/options', [V1MembershipUsageController::class, 'options'])->name('membership.usage.options')->middleware(['throttle:30,1,api.membership.usage.options', \App\Http\Middleware\ThrottleCardGuessing::class, \App\Http\Middleware\EnsureUsageProvider::class]);
        Route::post('/memberships/{membership}/usage', [V1MembershipUsageController::class, 'store'])->name('membership.usage.store')->middleware(['throttle:10,1,api.membership.usage.store', \App\Http\Middleware\ThrottleCardGuessing::class, \App\Http\Middleware\EnsureUsageProvider::class]);

        Route::post('/contact-messages', [ContactMessageController::class, 'store'])->name('contact-messages.store');

        Route::post('/client-errors', [V1ClientErrorController::class, 'store'])->name('client-errors.store');

        Route::get('/partner-companies', [V1PartnerCompanyController::class, 'index'])->name('partner-companies.index');
        Route::get('/partner-companies/{partner}', [V1PartnerCompanyController::class, 'show'])->name('partner-companies.show');
        Route::get('/partner-companies/{partner}/offers', [V1PartnerCompanyController::class, 'offers'])->name('partner-companies.offers');

        Route::get('/partner-offers', [V1PartnerOfferController::class, 'index'])->name('partner-offers.index');
        Route::get('/partner-offers/{id}', [V1PartnerOfferController::class, 'show'])->name('partner-offers.show');
        Route::post('/partner-offer-requests', [V1PartnerOfferRequestController::class, 'store'])->name('partner-offer-requests.store');

        /*
         * Server-to-server lookups for partner properties (the Deilar
         * marketing site). Key-gated because, unlike everything above, the
         * response carries member and family names.
         */
        Route::middleware(\App\Http\Middleware\VerifyPartnerApiKey::class)
            ->prefix('partner')
            ->name('partner.')
            ->group(function () {
                Route::get('/memberships/{membershipNumber}', [V1PartnerMembershipController::class, 'show'])
                    ->name('memberships.show');

                /* The iCafe storefront's catalogue: only items ticked "Show on the iCafe site". */
                Route::get('/icafe/products', [\App\Http\Controllers\Api\V1\Partner\IcafeCatalogController::class, 'products'])
                    ->middleware('throttle:60,1,api.partner.icafe')->name('icafe.products');
                Route::get('/icafe/categories', [\App\Http\Controllers\Api\V1\Partner\IcafeCatalogController::class, 'categories'])
                    ->middleware('throttle:60,1,api.partner.icafe')->name('icafe.categories');
                Route::get('/icafe/otp', [\App\Http\Controllers\Api\V1\Partner\IcafeCatalogController::class, 'otp'])
                    ->middleware('throttle:60,1,api.partner.icafe')->name('icafe.otp');
                Route::get('/icafe/orders', [\App\Http\Controllers\Api\V1\Partner\IcafeCatalogController::class, 'orders'])
                    ->middleware('throttle:60,1,api.partner.icafe')->name('icafe.orders');
                Route::get('/icafe/offers', [\App\Http\Controllers\Api\V1\Partner\IcafeCatalogController::class, 'offers'])
                    ->middleware('throttle:60,1,api.partner.icafe')->name('icafe.offers');

                /*
                 * Phone sign-in for the storefront: a member's number in, a
                 * code by SMS, a Sanctum token back. Key-gated like everything
                 * else here AND throttled on top, because these two are the
                 * only partner endpoints that mint a credential.
                 *
                 * The request throttle is deliberately loose — `MemberOtp`
                 * enforces a per-member cooldown of its own, which is the limit
                 * that actually matters, while this one only stops a caller
                 * sweeping numbers. Verification is tighter: a four-digit code
                 * is only safe because guesses are counted.
                 *
                 * Nothing here decides policy. Whether a real code is sent at
                 * all, how long it is and what the message says are settings in
                 * this application — see `App\Support\OtpSettings`.
                 */
                Route::post('/auth/otp', [V1PartnerOtpAuthController::class, 'request'])
                    ->middleware('throttle:30,1,api.partner.auth.otp.request')
                    ->name('auth.otp.request');

                Route::post('/auth/otp/verify', [V1PartnerOtpAuthController::class, 'verify'])
                    ->middleware('throttle:20,1,api.partner.auth.otp.verify')
                    ->name('auth.otp.verify');
                /* Whether a phone already holds a card — so a storefront can offer the free trial to a new number before spending an SMS. */
                Route::post('/auth/password', \App\Http\Controllers\Api\V1\Mobile\PasswordLoginController::class)
                    ->middleware('throttle:60,1,api.partner.auth.password')->name('auth.password');

                /* Card-number sign-in for the storefront: the same controller as the app's. */
                Route::post('/auth/card/phone-hint', [V1MobileCardLoginController::class, 'phoneHint'])
                    ->middleware('throttle:60,1,api.partner.auth.card.hint')->name('auth.card.hint');
                Route::post('/auth/card/otp', [V1MobileCardLoginController::class, 'request'])
                    ->middleware('throttle:30,1,api.partner.auth.card.otp')->name('auth.card.otp');
                Route::post('/auth/card/otp/verify', [V1MobileCardLoginController::class, 'verify'])
                    ->middleware('throttle:20,1,api.partner.auth.card.verify')->name('auth.card.verify');

                Route::post('/auth/phone-check', [V1PartnerOtpAuthController::class, 'lookup'])
                    ->middleware('throttle:60,1,api.partner.auth.phone.check')
                    ->name('auth.phone.check');
                /* A visitor tapped an invitation link on the storefront; the visitor's IP comes in the body. */
                Route::post('/referral/click', [\App\Http\Controllers\Api\V1\ReferralLinkController::class, 'click'])
                    ->middleware('throttle:120,1,api.partner.referral.click')
                    ->name('referral.click');

                /*
                 * Enquiries from a partner storefront's public forms. Key-gated
                 * for the same reason orders are: they WRITE, and the caller
                 * speaks for its visitor — the visitor's own IP and user agent
                 * come in the body, since `$request->ip()` here is the
                 * storefront's server.
                 *
                 * Throttled generously rather than tightly: the storefront
                 * queues and retries these, so a burst is a backlog draining
                 * after an outage, not an attack.
                 */
                /* Page views from the website; the visitor's own ip / user agent come in the body. */
                Route::post('/visits', [\App\Http\Controllers\Api\V1\VisitController::class, 'store'])
                    ->middleware('throttle:600,1,api.partner.visits.store')
                    ->name('visits.store');
                /* The website dashboard's visit charts, now computed here. */
                Route::get('/visits/summary', [\App\Http\Controllers\Api\V1\VisitController::class, 'summary'])
                    ->middleware('throttle:60,1,api.partner.visits.summary')
                    ->name('visits.summary');

                Route::post('/contact-messages', [V1PartnerContactMessageController::class, 'store'])
                    ->middleware('throttle:60,1,api.contact-messages.store')
                    ->name('contact-messages.store');

                /*
                 * The card artwork itself, as a PNG: the admin's generated
                 * image when there is one, freshly rendered from the member's
                 * layout when there is not. Same handler as the public
                 * /memberships/{membership}/card above — it is repeated here so
                 * partner properties have one key-gated contract to read
                 * everything about a card through, rather than mixing an
                 * authenticated lookup with an anonymous image fetch.
                 */
                Route::get('/memberships/{membership}/card', [V1MembershipCardController::class, 'show'])
                    ->name('memberships.card');

                /*
                 * Orders placed from a partner storefront. Key-gated because
                 * they WRITE, and because the caller speaks for its visitor —
                 * the buyer's own IP arrives in the body, since
                 * `$request->ip()` here is the storefront's server.
                 *
                 * Throttled on top of the key: the order code is the only
                 * thing that opens an order, so `show` must not be a rate an
                 * attacker can enumerate at.
                 */
                Route::post('/orders', [V1PartnerOrderController::class, 'store'])
                    ->middleware(['throttle:30,1,api.partner.orders.store', \App\Http\Middleware\ApplyShopDelivery::class])
                    ->name('orders.store');

                /* The same promo check for the storefront (its server relays the buyer's token); it throttles its own visitors. */
                Route::post('/promo/check', \App\Http\Controllers\Api\V1\PromoCheckController::class)
                    ->middleware('throttle:120,1,api.partner.promo.check')
                    ->name('promo.check');

                /* Is a card number good for the member price? Yes/no + expiry only (iCafe checkout). Tight throttle: it answers about card numbers. */
                Route::post('/memberships/check', \App\Http\Controllers\Api\V1\Partner\MemberCardCheckController::class)
                    ->middleware('throttle:20,1,api.partner.memberships.check')
                    ->name('memberships.check');

                /* The basket's delivery split by parcel, written nowhere — what the cart and checkout draw. */
                Route::post('/orders/quote', \App\Http\Controllers\Api\V1\Partner\OrderQuoteController::class)
                    ->middleware('throttle:60,1,api.partner.orders.quote')
                    ->name('orders.quote');

                /*
                 * The shop's money settings for a storefront to QUOTE: what
                 * delivery costs the buyer, where it becomes free, and the
                 * wallet a transfer goes to. Read-only — they are edited here
                 * at /admin/setting, and orders are written with these same
                 * figures whatever the storefront sends.
                 */
                Route::get('/shop-settings', function () {
                    $delivery = \App\Support\ShopDelivery::current();

                    return response()->json([
                        'walletNumber' => \App\Support\ShopDelivery::wallet(),
                        'deliveryCost' => $delivery['cost'],
                        'deliveryPrice' => $delivery['price'],
                        'deliveryProfit' => round($delivery['price'] - $delivery['cost'], 2),
                        'promoEnabled' => \App\Support\PromoCodes::offered('products'),
                        'freeDeliveryThreshold' => $delivery['threshold'],
                        /* Extra fee on a cash-on-delivery order; 0 = none, and clients show nothing. */
                        'codFee' => \App\Support\ShopDelivery::codFee(),
                        'paymobEnabled' => \App\Support\PaymentMethods::online(\App\Support\PaymentMethods::CONTEXT_PRODUCTS),
                        'paymentMethods' => \App\Support\PaymentMethods::flags(\App\Support\PaymentMethods::CONTEXT_PRODUCTS),

                    ]);
                })->name('shop-settings');

                /* The contact points the website's dock, footer and contact page draw (edited at /admin/setting). */
                Route::get('/contact-settings', fn () => response()->json(\App\Support\ShopContact::current()))->name('contact-settings');

                Route::post('/orders/{orderCode}/pay', [V1PartnerOrderController::class, 'pay'])
                    ->middleware('throttle:10,1,api.partner.orders.pay')
                    ->name('orders.pay');

                Route::get('/orders/{orderCode}', [V1PartnerOrderController::class, 'show'])
                    ->middleware('throttle:60,1,api.partner.orders.show')
                    ->name('orders.show');

                Route::post('/orders/{orderCode}/receipt', [V1PartnerOrderController::class, 'receipt'])
                    ->middleware('throttle:20,1,api.partner.orders.receipt')
                    ->name('orders.receipt');
                Route::post('/orders/{orderCode}/hide', [V1PartnerOrderController::class, 'hide'])
                    ->middleware('throttle:20,1,api.partner.orders.hide')
                    ->name('orders.hide');

                Route::get('/memberships/{membership}/card/back', [V1MembershipCardController::class, 'showBack'])
                    ->name('memberships.card.back');
            });

        Route::post('/auth/login', [V1AuthController::class, 'login'])->middleware('throttle:10,1,api.v1.guest.auth.legacy')->name('auth.login');
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/auth/logout', [V1AuthController::class, 'logout'])->name('auth.logout');

            /*
             * A signed-in member's own orders. Token-gated, not key-gated: the
             * caller speaks AS the member here, every query is scoped to
             * `$request->user()`, and no id is ever read out of the request.
             *
             * `claim` is what turns a browser's list of order codes into a
             * history that follows the member — the storefront posts the codes
             * it remembers the first time somebody signs in on that machine.
             * Throttled because it takes a list: fifty codes a request is a
             * migration, not a way to sweep the code space.
             */
            Route::get('/orders', [V1MemberOrderController::class, 'index'])->name('orders.index');

            /*
             * Registered BEFORE `/orders/{orderCode}`: routes match in
             * declaration order, and "claim" is a perfectly good order code as
             * far as the pattern is concerned.
             */
            Route::post('/orders/claim', [V1MemberOrderController::class, 'claim'])
                ->middleware('throttle:20,1,api.orders.claim')
                ->name('orders.claim');

            Route::get('/orders/{orderCode}', [V1MemberOrderController::class, 'show'])->name('orders.show');
            Route::post('/orders/{orderCode}/refund-request', [V1MemberOrderController::class, 'requestRefund'])
                ->middleware('throttle:10,1,api.orders.refund-request')
                ->name('orders.refund-request');

            /*
             * A member's own family, and the one thing they may add to it: a
             * child, by first name — see `FamilyController`. Token-gated, so
             * the caller is the father and no membership id is read from the
             * request.
             */
            Route::get('/family', [V1MemberFamilyController::class, 'index'])->name('family.index');
            /* The whole family of the signed-in member (a relative sees the card they belong to), with phones, points and badges. */
            Route::get('/family/overview', [V1MemberFamilyOverviewController::class, 'show'])->name('family.overview');

            /*
             * The member's own card: its state, a free trial from phone + name +
             * national ID, paying for it, and asking customer services to add
             * relatives. See `Member\MembershipController`.
             */
            Route::get('/membership', [V1MemberMembershipController::class, 'show'])->name('me.membership.show');
            Route::post('/membership/trial', [V1MemberMembershipController::class, 'trial'])
                ->middleware('throttle:5,1,api.me.membership.trial')->name('me.membership.trial');
            Route::post('/membership/trial/check-national-id', [V1MemberMembershipController::class, 'checkNationalId'])
                ->middleware('throttle:30,1,api.me.membership.trial-check')->name('me.membership.trial-check');
            Route::post('/membership/quote', [V1MemberMembershipController::class, 'quote'])
                ->middleware('throttle:60,1,api.me.membership.quote')->name('me.membership.quote');
            Route::post('/membership/subscribe', [V1MemberMembershipController::class, 'subscribe'])
                ->middleware('throttle:10,1,api.me.membership.subscribe')->name('me.membership.subscribe');
            Route::post('/membership/relatives-request', [V1MemberMembershipController::class, 'requestRelatives'])
                ->middleware(['primary.member', 'throttle:5,1,api.me.membership.relatives-request'])->name('me.membership.relatives-request');
            Route::post('/membership/national-id-change', [V1MemberMembershipController::class, 'requestNationalIdChange'])
                ->middleware('throttle:5,1,api.me.membership.national-id-change')->name('me.membership.national-id-change');

            /*
             * Loyalty points from the app's quiz game: the phone uploads the answers it
             * collected (possibly offline, possibly twice) and reads the balance — see
             * `LoyaltyController`. Points are decided by the backend (config/loyalty.php).
             */
            Route::get('/loyalty', [V1MemberLoyaltyController::class, 'show'])->name('me.loyalty.show');
            /* Throttled hard: it answers «is this number a player», so it must not be a way to sweep the numbering plan. */
            Route::post('/loyalty/friends', [V1MemberLoyaltyController::class, 'friends'])
                ->middleware('throttle:20,60,api.me.loyalty.friends')->name('me.loyalty.friends');
            Route::get('/loyalty/history', [V1MemberLoyaltyController::class, 'history'])->name('me.loyalty.history');
            Route::post('/loyalty/convert', [V1MemberLoyaltyController::class, 'convert'])
                ->middleware('throttle:20,1,api.me.loyalty.convert')->name('me.loyalty.convert');
            /* Member-gets-member: my code / who I brought, and "this card number brought me" — `ReferralController`. */
            Route::get('/referral', [\App\Http\Controllers\Api\V1\Member\ReferralController::class, 'show'])->name('me.referral.show');
            Route::post('/referral/shared', [\App\Http\Controllers\Api\V1\Member\LoyaltyController::class, 'shared'])
                ->middleware('throttle:20,1,api.me.referral.shared')->name('me.referral.shared');
            Route::post('/referral/preview', [\App\Http\Controllers\Api\V1\Member\ReferralController::class, 'preview'])
                ->middleware('throttle:30,1,api.me.referral.preview')->name('me.referral.preview');
            Route::post('/referral/claim', [\App\Http\Controllers\Api\V1\Member\ReferralController::class, 'claim'])
                ->middleware('throttle:10,1,api.me.referral.claim')->name('me.referral.claim');
            Route::get('/wallet', [V1MemberLoyaltyController::class, 'wallet'])->name('me.wallet');
            /* Cash wallet money out to Vodafone Cash (off until the admin switches it on) — `WithdrawalController`. */
            Route::get('/wallet/withdrawals', [\App\Http\Controllers\Api\V1\Member\WithdrawalController::class, 'index'])->name('me.wallet.withdrawals');
            Route::post('/wallet/withdrawals', [\App\Http\Controllers\Api\V1\Member\WithdrawalController::class, 'store'])->middleware('throttle:5,1,api.me.wallet.withdraw')->name('me.wallet.withdrawals.store');
            Route::post('/wallet/withdrawals/{withdrawal}/cancel', [\App\Http\Controllers\Api\V1\Member\WithdrawalController::class, 'cancel'])->middleware('throttle:10,1,api.me.wallet.withdraw.cancel')->name('me.wallet.withdrawals.cancel');
            Route::post('/wallet/topup', [V1MemberLoyaltyController::class, 'topup'])->middleware('throttle:10,1,api.me.wallet.topup')->name('me.wallet.topup');
            /* Points / wallet money sent to another member, who must accept — `TransferController`. */
            Route::post('/transfers/lookup', [V1MemberTransferController::class, 'lookup'])->middleware('throttle:20,1,api.me.transfers.lookup')->name('me.transfers.lookup');
            Route::get('/transfers', [V1MemberTransferController::class, 'index'])->name('me.transfers.index');
            Route::post('/transfers', [V1MemberTransferController::class, 'store'])->middleware('throttle:20,1,api.me.transfers.store')->name('me.transfers.store');
            Route::post('/transfers/{id}/accept', [V1MemberTransferController::class, 'accept'])->whereNumber('id')->name('me.transfers.accept');
            Route::post('/transfers/{id}/decline', [V1MemberTransferController::class, 'decline'])->whereNumber('id')->name('me.transfers.decline');
            Route::post('/transfers/{id}/cancel', [V1MemberTransferController::class, 'cancel'])->whereNumber('id')->name('me.transfers.cancel');
            Route::post('/loyalty/quiz-answers', [V1MemberLoyaltyController::class, 'storeQuizAnswers'])
                ->middleware('throttle:60,1,api.me.loyalty.quiz-answers')->name('me.loyalty.quiz-answers');

            /*
             * The addresses on the member's own card: read, and save one — see
             * `AddressController`.
             */
            Route::get('/addresses', [V1MemberAddressController::class, 'index'])->name('addresses.index');
            Route::post('/addresses', [V1MemberAddressController::class, 'store'])
                ->middleware('throttle:20,1,api.addresses.store')->name('addresses.store');

            // Any relative, with national ID + both ID faces + photo; waits for staff approval.
            Route::post('/family/members', [V1MemberFamilyController::class, 'storeMember'])
                ->middleware(['primary.member', 'throttle:10,1,api.family.members.store'])
                ->name('family.members.store');
            Route::post('/family/children', [V1MemberFamilyController::class, 'storeChild'])
                ->middleware(['primary.member', 'throttle:10,1,api.family.children.store'])
                ->name('family.children.store');
            /* Complete or remove ANY relative of your own card (what is already approved stays; see FamilyController::updateRelative). */
            Route::patch('/family/relatives/{familyMember}', [V1MemberFamilyController::class, 'updateRelative'])
                ->middleware(['primary.member', 'throttle:20,1,api.family.relatives.update'])
                ->whereNumber('familyMember')
                ->name('family.relatives.update');
            Route::post('/family/relatives/{familyMember}/avatar', [V1MemberFamilyController::class, 'updateRelativeAvatar'])
                ->middleware(['primary.member', 'throttle:20,1,api.family.relatives.avatar'])
                ->whereNumber('familyMember')
                ->name('family.relatives.avatar');
            Route::delete('/family/relatives/{familyMember}', [V1MemberFamilyController::class, 'destroyRelative'])
                ->middleware(['primary.member', 'throttle:20,1,api.family.relatives.destroy'])
                ->whereNumber('familyMember')
                ->name('family.relatives.destroy');
            Route::put('/family/children/{familyMember}', [V1MemberFamilyController::class, 'updateChild'])
                ->middleware(['primary.member', 'throttle:20,1,api.family.children.update'])
                ->whereNumber('familyMember')
                ->name('family.children.update');
            Route::delete('/family/children/{familyMember}', [V1MemberFamilyController::class, 'destroyChild'])
                ->middleware(['primary.member', 'throttle:20,1,api.family.children.destroy'])
                ->whereNumber('familyMember')
                ->name('family.children.destroy');

            /*
             * The member deletes their own account (App Store 5.1.1(v)). A primary card's holder
             * takes every relative on it along — see `Member\AccountController`.
             */
            Route::delete('/account', [V1MemberAccountController::class, 'destroy'])
                ->middleware('throttle:3,1,api.account.destroy')->name('account.destroy');

            Route::get('/profile', [V1AuthController::class, 'profile'])->name('profile.show');
            Route::put('/profile', [V1AuthController::class, 'updateProfile'])->name('profile.update');
            Route::put('/profile/password', [V1AuthController::class, 'changePassword'])->name('profile.password');
            /* The sign-in password: only the new one is asked for. */
            Route::put('/profile/member-password', \App\Http\Controllers\Api\V1\Member\MemberPasswordController::class)
                ->middleware('throttle:10,1,api.profile.member-password')->name('profile.member-password');
            Route::post('/profile/avatar', [V1AuthController::class, 'updateAvatar'])->name('profile.avatar');
        });
    });
