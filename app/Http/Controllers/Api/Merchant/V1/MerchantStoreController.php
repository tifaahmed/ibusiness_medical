<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantStoreController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $stores = $request->user()->activeMerchantStores()->get(['stores.id', 'stores.title', 'stores.slug', 'stores.abs_location_id', 'stores.abs_location_label']);

        return response()->json([
            'data' => $stores->map(function ($store) {
                $title = $store->getTranslations('title') ?? [];
                return [
                    'id' => $store->id,
                    'name' => $title['ar'] ?? $title['en'] ?? ($store->title ?? 'Store'),
                    'name_translations' => $title,
                    'slug' => $store->slug,
                    /* Is delivery switched on for this store, and from which address. Read-only; the ABS numbers stay with the administration. */
                    'warehouse' => [
                        'configured' => filled($store->abs_location_id),
                        'address' => $store->abs_location_label,
                    ],
                    'logo' => $store->getFirstMediaUrl('logo') ?: null,
                    'role' => $store->pivot->role ?? null,
                    'permissions' => \App\Support\MerchantPermissions::resolve($store->pivot->role ?? null, $store->pivot->permissions ?? null),
                ];
            })->values(),
        ]);
    }
}
