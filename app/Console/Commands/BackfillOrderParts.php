<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderPart;
use App\Models\OrderProduct;
use App\Support\OrderParts;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Additive and re-runnable: fills an EMPTY `order_products.store_id` / `store_name` from the product the line was sold
 * from (never overwrites a value), then creates the missing `order_parts` rows with the order's current statuses.
 * Take a verified database backup first. `--dry` only reports.
 */
class BackfillOrderParts extends Command
{
    protected $signature = 'orders:backfill-parts {--dry : Report only, write nothing}';

    protected $description = 'Fill missing store ids on order lines from their products and create the per-store order parts';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry');

        $lines = OrderProduct::query()->whereNull('store_id')->whereNotNull('product_id')->get();
        $fillable = 0;
        $noStore = 0;
        $filledOrders = [];
        foreach ($lines as $line) {
            $product = \App\Models\Product::query()->with('store')->find($line->product_id);
            if (! $product || ! $product->store_id) {
                $noStore++;
                continue;
            }
            $fillable++;
            $filledOrders[$line->order_id] = true;
            if (! $dry) {
                // Query builder on purpose: no observers, and only EMPTY columns are written.
                $set = ['store_id' => $product->store_id];
                if (empty($line->store_name)) {
                    $set['store_name'] = json_encode($product->store?->getTranslations('title') ?? [], JSON_UNESCAPED_UNICODE);
                }
                DB::table('order_products')->where('id', $line->id)->whereNull('store_id')->update($set);
            }
        }
        $this->info(($dry ? '[dry] ' : '')."lines to fill with a store: {$fillable}; lines whose product has no store (or is gone): {$noStore}");

        $orders = Order::query()->withTrashed()->whereHas('products')->get();
        $created = 0;
        foreach ($orders as $order) {
            $storeIds = $dry
                ? OrderProduct::query()->where('order_id', $order->id)->pluck('store_id')->filter()->unique()->merge(
                    OrderProduct::query()->where('order_id', $order->id)->whereNull('store_id')->whereNotNull('product_id')->get()
                        ->map(fn ($l) => \App\Models\Product::query()->find($l->product_id)?->store_id)->filter()
                )->unique()
                : collect();
            if ($dry) {
                $created += $storeIds->reject(fn ($id) => OrderPart::query()->where('order_id', $order->id)->where('store_id', $id)->exists())->count();
            } else {
                $before = OrderPart::query()->where('order_id', $order->id)->count();
                OrderParts::sync($order);
                $created += OrderPart::query()->where('order_id', $order->id)->count() - $before;
            }
        }
        $this->info(($dry ? '[dry] ' : '')."order parts to create: {$created}");

        return self::SUCCESS;
    }
}
