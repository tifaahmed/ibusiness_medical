<?php

namespace App\Http\Controllers\Admin\Product\List;

use App\Enums\User\UserPermissionEnum;
use App\Http\Controllers\Concerns\CreatorScoped;
use App\Http\Controllers\Controller as BaseController;
use App\Http\Resources\Admin\Product\List\AdminProductListCollection;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminProductListController extends BaseController
{
    use CreatorScoped;

    /** Yes/no switches on the product: filter key => column. */
    private const SWITCHES = [
        'icafe' => 'show_on_icafe',
        'visible' => 'is_visible',
        'accessible' => 'is_accessible',
        'purchasable' => 'is_purchasable',
        'points' => 'points_payable',
        'wallet' => 'wallet_payable',
    ];

    protected function fullPermission(): string
    {
        return UserPermissionEnum::MANAGE_PRODUCTS;
    }

    protected function ownPermission(): string
    {
        return UserPermissionEnum::MANAGE_OWN_PRODUCTS;
    }

    /**
     * Display a listing of products.
     */
    public function __invoke(Request $request): Response
    {
        $filters = $this->getFilters($request);

        $products = $this->applyFilters(
            Product::query()
                ->with(['creator:id,name,email', 'productType:id,name', 'tags:id,name,icon,color', 'store:id,title'])
                ->tap(fn ($q) => $this->applyCreatorScope($q)),
            $filters,
        )
            ->latest()
            ->paginate($request->input('per_page', 15))->withQueryString();

        // Creator dropdown: distinct creators from the admin's visible products.
        // A creator-scoped admin only ever sees their own id here, and the
        // dropdown itself is hidden for them via `canFilterByCreator`.
        $creatorQuery = Product::query()
            ->tap(fn ($q) => $this->applyCreatorScope($q))
            ->when($filters['search'] !== '', fn ($q) => $this->applySearch($q, $filters['search']))
            ->whereNotNull('created_by')
            ->select('created_by')
            ->distinct();
        $creatorOptions = User::whereIn('id', $creatorQuery)
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn ($u) => ['value' => $u->id, 'label' => $u->name, 'email' => $u->email])
            ->toArray();

        return Inertia::render('Admin/Product/List', [
            'products' => new AdminProductListCollection($products)->toArray($request),
            'filters' => $filters,
            'creatorOptions' => $creatorOptions,
            'canFilterByCreator' => ! $this->scopesToCreator(),
            'productTypes' => ProductType::orderBy('id')->get()
                ->map(fn (ProductType $type) => ['value' => $type->id, 'label' => $type->name])
                ->all(),
            'storeOptions' => Store::query()->orderBy('id')->get(['id', 'title'])
                ->map(fn (Store $store) => ['value' => $store->id, 'label' => $store->title])
                ->all(),
            'storeCategoryOptions' => StoreCategory::query()->orderBy('id')->get(['id', 'name'])
                ->map(fn (StoreCategory $category) => ['value' => $category->id, 'label' => $category->name])
                ->all(),
            'tagOptions' => collect(Tag::forPicker('products'))
                ->map(fn (array $tag) => ['value' => $tag['id'], 'label' => $tag['name']])
                ->values()
                ->all(),
        ]);
    }

    /**
     * Every filter the list understands. Anything unknown or malformed is dropped, so a hand-typed URL can never
     * reach the query as raw input.
     *
     * @return array{search: string, creator_id: ?int, store_id: string|int|null, store_category_id: ?int, product_type_id: ?int, tag_id: ?int, price_min: string, price_max: string, banner: string, image: string, created_from: string, created_to: string, icafe: string, visible: string, accessible: string, purchasable: string, points: string, wallet: string}
     */
    protected function getFilters(Request $request): array
    {
        $id = fn (string $key): ?int => $request->filled($key) && ctype_digit((string) $request->input($key))
            ? (int) $request->input($key)
            : null;
        $yesNo = fn (string $key): string => in_array($request->input($key), ['yes', 'no'], true) ? $request->input($key) : '';
        $money = fn (string $key): string => is_numeric($request->input($key)) && (float) $request->input($key) >= 0
            ? (string) $request->input($key)
            : '';
        $date = fn (string $key): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input($key)) === 1
            ? (string) $request->input($key)
            : '';

        $storeId = $request->input('store_id');
        $storeId = $storeId === 'none' ? 'none' : $id('store_id');

        $filters = [
            'search' => trim((string) $request->input('search', '')),
            'creator_id' => $id('creator_id'),
            'store_id' => $storeId,
            'store_category_id' => $id('store_category_id'),
            'product_type_id' => $id('product_type_id'),
            'tag_id' => $id('tag_id'),
            'price_min' => $money('price_min'),
            'price_max' => $money('price_max'),
            'banner' => $yesNo('banner'),
            'image' => $yesNo('image'),
            'created_from' => $date('created_from'),
            'created_to' => $date('created_to'),
        ];
        foreach (array_keys(self::SWITCHES) as $key) {
            $filters[$key] = $yesNo($key);
        }

        return $filters;
    }

    /** @param  array<string, mixed>  $f */
    protected function applyFilters(Builder $query, array $f): Builder
    {
        return $query
            ->when($f['search'] !== '', fn ($q) => $this->applySearch($q, $f['search']))
            ->when($f['creator_id'] !== null, fn ($q) => $q->where('created_by', $f['creator_id']))
            ->when($f['store_id'] === 'none', fn ($q) => $q->whereNull('store_id'))
            ->when(is_int($f['store_id']), fn ($q) => $q->where('store_id', $f['store_id']))
            ->when($f['store_category_id'] !== null, fn ($q) => $q->whereHas(
                'store.categories',
                fn ($c) => $c->where('store_categories.id', $f['store_category_id']),
            ))
            ->when($f['product_type_id'] !== null, fn ($q) => $q->where('product_type_id', $f['product_type_id']))
            ->when($f['tag_id'] !== null, fn ($q) => $q->whereHas('tags', fn ($t) => $t->where('tags.id', $f['tag_id'])))
            ->when($f['price_min'] !== '', fn ($q) => $q->where('new_price', '>=', $f['price_min']))
            ->when($f['price_max'] !== '', fn ($q) => $q->where('new_price', '<=', $f['price_max']))
            ->when($f['created_from'] !== '', fn ($q) => $q->whereDate('created_at', '>=', $f['created_from']))
            ->when($f['created_to'] !== '', fn ($q) => $q->whereDate('created_at', '<=', $f['created_to']))
            ->when($f['banner'] === 'yes', fn ($q) => $q->whereJsonContains('banner_config->enabled', true))
            ->when($f['banner'] === 'no', fn ($q) => $q->where(fn ($b) => $b
                ->whereNull('banner_config')
                ->orWhereJsonDoesntContain('banner_config->enabled', true)))
            ->when($f['image'] === 'yes', fn ($q) => $q->whereHas('media', fn ($m) => $m->where('collection_name', 'large_image')))
            ->when($f['image'] === 'no', fn ($q) => $q->whereDoesntHave('media', fn ($m) => $m->where('collection_name', 'large_image')))
            ->tap(function ($q) use ($f) {
                foreach (self::SWITCHES as $key => $column) {
                    if ($f[$key] === 'yes') {
                        $q->where("products.{$column}", true);
                    } elseif ($f[$key] === 'no') {
                        $q->where("products.{$column}", false);
                    }
                }
            });
    }

    /** Name (both languages), short subject, slug, admin note and the numeric id. */
    protected function applySearch(Builder $query, string $search): Builder
    {
        $like = '%'.$search.'%';

        return $query->where(function ($q) use ($search, $like) {
            $q->where('name->en', 'like', $like)
                ->orWhere('name->ar', 'like', $like)
                ->orWhere('short_subject->en', 'like', $like)
                ->orWhere('short_subject->ar', 'like', $like)
                ->orWhere('slug', 'like', $like)
                ->orWhere('admin_note', 'like', $like);
            if (ctype_digit($search)) {
                $q->orWhere('products.id', (int) $search);
            }
        });
    }
}
