<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Support\MerchantPermissions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Use after EnsureMerchantStoreAccess: `EnsureMerchantPermission::class.':orders.manage'`. */
class EnsureMerchantPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        $store = $request->route('store');
        abort_unless($user && $store instanceof Store && MerchantPermissions::can($user, $store, $permission), 403, 'You do not have permission for this action.');

        return $next($request);
    }
}
