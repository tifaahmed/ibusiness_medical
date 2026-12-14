<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductGallery;
use App\Models\ProductLog;
use App\Models\ProductType;
use App\Models\Tag;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MerchantProductController extends Controller
{
    public function index(Request $request, Store $store): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $products = Product::query()
            ->with(['media', 'galleries'])
            ->where('store_id', $store->id)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('name->ar', 'like', "%{$q}%")
                        ->orWhere('name->en', 'like', "%{$q}%")
                        ->orWhere('slug', 'like', "%{$q}%");
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_visible', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_visible', false))
            ->latest('id')
            ->paginate(min((int) $request->query('per_page', 20), 100));

        return response()->json([
            'data' => collect($products->items())->map(fn (Product $p) => $this->payload($p))->values(),
            'meta' => [
                'currentPage' => $products->currentPage(),
                'lastPage' => $products->lastPage(),
                'perPage' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    /** Sets the stock on hand for one product (null = stop tracking it); filed in the product log like any change. */
    public function updateStock(Request $request, Store $store, Product $product): JsonResponse
    {
        $this->assertStore($store, $product);
        $data = $request->validate(['stock' => ['present', 'nullable', 'integer', 'min:0', 'max:1000000']]);

        $old = ['stock_quantity' => $product->stock_quantity];
        $product->forceFill(['stock_quantity' => $data['stock']])->save();
        $this->audit($product, ProductLog::ACTION_UPDATED, $old, ['stock_quantity' => $product->stock_quantity], $request);

        return response()->json(['data' => $this->payload($product->fresh(['media', 'galleries']))]);
    }

    /** Choices for the product form: product types and tags (names in both languages). */
    public function options(Store $store): JsonResponse
    {
        return response()->json(['data' => [
            'product_types' => ProductType::query()->orderBy('id')->get()->map(fn (ProductType $t) => ['id' => $t->id, 'name' => $t->getTranslations('name')])->values(),
            'tags' => Tag::query()->orderBy('id')->get()->map(fn (Tag $t) => ['id' => $t->id, 'name' => $t->getTranslations('name')])->values(),
        ]]);
    }

    public function store(Request $request, Store $store): JsonResponse
    {
        $data = $this->validated($request);
        $payload = $this->toModelPayload($data, $store, $request);

        $product = DB::transaction(function () use ($payload, $data, $request) {
            $product = Product::query()->create($payload);
            $this->saveMedia($product, $request, $data);
            $this->syncTags($product, $request);

            return $product;
        });

        $this->audit($product, ProductLog::ACTION_CREATED, null, $this->snapshot($product), $request);

        return response()->json(['data' => $this->payload($product->fresh())], 201);
    }

    public function show(Store $store, Product $product): JsonResponse
    {
        $this->assertStore($store, $product);
        return response()->json(['data' => $this->payload($product)]);
    }

    public function update(Request $request, Store $store, Product $product): JsonResponse
    {
        $this->assertStore($store, $product);
        $old = $this->snapshot($product);
        $data = $this->validated($request, true);

        DB::transaction(function () use ($product, $data, $store, $request) {
            $product->fill($this->toModelPayload($data, $store, $request, $product));
            $product->save();
            $this->saveMedia($product, $request, $data);
            $this->syncTags($product, $request);
        });

        $this->audit($product, ProductLog::ACTION_UPDATED, $old, $this->snapshot($product->fresh()), $request);

        return response()->json(['data' => $this->payload($product->fresh())]);
    }

    public function destroy(Store $store, Product $product): JsonResponse
    {
        $this->assertStore($store, $product);
        $old = $this->snapshot($product);
        $product->delete();
        $this->audit($product, ProductLog::ACTION_DELETED, $old, null, request());
        return response()->json(['ok' => true]);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';
        return $request->validate([
            'name' => [$required, 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'description_en' => ['nullable', 'string'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_title_en' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string'],
            'meta_description_en' => ['nullable', 'string'],
            'price' => [$required, 'numeric', 'min:0'],
            'old_price' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'in:active,inactive,draft'],
            'is_visible' => ['nullable', 'boolean'],
            'is_purchasable' => ['nullable', 'boolean'],
            'product_type_id' => ['nullable', 'integer', 'exists:product_types,id'],
            'short_subject' => ['nullable', 'string', 'max:500'],
            'short_subject_en' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'meta_keywords_en' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'sync_tags' => ['nullable', 'boolean'],
            'large_image' => ['nullable', 'file'],
            'small_image' => ['nullable', 'file'],
            'remove_large_image' => ['nullable', 'boolean'],
            'remove_small_image' => ['nullable', 'boolean'],
            'gallery' => ['nullable', 'array'],
            'gallery.*' => ['file'],
            'removed_gallery_ids' => ['nullable', 'array'],
            'removed_gallery_ids.*' => ['integer'],
        ]);
    }

    private function toModelPayload(array $data, Store $store, Request $request, ?Product $existing = null): array
    {
        $nameAr = $data['name'] ?? $existing?->getTranslation('name', 'ar') ?? 'Product';
        $nameEn = $data['name_en'] ?? $existing?->getTranslation('name', 'en') ?? $nameAr;
        $status = $data['status'] ?? null;
        $isVisible = array_key_exists('is_visible', $data) ? (bool) $data['is_visible'] : ($status ? $status === 'active' : ($existing?->is_visible ?? true));

        $payload = [
            'name' => ['ar' => $nameAr, 'en' => $nameEn],
            'description' => [
                'ar' => isset($data['description']) ? \App\Support\MerchantHtml::clean($data['description']) : ($existing?->getTranslation('description', 'ar') ?? ''),
                'en' => isset($data['description_en']) ? \App\Support\MerchantHtml::clean($data['description_en']) : ($existing?->getTranslation('description', 'en') ?? ''),
            ],
            'short_subject' => [
                'ar' => $data['short_subject'] ?? $existing?->getTranslation('short_subject', 'ar') ?? '',
                'en' => $data['short_subject_en'] ?? $existing?->getTranslation('short_subject', 'en') ?? '',
            ],
            'meta_keywords' => [
                'ar' => $data['meta_keywords'] ?? $existing?->getTranslation('meta_keywords', 'ar') ?? '',
                'en' => $data['meta_keywords_en'] ?? $existing?->getTranslation('meta_keywords', 'en') ?? '',
            ],
            'canonical_url' => array_key_exists('canonical_url', $data) ? $data['canonical_url'] : $existing?->canonical_url,
            'meta_title' => [
                'ar' => $data['meta_title'] ?? $existing?->getTranslation('meta_title', 'ar') ?? '',
                'en' => $data['meta_title_en'] ?? $existing?->getTranslation('meta_title', 'en') ?? '',
            ],
            'meta_description' => [
                'ar' => $data['meta_description'] ?? $existing?->getTranslation('meta_description', 'ar') ?? '',
                'en' => $data['meta_description_en'] ?? $existing?->getTranslation('meta_description', 'en') ?? '',
            ],
            'slug' => $existing?->slug ?? Str::slug($nameEn ?: $nameAr).'-'.Str::lower(Str::random(6)),
            'is_visible' => $isVisible,
            'is_accessible' => $existing?->is_accessible ?? true,
            'is_purchasable' => array_key_exists('is_purchasable', $data) ? (bool) $data['is_purchasable'] : ($existing?->is_purchasable ?? true),
            'old_price' => array_key_exists('old_price', $data) ? $data['old_price'] : $existing?->old_price,
            'new_price' => array_key_exists('price', $data) ? $data['price'] : $existing?->new_price,
            'cost_price' => array_key_exists('cost_price', $data) ? $data['cost_price'] : $existing?->cost_price,
            // Profit is always price − cost (never taken from the caller), the same rule the order lines archive.
            'profit_price' => $this->profit(
                array_key_exists('price', $data) ? $data['price'] : $existing?->new_price,
                array_key_exists('cost_price', $data) ? $data['cost_price'] : $existing?->cost_price,
            ),
            'created_by' => $existing?->created_by ?? $request->user()->id,
            'product_type_id' => array_key_exists('product_type_id', $data) ? $data['product_type_id'] : $existing?->product_type_id,
            'store_id' => $store->id,
        ];

        return $payload;
    }

    private function payload(Product $p): array
    {
        $name = $p->getTranslations('name') ?? [];
        $tr = fn (string $f) => $p->getTranslations($f) ?: ['ar' => '', 'en' => ''];

        return [
            'id' => $p->id,
            'name' => $name['ar'] ?? $name['en'] ?? $p->slug,
            'name_translations' => $name,
            'slug' => $p->slug,
            'price' => (float) ($p->new_price ?? 0),
            'old_price' => $p->old_price !== null ? (float) $p->old_price : null,
            'cost_price' => $p->cost_price !== null ? (float) $p->cost_price : null,
            'profit_price' => $p->profit_price !== null ? (float) $p->profit_price : null,
            'stock' => $p->stock_quantity !== null ? (int) $p->stock_quantity : null,
            'status' => $p->is_visible ? 'active' : 'inactive',
            'is_purchasable' => (bool) $p->is_purchasable,
            'product_type_id' => $p->product_type_id,
            'image' => $p->getFirstMediaUrl('small_image') ?: ($p->getFirstMediaUrl('large_image') ?: null),
            'large_image' => $p->getFirstMediaUrl('large_image') ?: null,
            'small_image' => $p->getFirstMediaUrl('small_image') ?: null,
            'gallery' => $p->galleries->reject(fn (ProductGallery $g) => \App\Support\EditorImages::isAnyEditorPath($g->image_path))->values()->map(fn (ProductGallery $g) => ['id' => $g->id, 'url' => Storage::disk('public')->url($g->image_path)])->all(),
            'tag_ids' => $p->tags()->pluck('tags.id')->all(),
            'store_id' => $p->store_id,
            'short_subject' => $tr('short_subject'),
            'description' => $tr('description'),
            'canonical_url' => $p->canonical_url,
            'meta_keywords' => $tr('meta_keywords'),
            'meta_title' => $tr('meta_title'),
            'meta_description' => $tr('meta_description'),
        ];
    }

    private function profit(mixed $price, mixed $cost): ?float
    {
        return ($price === null || $cost === null || $cost === '') ? null : round((float) $price - (float) $cost, 2);
    }

    /** Large / small / gallery pictures, same rules as the admin form (small one is made from the large one when missing). */
    private function saveMedia(Product $product, Request $request, array $data): void
    {
        if ($request->hasFile('large_image')) {
            $product->clearMediaCollection('large_image');
            $product->addMedia($request->file('large_image'))->toMediaCollection('large_image');
        } elseif ($request->boolean('remove_large_image')) {
            $product->clearMediaCollection('large_image');
        }

        if ($request->hasFile('small_image')) {
            $product->clearMediaCollection('small_image');
            $product->addMedia($request->file('small_image'))->toMediaCollection('small_image');
        } elseif ($request->boolean('remove_small_image')) {
            $product->clearMediaCollection('small_image');
        }
        $product->load('media')->ensureSmallImage();

        $removed = array_filter(array_map('intval', $data['removed_gallery_ids'] ?? []));
        if ($removed !== []) {
            foreach ($product->galleries()->whereIn('id', $removed)->get() as $g) {
                Storage::disk('public')->delete($g->image_path);
                $g->delete();
            }
        }

        if ($request->hasFile('gallery')) {
            $sort = (int) $product->galleries()->max('sort_order');
            foreach ((array) $request->file('gallery') as $image) {
                ProductGallery::create([
                    'product_id' => $product->id,
                    'image_path' => $image->store("products/gallery/{$product->id}", 'public'),
                    'sort_order' => ++$sort,
                ]);
            }
        }
    }

    private function syncTags(Product $product, Request $request): void
    {
        if ($request->has('tag_ids') || $request->boolean('sync_tags')) {
            $product->tags()->sync($request->input('tag_ids', []));
        }
    }

    private function snapshot(Product $p): array
    {
        return $p->only(['new_price', 'old_price', 'cost_price', 'profit_price', 'is_visible', 'is_purchasable', 'product_type_id', 'canonical_url'])
            + ['name' => $p->getTranslations('name'), 'short_subject' => $p->getTranslations('short_subject'), 'description' => $p->getTranslations('description')];
    }

    /** Every merchant change is filed like an admin's (a failed log never fails the save). */
    private function audit(Product $p, string $action, ?array $old, ?array $new, Request $request): void
    {
        try {
            ProductLog::record($p->id, $request->user()?->id, $action, $old, $new, $request);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('merchant.product_log_failed', ['product_id' => $p->id, 'message' => $e->getMessage()]);
        }
    }

    private function assertStore(Store $store, Product $product): void
    {
        abort_unless((int) $product->store_id === (int) $store->id, 404);
    }
}
