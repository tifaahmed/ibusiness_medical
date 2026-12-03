<?php

namespace App\Http\Controllers\Admin\Product\BulkUpdate;

use App\Enums\User\UserPermissionEnum;
use App\Http\Controllers\Concerns\CreatorScoped;
use App\Http\Controllers\Controller as BaseController;
use App\Models\Product;
use App\Models\ProductLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/** One field changed on the rows ticked in the product list. Nothing is deleted. */
class AdminProductBulkUpdateController extends BaseController
{
    use CreatorScoped;

    private const SWITCHES = ['show_on_icafe', 'is_visible', 'is_accessible', 'is_purchasable', 'points_payable'];

    protected function fullPermission(): string
    {
        return UserPermissionEnum::MANAGE_PRODUCTS;
    }

    protected function ownPermission(): string
    {
        return UserPermissionEnum::MANAGE_OWN_PRODUCTS;
    }

    public function __invoke(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer', 'distinct'],
            'field' => ['required', Rule::in([...self::SWITCHES, 'product_type_id'])],
            'value' => $request->input('field') === 'product_type_id'
                ? ['required', 'integer', 'exists:product_types,id']
                : ['required', 'boolean'],
        ]);

        $field = $data['field'];
        $value = $field === 'product_type_id' ? (int) $data['value'] : (bool) $data['value'];

        try {
            $changed = DB::transaction(function () use ($request, $data, $field, $value) {
                $products = Product::query()
                    ->tap(fn ($q) => $this->applyCreatorScope($q))
                    ->whereIn('id', $data['ids'])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $changed = 0;

                foreach ($products as $product) {
                    $old = $product->{$field};

                    if ($old === $value) {
                        continue;
                    }

                    // Eloquent save, so the iCafe observer hears about it.
                    $product->{$field} = $value;
                    $product->save();

                    ProductLog::record($product->id, $request->user()->id, ProductLog::ACTION_UPDATED, [$field => $old], [$field => $value], $request);
                    $changed++;
                }

                return $changed;
            });
        } catch (Throwable $e) {
            Log::error('Product bulk update failed', [
                'route' => 'admin.product.bulk-update',
                'field' => $field,
                'ids' => $data['ids'],
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withErrors(['error' => 'The products could not be updated. Nothing was changed.']);
        }

        return back()->with('success', "{$changed} product(s) updated.");
    }
}
