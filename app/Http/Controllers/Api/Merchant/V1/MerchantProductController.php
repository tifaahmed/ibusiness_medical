<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MerchantProductController extends Controller
{
    public function index(Request $request, Store $store): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $products = Product::query()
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

    public function store(Request $request, Store $store): JsonResponse
    {
        $data = $this->validated($request);
        $payload = $this->toModelPayload($data, $store, $request);
        $product = Product::query()->create($payload);

        return response()->json(['data' => $this->payload($product)], 201);
    }

    public function show(Store $store, Product $product): JsonResponse
    {
        $this->assertStore($store, $product);
        return response()->json(['data' => $this->payload($product)]);
    }

    public function update(Request $request, Store $store, Product $product): JsonResponse
    {
        $this->assertStore($store, $product);
        $data = $this->validated($request, true);
        $product->fill($this->toModelPayload($data, $store, $request, $product));
        $product->save();

        return response()->json(['data' => $this->payload($product->fresh())]);
    }

    public function destroy(Store $store, Product $product): JsonResponse
    {
        $this->assertStore($store, $product);
        $product->delete();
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
                'ar' => $data['description'] ?? $existing?->getTranslation('description', 'ar') ?? '',
                'en' => $data['description_en'] ?? $existing?->getTranslation('description', 'en') ?? '',
            ],
            'short_description' => $existing?->getTranslations('short_description') ?? ['ar' => '', 'en' => ''],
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
            'profit_price' => $existing?->profit_price,
            'created_by' => $existing?->created_by ?? $request->user()->id,
            'product_type_id' => array_key_exists('product_type_id', $data) ? $data['product_type_id'] : $existing?->product_type_id,
            'store_id' => $store->id,
        ];

        return $payload;
    }

    private function payload(Product $p): array
    {
        $name = $p->getTranslations('name') ?? [];
        return [
            'id' => $p->id,
            'name' => $name['ar'] ?? $name['en'] ?? $p->slug,
            'name_translations' => $name,
            'slug' => $p->slug,
            'price' => (float) ($p->new_price ?? 0),
            'old_price' => $p->old_price !== null ? (float) $p->old_price : null,
            'status' => $p->is_visible ? 'active' : 'inactive',
            'is_purchasable' => (bool) $p->is_purchasable,
            'image' => $p->getFirstMediaUrl('main_image') ?: null,
            'store_id' => $p->store_id,
            'meta_title' => $p->getTranslations('meta_title') ?? ['ar' => '', 'en' => ''],
            'meta_description' => $p->getTranslations('meta_description') ?? ['ar' => '', 'en' => ''],
        ];
    }

    private function assertStore(Store $store, Product $product): void
    {
        abort_unless((int) $product->store_id === (int) $store->id, 404);
    }
}
