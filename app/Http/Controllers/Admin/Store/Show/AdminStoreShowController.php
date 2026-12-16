<?php

namespace App\Http\Controllers\Admin\Store\Show;

use App\Http\Controllers\Controller as BaseController;
use App\Models\Store;
use App\Models\StoreBranch;
use Inertia\Inertia;
use Inertia\Response;

class AdminStoreShowController extends BaseController
{
    public function __invoke(Store $store): Response
    {
        $store->load(['branches.governorate', 'branches.city', 'galleries', 'creator:id,name,email', 'categories:id,name', 'managers', 'sales'])
            ->loadCount('products');

        $canManageStaff = (bool) request()->user()?->can('manage stores');

        return Inertia::render('Admin/Store/Show', [
            'canManageStaff' => $canManageStaff,
            'merchantPermissions' => collect(\App\Support\MerchantPermissions::ALL)->map(fn ($l, $k) => ['key' => $k, 'ar' => $l[0], 'en' => $l[1]])->values(),
            'store' => [
                'id' => $store->id,
                'title' => $store->getTranslations('title'),
                'description' => $store->getTranslations('description'),
                'short_description' => $store->getTranslations('short_description'),
                'categories' => $store->categories->map(fn ($c) => $c->getTranslations('name'))->values(),
                'youtube_link' => $store->youtube_link,
                'online_only' => (bool) $store->online_only,
                'websites' => $store->websites ?? [],
                'app_store_url' => $store->app_store_url,
                'google_play_url' => $store->google_play_url,
                'social_links' => $store->social_links ?? [],
                'coupons' => $store->coupons ?? [],
                'offer_percent_from' => $store->offer_percent_from,
                'offer_percent_to' => $store->offer_percent_to,
                'sales_name' => $store->sales?->displayName(),
                'contracted_at' => $store->contracted_at?->toDateString(),
                'managers' => $store->managers->map(fn (\App\Models\StoreManager $m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'position' => $m->position,
                    'phones' => $m->phones ?? [],
                ])->values(),
                'contract' => $store->contract,
                'staff' => $canManageStaff ? \App\Http\Controllers\Admin\Store\Staff\AdminStoreStaffController::payload($store) : [],
                'staff_log' => $canManageStaff ? \App\Http\Controllers\Admin\Store\Staff\AdminStoreStaffController::logPayload($store) : [],
                'abs_location_id' => $store->abs_location_id,
                'abs_location_label' => $store->abs_location_label,
                'logo' => $store->logo,
                'header' => $store->header,
                'gallery' => $store->gallery,
                'products_count' => $store->products_count,
                'creator_name' => $store->creator?->name,
                'created_at' => $store->created_at?->format('Y-m-d H:i'),
                'branches' => $store->branches->map(fn (StoreBranch $branch) => [
                    'id' => $branch->id,
                    'name' => $branch->getTranslations('name'),
                    'address' => $branch->getTranslations('address'),
                    'area' => $branch->getTranslations('area'),
                    'governorate' => $branch->governorate?->getTranslations('name'),
                    'city' => $branch->city?->getTranslations('name'),
                    'latitude' => $branch->latitude,
                    'longitude' => $branch->longitude,
                    'google_location_url' => $branch->google_location_url,
                    'phone' => $branch->phone,
                ]),
            ],
        ]);
    }
}
