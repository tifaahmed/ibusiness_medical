<?php

namespace App\Http\Middleware;

use App\Models\Store;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMerchantStoreAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $storeId = $request->route('store');

        if (! $user) {
            abort(401);
        }

        $store = $storeId instanceof Store ? $storeId : Store::query()->findOrFail($storeId);

        $allowed = $user->activeMerchantStores()->whereKey($store->id)->exists();
        abort_unless($allowed, 403, 'You do not have access to this store.');

        // Normalize route parameter to model for controllers.
        $request->route()->setParameter('store', $store);
        app()->instance(Store::class, $store);

        return $next($request);
    }
}
