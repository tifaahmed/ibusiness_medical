<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\PromoCode;
use App\Models\PromoLog;
use App\Models\PromoRedemption;
use App\Models\Sales;
use App\Models\Setting;
use App\Models\Store;
use App\Support\PhoneNumbers;
use App\Support\Promo\PromoMoney;
use App\Support\PromoCodes;
use App\Support\SiteSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Promo codes at /admin/promo-codes: make them (one, or a batch of single codes), switch them on and off, and read who
 * used each one and every try that was refused. Permission `manage promo codes`.
 */
class PromoCodeController extends Controller
{
    private const MAX_BATCH = 500;

    public function index(Request $request): Response
    {
        $f = [
            'search' => trim((string) $request->input('search', '')),
            'state' => in_array($request->input('state'), ['running', 'off', 'scheduled', 'expired'], true) ? $request->input('state') : '',
            'context' => in_array($request->input('context'), PromoCodes::CONTEXTS, true) ? $request->input('context') : '',
            'sales_id' => $request->integer('sales_id') ?: '',
            // Whose codes: '' = all, 'platform' = the administration's, a number = that store's.
            'owner' => $request->input('owner') === 'platform' ? 'platform' : ($request->integer('owner') ?: ''),
        ];

        $page = PromoCode::query()->with(['sales', 'ownerStore'])
            ->when($f['owner'] === 'platform', fn ($q) => $q->whereNull('owner_store_id'))
            ->when(is_int($f['owner']), fn ($q) => $q->where('owner_store_id', $f['owner']))
            ->withCount(['redemptions as used_count' => fn ($q) => $q->where('status', PromoRedemption::USED), 'redemptions as held_count' => fn ($q) => $q->where('status', PromoRedemption::RESERVED)])
            ->when($f['sales_id'] !== '', fn ($q) => $q->where('sales_id', $f['sales_id']))
            ->when($f['search'] !== '', fn ($q) => $q->where(fn ($w) => $w->where('code', 'like', "%{$f['search']}%")->orWhere('title', 'like', "%{$f['search']}%")->orWhere('batch', $f['search'])))
            ->when($f['context'] !== '', fn ($q) => $q->whereJsonContains('contexts', $f['context']))
            ->when($f['state'] === 'off', fn ($q) => $q->where('is_active', false))
            ->when($f['state'] === 'scheduled', fn ($q) => $q->where('is_active', true)->where('starts_at', '>', now()))
            ->when($f['state'] === 'expired', fn ($q) => $q->where('ends_at', '<=', now()))
            ->when($f['state'] === 'running', fn (Builder $q) => $q->where('is_active', true)
                ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
                ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>', now())))
            ->latest('id')->paginate(30)->withQueryString();

        // With a rep chosen, the figures on top are that rep's codes (deleted ones too: their money still counted).
        $uses = fn () => PromoRedemption::query()->when($f['sales_id'] !== '', fn ($q) => $q->whereIn('promo_redemptions.promo_code_id', PromoCode::withTrashed()->where('sales_id', $f['sales_id'])->select('id')));
        $money = PromoMoney::totals($uses());
        $perCode = PromoMoney::perCode($page->getCollection()->modelKeys());

        return Inertia::render('Admin/PromoCode/Index', [
            'enabled' => PromoCodes::enabled(),
            'rows' => $page->getCollection()->map(fn (PromoCode $p) => $this->row($p) + [
                'used' => (int) $p->used_count, 'held' => (int) $p->held_count,
            ] + ($perCode[$p->id] ?? PromoMoney::none()))->all(),
            'meta' => ['last_page' => $page->lastPage(), 'links' => $page->linkCollection()->all(), 'total' => $page->total()],
            'totals' => [
                'codes' => PromoCode::query()->when($f['sales_id'] !== '', fn ($q) => $q->where('sales_id', $f['sales_id']))->count(),
                'undelivered' => $uses()->where('status', PromoRedemption::USED)->count() - $money['completed'],
                'held' => $uses()->where('status', PromoRedemption::RESERVED)->count(),
            ] + $money,
            'filters' => $f,
            'sales' => Sales::pickerOptions(),
            'owners' => $this->storeOptions(PromoCode::query()->whereNotNull('owner_store_id')->distinct()->pluck('owner_store_id')->all()),
        ]);
    }

    /** The main switch: off = no code is accepted anywhere. */
    public function enabled(Request $request): RedirectResponse
    {
        $on = $request->validate(['enabled' => ['required', 'boolean']])['enabled'];
        SiteSettings::put(PromoCodes::ENABLED, (bool) $on, Setting::TYPE_BOOLEAN);
        SiteSettings::forget();
        PromoLog::record(['action' => 'toggled', 'admin_id' => Auth::id(), 'ip_address' => $request->ip(), 'details' => ['main_switch' => (bool) $on]]);

        return back()->with('success', $on ? 'Promo codes are on.' : 'Promo codes are off.');
    }

    public function create(): Response
    {
        return Inertia::render('Admin/PromoCode/Form', ['promo' => null] + $this->options());
    }

    public function edit(PromoCode $promoCode): Response
    {
        return Inertia::render('Admin/PromoCode/Form', [
            'promo' => $this->row($promoCode) + ['has_uses' => $promoCode->redemptions()->exists()],
        ] + $this->options());
    }

    public function store(Request $request): RedirectResponse
    {
        $count = (int) $request->input('count', 1);
        $data = $this->validated($request, null, $count > 1);

        try {
            $made = DB::transaction(function () use ($data, $count, $request) {
                if ($count <= 1) {
                    return [PromoCode::query()->create($data + ['created_by' => Auth::id()])];
                }

                // A batch: the same rules under many random codes, each starting with the typed prefix.
                $batch = 'B'.now()->format('ymdHis').Str::upper(Str::random(3));
                $prefix = $data['code'];
                $made = [];
                while (count($made) < $count) {
                    $code = $prefix.'-'.$this->random(6);
                    if (PromoCode::withTrashed()->where('code', $code)->exists()) {
                        continue;
                    }
                    $made[] = PromoCode::query()->create(['code' => $code, 'batch' => $batch, 'created_by' => Auth::id()] + $data);
                }

                return $made;
            });
        } catch (Throwable $exception) {
            Log::error('Promo code could not be created.', ['admin_id' => Auth::id(), 'count' => $count, 'message' => $exception->getMessage(), 'trace' => $exception->getTraceAsString()]);

            return back()->withInput()->with('error', 'The code could not be saved. See the application log.');
        }

        foreach ($made as $promo) {
            $this->logAdmin('created', $promo, $request, $promo->only((new PromoCode)->getFillable()));
        }

        return count($made) === 1
            ? redirect()->route('admin.promo-codes.show', $made[0])->with('success', 'Promo code created.')
            : redirect()->route('admin.promo-codes.index', ['search' => $made[0]->batch])->with('success', count($made).' codes created.');
    }

    public function update(Request $request, PromoCode $promoCode): RedirectResponse
    {
        $data = $this->validated($request, $promoCode, false);
        $before = $promoCode->only(array_keys($data));
        $promoCode->fill($data);
        // A store's code the administration switches off stays off until the administration switches it on.
        if ($promoCode->owner_store_id !== null && $promoCode->isDirty('is_active')) {
            $promoCode->locked_by_admin = ! $promoCode->is_active;
        } elseif ($promoCode->owner_store_id === null) {
            $promoCode->locked_by_admin = false;
        }
        $promoCode->save();

        if ($promoCode->wasChanged()) {
            $changed = array_keys($promoCode->getChanges());
            $this->logAdmin('updated', $promoCode, $request, ['before' => array_intersect_key($before, array_flip($changed)), 'after' => $promoCode->only(array_intersect($changed, array_keys($data)))]);
        }

        return redirect()->route('admin.promo-codes.show', $promoCode)->with('success', 'Promo code saved.');
    }

    public function toggle(Request $request, PromoCode $promoCode): RedirectResponse
    {
        $on = ! $promoCode->is_active;
        $promoCode->update(['is_active' => $on, 'locked_by_admin' => ! $on && $promoCode->owner_store_id !== null]);
        $this->logAdmin('toggled', $promoCode, $request, ['is_active' => $promoCode->is_active]);

        return back()->with('success', $promoCode->is_active ? 'The code is on.' : 'The code is off.');
    }

    /** Soft delete: the code stops working; its usage and logs stay. */
    public function destroy(Request $request, PromoCode $promoCode): RedirectResponse
    {
        // Deleted by the administration: the owning store cannot restore it.
        if ($promoCode->owner_store_id !== null) {
            $promoCode->update(['locked_by_admin' => true]);
        }
        $promoCode->delete();
        $this->logAdmin('deleted', $promoCode, $request);

        return redirect()->route('admin.promo-codes.index')->with('success', 'Promo code deleted.');
    }

    public function show(Request $request, PromoCode $promoCode): Response
    {
        $status = in_array($request->input('status'), [PromoRedemption::RESERVED, PromoRedemption::USED, PromoRedemption::RELEASED], true) ? $request->input('status') : '';

        $uses = $promoCode->redemptions()->with(['order', 'subscription', 'user:id,name,phone'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->latest('id')->paginate(25, ['*'], 'uses')->withQueryString();
        $logs = $promoCode->logs()->with(['admin:id,name', 'user:id,name'])->latest('id')->paginate(25, ['*'], 'logs')->withQueryString();
        $sums = $promoCode->redemptions()->selectRaw('status, COUNT(*) as n')->groupBy('status')->get()->keyBy('status');
        $money = PromoMoney::totals(PromoRedemption::query()->where('promo_redemptions.promo_code_id', $promoCode->id));
        $done = PromoRedemption::query()->completed()->whereIn('promo_redemptions.id', $uses->getCollection()->modelKeys())->pluck('promo_redemptions.id')->flip();

        return Inertia::render('Admin/PromoCode/Show', [
            'promo' => $this->row($promoCode) + ['created_by' => $promoCode->creator?->name, 'created_at' => $promoCode->created_at?->format('Y-m-d H:i')],
            'names' => $this->namesFor($promoCode),
            'totals' => [
                'undelivered' => (int) ($sums->get('used')?->n ?? 0) - $money['completed'],
                'held' => (int) ($sums->get('reserved')?->n ?? 0), 'released' => (int) ($sums->get('released')?->n ?? 0),
                'refused' => $promoCode->logs()->where('action', 'rejected')->count(),
            ] + $money,
            'uses' => [
                'data' => $uses->getCollection()->map(fn (PromoRedemption $r) => $this->use($r) + ['completed' => $done->has($r->id)])->all(),
                'links' => $uses->linkCollection()->all(), 'last_page' => $uses->lastPage(),
            ],
            'logs' => [
                'data' => $logs->getCollection()->map(fn (PromoLog $l) => [
                    'id' => $l->id, 'action' => $l->action, 'reason' => $l->reason, 'context' => $l->context, 'channel' => $l->channel,
                    'who' => $l->admin?->name ?? $l->user?->name, 'is_admin' => $l->admin_id !== null, 'phone' => $l->phone, 'ip' => $l->ip_address,
                    'details' => $l->details, 'at' => $l->created_at?->format('Y-m-d H:i:s'),
                ])->all(),
                'links' => $logs->linkCollection()->all(), 'last_page' => $logs->lastPage(),
            ],
            'filters' => ['status' => $status],
        ]);
    }

    /** Every use as CSV (Excel reads the BOM as UTF-8). One code, or all of them. */
    public function export(Request $request): StreamedResponse
    {
        $id = $request->integer('promo');

        return response()->streamDownload(function () use ($id) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Code', 'Status', 'Where', 'Name', 'Phone', 'Card', 'Order', 'Membership payment', 'Subtotal', 'Discount', 'Shipping discount', 'Channel', 'IP', 'Sales rep', 'Paid and delivered', 'Delivery charge', 'Money collected']);

            PromoRedemption::query()->with(['order', 'subscription', 'promoCode.sales', 'user:id,name,phone'])
                ->when($id, fn ($q) => $q->where('promo_code_id', $id))->orderBy('id')
                ->chunkById(500, function ($rows) use ($out) {
                    $done = PromoRedemption::query()->completed()->whereIn('promo_redemptions.id', $rows->modelKeys())->pluck('promo_redemptions.id')->flip();
                    foreach ($rows as $r) {
                        $u = $this->use($r);
                        // A cell starting with = + - @ is a formula to a spreadsheet; names are typed by buyers.
                        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v;
                        fputcsv($out, array_map($safe, [$u['at'], $r->code, $u['status'], $u['context'], $u['name'], $u['phone'], $u['membership_number'], $u['order_code'], $u['subscription_id'], $u['subtotal'], $u['discount'], $u['shipping_discount'], $u['channel'], $u['ip'], $r->promoCode?->sales?->displayName(), $done->has($r->id) ? 'yes' : 'no', $u['shipping'], $u['collected']]));
                    }
                });
            fclose($out);
        }, 'promo-code-uses-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function use(PromoRedemption $r): array
    {
        return [
            'id' => $r->id, 'status' => $r->status, 'context' => $r->context, 'name' => $r->name ?: $r->user?->name, 'phone' => $r->phone ?: $r->user?->phone,
            'membership_number' => $r->membership_number, 'order_code' => $r->order?->order_code, 'order_trashed' => (bool) $r->order?->deleted_at,
            'subscription_id' => $r->membership_subscription_id, 'subtotal' => (float) $r->subtotal, 'discount' => (float) $r->discount,
            'shipping_discount' => (float) $r->shipping_discount, 'channel' => $r->channel, 'ip' => $r->ip_address,
            'at' => $r->created_at?->format('Y-m-d H:i'), 'used_at' => $r->used_at?->format('Y-m-d H:i'), 'released_at' => $r->released_at?->format('Y-m-d H:i'),
        ] + PromoMoney::of($r);
    }

    private function row(PromoCode $p): array
    {
        $state = match (true) {
            ! $p->is_active => 'off',
            (bool) $p->ends_at?->isPast() => 'expired',
            (bool) $p->starts_at?->isFuture() => 'scheduled',
            default => 'running',
        };

        $data = [
            'id' => $p->id, 'state' => $state, 'batch' => $p->batch,
            'sales_id' => $p->sales_id, 'sales_name' => $p->sales?->displayName(),
            'owner_store_id' => $p->owner_store_id, 'locked' => $p->locked_by_admin,
            'owner' => $p->ownerStore ? ['id' => $p->ownerStore->id, 'name' => (string) $p->ownerStore->title, 'image' => $p->ownerStore->logo ?: null] : null,
            'value' => (float) $p->value,
            'max_discount' => $p->max_discount === null ? null : (float) $p->max_discount,
            'min_amount' => $p->min_amount === null ? null : (float) $p->min_amount,
            'starts_at' => $p->starts_at?->format('Y-m-d\TH:i'), 'ends_at' => $p->ends_at?->format('Y-m-d\TH:i'),
        ];
        foreach (['code', 'title', 'note', 'is_active', 'discount_type', 'usage_limit', 'per_user_limit', 'audience', 'first_purchase_only', 'allow_with_points', 'allow_with_wallet', 'allow_with_referral'] as $key) {
            $data[$key] = $p->{$key};
        }
        $data['contexts'] = $p->contexts ?? [];
        foreach (PromoCode::LISTS as $key) {
            $data[$key] = $p->{$key} ?? [];
        }

        return $data;
    }

    private function options(): array
    {
        return [
            'sales' => Sales::pickerOptions(),
            'products' => Product::query()->with(['store', 'media'])->orderBy('id')->get()
                ->map(fn (Product $p) => ['id' => $p->id, 'name' => (string) $p->name, 'hint' => (string) $p->store?->title, 'store_id' => $p->store_id,
                    'image' => $p->getFirstMediaUrl('small_image') ?: ($p->getFirstMediaUrl('large_image') ?: null)])->all(),
            'stores' => $this->storeOptions(),
            'productTypes' => ProductType::query()->orderBy('id')->get()->map(fn (ProductType $t) => ['id' => $t->id, 'name' => (string) ($t->name ?? $t->title)])->all(),
        ];
    }

    /** @return list<array{id: int, name: string, image: ?string}> */
    private function storeOptions(?array $ids = null): array
    {
        return Store::query()->with('media')->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))->orderBy('id')->get()
            ->map(fn (Store $s) => ['id' => $s->id, 'name' => (string) $s->title, 'image' => $s->logo ?: null])->all();
    }

    private function namesFor(PromoCode $p): array
    {
        $options = $this->options();
        $names = fn (string $list, ?array $ids) => collect($options[$list])->whereIn('id', $ids ?? [])->pluck('name')->values()->all();

        return ['products' => $names('products', $p->product_ids), 'stores' => $names('stores', $p->store_ids), 'productTypes' => $names('productTypes', $p->product_type_ids)];
    }

    private function validated(Request $request, ?PromoCode $existing, bool $batch): array
    {
        $request->merge([
            'code' => PromoCodes::normalize($request->input('code')),
            'allowed_phones' => array_values(array_filter(array_map(
                fn ($v) => trim(PhoneNumbers::foldDigits((string) $v)),
                is_array($request->input('allowed_phones')) ? $request->input('allowed_phones') : preg_split('/[\s,;،]+/u', (string) $request->input('allowed_phones')),
            ), 'filled')),
        ]);

        $ids = fn (string $table) => ['nullable', 'array'];

        $data = $request->validate([
            'count' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_BATCH],
            'code' => ['required', 'string', 'min:2', $batch ? 'max:30' : 'max:40', 'regex:/^[\p{L}\p{N}_\-]+$/u',
                ...($batch ? [] : [Rule::unique('promo_codes', 'code')->ignore($existing?->id)])],
            'title' => ['nullable', 'string', 'max:190'],
            'owner_store_id' => ['sometimes', 'nullable', 'integer', 'exists:stores,id'],
            'sales_id' => ['nullable', 'integer', 'exists:sales,id'],
            'note' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
            'discount_type' => ['required', Rule::in(PromoCode::TYPES)],
            'value' => ['required_unless:discount_type,free_shipping', 'nullable', 'numeric', 'min:0', 'max:1000000',
                function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                    if ($request->input('discount_type') !== PromoCode::TYPE_FREE_SHIPPING && (float) $value <= 0) {
                        $fail('The discount must be more than 0.');
                    }
                    if ($request->input('discount_type') === PromoCode::TYPE_PERCENT && (float) $value > 100) {
                        $fail('A percent cannot be more than 100.');
                    }
                }],
            'max_discount' => ['nullable', 'numeric', 'min:0.01', 'max:1000000'],
            'min_amount' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', ...($request->filled('starts_at') ? ['after:starts_at'] : [])],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:10000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'contexts' => ['required', 'array', 'min:1'],
            'contexts.*' => [Rule::in(PromoCodes::CONTEXTS)],
            'product_ids' => $ids('products'), 'product_ids.*' => ['integer', 'exists:products,id'],
            'store_ids' => $ids('stores'), 'store_ids.*' => ['integer', 'exists:stores,id'],
            'product_type_ids' => $ids('product_types'), 'product_type_ids.*' => ['integer', 'exists:product_types,id'],
            'membership_plans' => ['nullable', 'array'], 'membership_plans.*' => [Rule::in(['month', 'half', 'year'])],
            'relative_plans' => ['nullable', 'array'], 'relative_plans.*' => [Rule::in(['month', 'year'])],
            'member_kinds' => ['nullable', 'array'], 'member_kinds.*' => [Rule::in(['individual', 'company'])],
            'channels' => ['nullable', 'array'], 'channels.*' => [Rule::in(['mobile', 'website'])],
            'allowed_phones' => ['nullable', 'array', 'max:2000'], 'allowed_phones.*' => ['string', 'regex:/^\+?\d{8,15}$/'],
            'audience' => ['required', Rule::in(PromoCode::AUDIENCES)],
            'first_purchase_only' => ['required', 'boolean'],
            'allow_with_points' => ['required', 'boolean'],
            'allow_with_wallet' => ['required', 'boolean'],
            'allow_with_referral' => ['required', 'boolean'],
        ]);
        unset($data['count']);

        // A store's coupon (kept when the form did not send the owner): shop products of that store only, no delivery.
        $owner = array_key_exists('owner_store_id', $data) ? $data['owner_store_id'] : $existing?->owner_store_id;
        if ($owner !== null) {
            if ($data['discount_type'] === PromoCode::TYPE_FREE_SHIPPING) {
                throw ValidationException::withMessages(['discount_type' => ["A store's coupon cannot remove delivery."]]);
            }
            $foreign = Product::query()->whereIn('id', $data['product_ids'] ?? [])->where(fn ($q) => $q->whereNull('store_id')->orWhere('store_id', '!=', $owner))->exists();
            if ($foreign) {
                throw ValidationException::withMessages(['product_ids' => ["Only the owning store's products can be chosen."]]);
            }
            $data['contexts'] = [PromoCodes::CONTEXT_PRODUCTS];
            $data['store_ids'] = $data['product_type_ids'] = $data['membership_plans'] = $data['relative_plans'] = [];
        }

        // A code that was already used keeps its text: the orders and receipts name it.
        if ($existing && $data['code'] !== $existing->code && $existing->redemptions()->exists()) {
            throw ValidationException::withMessages(['code' => ['This code was already used, so its text cannot change.']]);
        }

        $data['value'] = $data['discount_type'] === PromoCode::TYPE_FREE_SHIPPING ? 0 : $data['value'];
        foreach (PromoCode::LISTS as $key) {
            $data[$key] = empty($data[$key]) ? null : array_values($data[$key]);
        }

        return $data;
    }

    /** Letters and digits that cannot be mistaken for one another when read out. */
    private function random(int $length): string
    {
        $alphabet = 'ACDEFGHJKLMNPQRTUVWXY34679';

        return collect(range(1, $length))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');
    }

    private function logAdmin(string $action, PromoCode $promo, Request $request, array $details = []): void
    {
        PromoLog::record(['promo_code_id' => $promo->id, 'code' => $promo->code, 'action' => $action, 'admin_id' => Auth::id(), 'ip_address' => $request->ip(), 'details' => $details]);
    }
}
