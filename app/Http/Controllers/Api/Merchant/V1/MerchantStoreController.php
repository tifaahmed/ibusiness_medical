<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantStoreController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $stores = $request->user()->activeMerchantStores()->get(['stores.id', 'stores.title', 'stores.slug']);

        return response()->json([
            'data' => $stores->map(function ($store) {
                $title = $store->getTranslations('title') ?? [];
                return [
                    'id' => $store->id,
                    'name' => $title['ar'] ?? $title['en'] ?? ($store->title ?? 'Store'),
                    'name_translations' => $title,
                    'slug' => $store->slug,
                    'logo' => $store->getFirstMediaUrl('logo') ?: null,
                    'role' => $store->pivot->role ?? null,
                    'permissions' => \App\Support\MerchantPermissions::resolve($store->pivot->role ?? null, $store->pivot->permissions ?? null),
                ];
            })->values(),
        ]);
    }
}
