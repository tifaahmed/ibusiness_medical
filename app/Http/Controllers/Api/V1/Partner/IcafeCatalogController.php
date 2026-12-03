<?php

namespace App\Http\Controllers\Api\V1\Partner;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Guest\ProductResource;
use App\Models\Offer;
use App\Models\User;
use App\Support\OtpMasterCode;
use App\Support\OtpSettings;
use App\Models\Product;
use App\Models\ProductType;
use App\Support\MobileImage;
use Illuminate\Http\JsonResponse;

/**
 * What the iCafe storefront (icafe-next) may show: ONLY the products and offers an admin
 * ticked "Show on the iCafe site" for. Key-gated (`X-Api-Key`) and read-only.
 *
 * Every translatable field is returned as the whole locale map ({ar, en}) so the storefront
 * stores one copy and picks the language itself. `cost_price`, `profit_price` and `admin_note`
 * are never sent — they are what the shop pays and makes.
 */
class IcafeCatalogController extends Controller
{
    public function products(): JsonResponse
    {
        $products = Product::query()
            // ICAFE_SHOW_ALL=true is a TEST switch: every visible product is sent, ticked or not.
            ->when(! config('services.icafe.show_all'), fn ($q) => $q->where('show_on_icafe', true))
            ->where('is_visible', true)
            ->with(['productType', 'tags', 'media', 'galleries', 'store'])
            ->orderBy('id')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'slug' => $p->slug,
                'name' => $p->getTranslations('name'),
                'short_subject' => $p->getTranslations('short_subject'),
                'description' => $p->getTranslations('description'),
                'meta_title' => $p->getTranslations('meta_title'),
                'meta_description' => $p->getTranslations('meta_description'),
                'meta_keywords' => $p->getTranslations('meta_keywords'),
                'canonical_url' => $p->canonical_url,
                'og_image' => $p->og_image ?: null,
                'store' => $p->store ? ['id' => $p->store->id, 'name' => $p->store->getTranslations('title')] : null,
                'points_payable' => (bool) $p->points_payable,
                'points_max' => $p->pointsCap(),
                'wallet_payable' => (bool) $p->wallet_payable,
                'banner_config' => ProductResource::resolvedBannerConfig($p),
                'created_at' => $p->created_at?->toAtomString(),
                'old_price' => $p->old_price,
                'new_price' => $p->new_price,
                'price' => ProductResource::sellingPrice($p),
                'discount_percent' => ProductResource::discountPercent($p),
                'is_purchasable' => (bool) $p->is_purchasable,
                'image' => MobileImage::pick($p->getFirstMediaUrl('large_image'), $p->getFirstMediaUrl('small_image'), ($p->gallery[0]['url'] ?? null)),
                'thumbnail' => MobileImage::pick($p->getFirstMediaUrl('small_image'), $p->getFirstMediaUrl('large_image'), ($p->gallery[0]['url'] ?? null)),
                'gallery' => MobileImage::list([$p->getFirstMediaUrl('large_image'), $p->getFirstMediaUrl('small_image'), ...array_column($p->gallery, 'url')]),
                'product_type' => $p->productType ? ['id' => $p->productType->id, 'slug' => $p->productType->slug, 'name' => $p->productType->getTranslations('name')] : null,
                'tags' => $p->tags->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'icon' => $t->icon, 'color' => $t->color])->values(),
                'updated_at' => $p->updated_at?->toAtomString(),
            ])->values();

        return response()->json(['data' => $products, 'generated_at' => now()->toAtomString()]);
    }

    /** Product categories ticked "Show on the iCafe site" (with how many of their products are sent). */
    public function categories(): JsonResponse
    {
        $types = ProductType::query()
            ->where('show_on_icafe', true)
            ->orderBy('id')
            ->get()
            ->map(fn (ProductType $t) => [
                'id' => $t->id,
                'slug' => $t->slug,
                'name' => $t->getTranslations('name'),
                'updated_at' => $t->updated_at?->toAtomString(),
            ])->values();

        return response()->json(['data' => $types, 'generated_at' => now()->toAtomString()]);
    }

    /**
     * The phone-login (OTP) policy as it stands, for iCafe's dashboard to show. Read-only and secret-free:
     * no code of any kind (site, master or per-member) is ever returned — only whether one is set,
     * its length, its expiry and how many members hold one.
     */
    public function otp(): JsonResponse
    {
        $master = OtpMasterCode::summary();

        return response()->json(['data' => [
            'sms_enabled_setting' => \App\Support\SiteSettings::get(OtpSettings::SMS_ENABLED, true) === true,
            'sms_gateway_configured' => \App\Services\Sms\SmsGateway::isConfigured(),
            'delivers_by_sms' => OtpSettings::deliversBySms(),
            'fixed_code_set' => OtpSettings::fixedCode() !== null,
            'fixed_code_length' => OtpSettings::fixedCode() !== null ? strlen((string) OtpSettings::fixedCode()) : null,
            'code_length' => OtpSettings::length(),
            'ttl_minutes' => OtpSettings::ttlMinutes(),
            'message_template' => trim((string) \App\Support\SiteSettings::get(OtpSettings::MESSAGE, OtpSettings::DEFAULT_MESSAGE)),
            'master' => ['enabled' => $master['enabled'], 'active' => $master['active'], 'length' => $master['length'], 'expires_at' => $master['expires_at']],
            'members_with_fixed_code' => User::withActiveFixedCode()->count(),
        ], 'generated_at' => now()->toAtomString()]);
    }

    /**
     * Orders placed from the iCafe site (source = "icafe"), newest first, for iCafe's dashboard to DISPLAY.
     * Read-only. Never sent: ip address, user agent, payment gateway ids, internal admin marks.
     */
    public function orders(): JsonResponse
    {
        $orders = \App\Models\Order::query()
            ->where('source', 'icafe')
            ->with('products')
            ->latest('id')
            ->limit(500)
            ->get()
            ->map(fn ($o) => [
                'id' => $o->id,
                'order_code' => $o->order_code,
                'customer_full_name' => $o->customer_full_name,
                'customer_phone' => $o->customer_phone,
                'customer_governorate' => $o->customer_governorate,
                'customer_city' => $o->customer_city,
                'customer_address' => $o->customer_address,
                'notes' => $o->notes,
                'total_amount' => (float) $o->total_amount,
                'delivery_price' => (float) $o->delivery_price,
                'payment_type' => $o->payment_type,
                'payment_status' => $o->payment_status,
                'delivery_status' => $o->delivery_status,
                'order_status' => $o->order_status,
                'items_count' => $o->products->count(),
                'created_at' => optional($o->created_at)->toAtomString(),
                'updated_at' => optional($o->updated_at)->toAtomString(),
            ])->values();

        return response()->json(['data' => $orders, 'generated_at' => now()->toAtomString()]);
    }

    public function offers(): JsonResponse
    {
        $offers = Offer::query()
            ->where('show_on_icafe', true)
            ->with(['offerable', 'media'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Offer $o) => [
                'id' => $o->id,
                'slug' => $o->slug,
                'title' => $o->getTranslations('title'),
                'short_description' => $o->getTranslations('short_description'),
                'full_description' => $o->getTranslations('full_description'),
                'phone' => $o->phone,
                'price' => $o->price,
                'old_price' => $o->old_price,
                'discount_percentage' => $o->discount_percentage,
                'image' => MobileImage::pick($o->mobile_image, $o->image, $o->mobile_thumbnail, $o->thumbnail),
                'thumbnail' => MobileImage::pick($o->mobile_thumbnail, $o->thumbnail, $o->mobile_image, $o->image),
                'offerable_name' => $o->offerable?->name,
                'updated_at' => $o->updated_at?->toAtomString(),
            ])->values();

        return response()->json(['data' => $offers, 'generated_at' => now()->toAtomString()]);
    }
}
