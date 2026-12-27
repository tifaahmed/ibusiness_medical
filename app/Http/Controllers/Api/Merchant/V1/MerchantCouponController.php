<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\PromoLog;
use App\Models\PromoRedemption;
use App\Models\Store;
use App\Support\PromoCodes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A store's own coupons. They are rows of `promo_codes` with `owner_store_id`, priced by {@see PromoCodes} like every
 * other code and seen and edited by the administration at /admin/promo-codes. A store reaches only its own rows, only
 * its own products, and nothing the administration has locked.
 */
class MerchantCouponController extends Controller
{
    private const TYPES = [PromoCode::TYPE_PERCENT, PromoCode::TYPE_FIXED];

    private const STATES = ['running', 'off', 'scheduled', 'expired'];

    public function index(Request $request, Store $store): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $state = in_array($request->query('state'), self::STATES, true) ? $request->query('state') : null;
        $trash = $request->boolean('trash');

        $page = $this->mine($store)
            ->when($trash, fn ($query) => $query->onlyTrashed())
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('code', 'like', "%{$q}%")->orWhere('title', 'like', "%{$q}%")))
            ->when($state === 'off', fn ($query) => $query->where('is_active', false))
            ->when($state === 'expired', fn ($query) => $query->where('is_active', true)->where('ends_at', '<=', now()))
            ->when($state === 'scheduled', fn ($query) => $query->where('is_active', true)->where('starts_at', '>', now()))
            ->when($state === 'running', fn (Builder $query) => $query->where('is_active', true)
                ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now())))
            ->withCount([
                'redemptions as used_count' => fn ($query) => $query->where('status', PromoRedemption::USED),
                'redemptions as held_count' => fn ($query) => $query->where('status', PromoRedemption::RESERVED),
            ])
            ->latest('id')
            ->paginate(20);

        $products = $this->productCards($store, $page->getCollection()->flatMap(fn (PromoCode $p) => $p->product_ids ?? [])->unique()->all());

        return response()->json([
            'data' => $page->getCollection()->map(fn (PromoCode $p) => $this->payload($p, $products) + [
                'used' => (int) $p->used_count, 'held' => (int) $p->held_count,
            ])->values(),
            'meta' => [
                'currentPage' => $page->currentPage(), 'lastPage' => $page->lastPage(), 'perPage' => $page->perPage(), 'total' => $page->total(),
                // The platform's main switch: off = no code is accepted anywhere, so the store must be told.
                'enabled' => PromoCodes::enabled(),
            ],
        ]);
    }

    /** Every product of the store, for the picker: id, name, picture and price. */
    public function products(Store $store): JsonResponse
    {
        return response()->json(['data' => array_values($this->productCards($store))]);
    }

    public function show(Store $store, int $coupon): JsonResponse
    {
        $promo = $this->find($store, $coupon, true);

        // Order code and money only: the buyer's name and phone are not part of the coupon report.
        $uses = $promo->redemptions()->with('order:id,order_code')->latest('id')->limit(50)->get()
            ->map(fn (PromoRedemption $r) => [
                'id' => $r->id, 'status' => $r->status, 'orderId' => $r->order_id, 'orderCode' => $r->order?->order_code,
                'discount' => (float) $r->discount, 'createdAt' => $r->created_at?->toISOString(),
            ])->values();

        return response()->json(['data' => $this->payload($promo, $this->productCards($store, $promo->product_ids ?? [])) + [
            'uses' => $uses,
            'used' => $promo->redemptions()->where('status', PromoRedemption::USED)->count(),
            'held' => $promo->redemptions()->where('status', PromoRedemption::RESERVED)->count(),
            'discountGiven' => (float) $promo->redemptions()->where('status', PromoRedemption::USED)->sum('discount'),
        ]]);
    }

    public function store(Request $request, Store $store): JsonResponse
    {
        $data = $this->validated($request, $store, null);
        $promo = $this->write($store, 'created', null, function () use ($data, $store, $request) {
            return PromoCode::query()->create($data + [
                'owner_store_id' => $store->id, 'created_by' => $request->user()->id,
                'contexts' => [PromoCodes::CONTEXT_PRODUCTS], 'audience' => PromoCode::AUDIENCE_ALL, 'first_purchase_only' => false,
                'allow_with_points' => true, 'allow_with_wallet' => true, 'allow_with_referral' => true,
            ]);
        });
        $this->audit($promo, 'created', $request, $store, $promo->only(array_keys($data)));

        return response()->json(['data' => $this->payload($promo->fresh(), $this->productCards($store, $promo->product_ids ?? []))], 201);
    }

    public function update(Request $request, Store $store, int $coupon): JsonResponse
    {
        $promo = $this->editable($store, $coupon);
        $data = $this->validated($request, $store, $promo);
        $before = $promo->only(array_keys($data));
        $this->write($store, 'updated', $promo, fn () => tap($promo)->update($data));

        if ($promo->wasChanged()) {
            $changed = array_flip(array_keys($promo->getChanges()));
            $this->audit($promo, 'updated', $request, $store, ['before' => array_intersect_key($before, $changed), 'after' => array_intersect_key($promo->only(array_keys($data)), $changed)]);
        }

        return response()->json(['data' => $this->payload($promo->fresh(), $this->productCards($store, $promo->product_ids ?? []))]);
    }

    public function toggle(Request $request, Store $store, int $coupon): JsonResponse
    {
        $promo = $this->editable($store, $coupon);
        $this->write($store, 'toggled', $promo, fn () => tap($promo)->update(['is_active' => ! $promo->is_active]));
        $this->audit($promo, 'toggled', $request, $store, ['is_active' => $promo->is_active]);

        return response()->json(['data' => $this->payload($promo, $this->productCards($store, $promo->product_ids ?? []))]);
    }

    /** To the trash: the code stops working, its usage and log stay, and it can be restored. */
    public function destroy(Request $request, Store $store, int $coupon): JsonResponse
    {
        $promo = $this->editable($store, $coupon);
        $this->write($store, 'deleted', $promo, fn () => tap($promo)->delete());
        $this->audit($promo, 'deleted', $request, $store);

        return response()->json(['ok' => true]);
    }

    public function restore(Request $request, Store $store, int $coupon): JsonResponse
    {
        $promo = $this->mine($store)->onlyTrashed()->findOrFail($coupon);
        $this->assertUnlocked($promo);
        $this->write($store, 'restored', $promo, fn () => tap($promo)->restore());
        $this->audit($promo, 'restored', $request, $store);

        return response()->json(['data' => $this->payload($promo, $this->productCards($store, $promo->product_ids ?? []))]);
    }

    private function mine(Store $store): Builder
    {
        return PromoCode::query()->where('owner_store_id', $store->id);
    }

    private function find(Store $store, int $id, bool $withTrashed = false): PromoCode
    {
        return $this->mine($store)->when($withTrashed, fn ($q) => $q->withTrashed())->findOrFail($id);
    }

    private function editable(Store $store, int $id): PromoCode
    {
        return tap($this->find($store, $id), $this->assertUnlocked(...));
    }

    private function assertUnlocked(PromoCode $promo): void
    {
        abort_if($promo->locked_by_admin, 403, $this->say('الإدارة وقفت الكوبون ده، تواصل معاهم.', 'The administration has stopped this coupon. Contact them.'));
    }

    private function validated(Request $request, Store $store, ?PromoCode $existing): array
    {
        $request->merge(['code' => PromoCodes::normalize($request->input('code'))]);
        $percent = $request->input('discount_type') === PromoCode::TYPE_PERCENT;

        $data = $request->validate([
            // Codes are typed by buyers without saying which store, so one text belongs to one coupon on the whole platform.
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[\p{L}\p{N}_\-]+$/u', Rule::unique('promo_codes', 'code')->ignore($existing?->id)],
            'title' => ['nullable', 'string', 'max:190'],
            'is_active' => ['required', 'boolean'],
            'discount_type' => ['required', Rule::in(self::TYPES)],
            'value' => ['required', 'numeric', 'gt:0', $percent ? 'max:100' : 'max:1000000'],
            'max_discount' => ['nullable', 'numeric', 'min:0.01', 'max:1000000'],
            'min_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', ...($request->filled('starts_at') ? ['after:starts_at'] : [])],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'scope' => ['required', Rule::in(['all', 'selected'])],
            'product_ids' => ['exclude_unless:scope,selected', 'required', 'array', 'min:1', 'max:2000'],
            'product_ids.*' => ['integer', Rule::exists('products', 'id')->where('store_id', $store->id)],
        ], [
            'code.unique' => $this->say('الكود ده مستخدم قبل كده، اختار غيره.', 'This code is already taken, choose another.'),
            'code.regex' => $this->say('حروف وأرقام و - و _ بس.', 'Only letters, digits, - and _.'),
            'product_ids.required' => $this->say('اختار منتج واحد على الأقل أو اختار «كل منتجاتي».', 'Pick at least one product, or choose “All my products”.'),
            'product_ids.*.exists' => $this->say('فيه منتج مش من منتجات متجرك.', 'One of these products is not yours.'),
        ]);

        // A code that was already used keeps its text: the orders and receipts name it.
        if ($existing && $data['code'] !== $existing->code && $existing->redemptions()->exists()) {
            throw ValidationException::withMessages(['code' => [$this->say('الكود ده اتستخدم، مينفعش اسمه يتغير.', 'This code was already used, so its text cannot change.')]]);
        }

        $data['product_ids'] = $data['scope'] === 'selected' ? array_values(array_unique(array_map('intval', $data['product_ids']))) : null;
        unset($data['scope']);
        if (! $percent) {
            $data['max_discount'] = null;
        }

        return $data;
    }

    /** @return array<int, array{id: int, name: string, image: ?string, price: float}> */
    private function productCards(Store $store, ?array $ids = null): array
    {
        if ($ids === []) {
            return [];
        }

        return Product::query()->with('media')->where('store_id', $store->id)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->latest('id')->get()
            ->mapWithKeys(fn (Product $p) => [$p->id => [
                'id' => $p->id,
                'name' => (string) ($p->getTranslations('name')['ar'] ?? $p->getTranslations('name')['en'] ?? $p->slug),
                'image' => $p->getFirstMediaUrl('small_image') ?: ($p->getFirstMediaUrl('large_image') ?: null),
                'price' => (float) ($p->new_price ?? 0),
            ]])->all();
    }

    private function payload(PromoCode $p, array $products): array
    {
        $ids = $p->product_ids ?? [];
        // Deleted products are left out of what is shown; a code that picked products never widens to «all».
        $chosen = array_values(array_filter(array_map(fn ($id) => $products[(int) $id] ?? null, $ids)));

        return [
            'id' => $p->id,
            'code' => $p->code,
            'title' => $p->title,
            'is_active' => $p->is_active,
            'locked' => $p->locked_by_admin,
            'state' => match (true) {
                ! $p->is_active => 'off',
                (bool) $p->ends_at?->isPast() => 'expired',
                (bool) $p->starts_at?->isFuture() => 'scheduled',
                default => 'running',
            },
            'discount_type' => $p->discount_type,
            'value' => (float) $p->value,
            'max_discount' => $p->max_discount === null ? null : (float) $p->max_discount,
            'min_amount' => $p->min_amount === null ? null : (float) $p->min_amount,
            'starts_at' => $p->starts_at?->format('Y-m-d\TH:i'),
            'ends_at' => $p->ends_at?->format('Y-m-d\TH:i'),
            'usage_limit' => $p->usage_limit,
            'per_user_limit' => $p->per_user_limit,
            'scope' => $ids === [] ? 'all' : 'selected',
            'product_ids' => array_column($chosen, 'id'),
            'products' => $chosen,
            'trashed' => $p->trashed(),
        ];
    }

    private function write(Store $store, string $action, ?PromoCode $promo, \Closure $work): mixed
    {
        try {
            return $work();
        } catch (Throwable $e) {
            Log::error('merchant.coupon_write_failed', ['store_id' => $store->id, 'coupon_id' => $promo?->id, 'action' => $action, 'error' => $e->getMessage()]);
            throw $e;
        }
    }

    /** Filed with the administration's own promo log; a failed log never fails the save. */
    private function audit(PromoCode $promo, string $action, Request $request, Store $store, array $details = []): void
    {
        try {
            PromoLog::record([
                'promo_code_id' => $promo->id, 'code' => $promo->code, 'action' => $action, 'user_id' => $request->user()?->id,
                'ip_address' => $request->ip(), 'details' => ['by_store' => $store->id] + $details,
            ]);
        } catch (Throwable $e) {
            Log::warning('merchant.coupon_log_failed', ['coupon_id' => $promo->id, 'message' => $e->getMessage()]);
        }
    }

    private function say(string $ar, string $en): string
    {
        return app()->getLocale() === 'ar' ? $ar : $en;
    }
}
