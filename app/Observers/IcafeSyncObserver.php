<?php

namespace App\Observers;

use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductType;
use App\Support\IcafeWebhook;
use Illuminate\Database\Eloquent\Model;

/**
 * Pings the iCafe storefront when a product / offer / order is saved or deleted. Products and offers
 * only matter when they are (or just stopped being) ticked "Show on the iCafe site".
 */
class IcafeSyncObserver
{
    public function saved(Model $model): void
    {
        $this->ping($model, true);
    }

    public function deleted(Model $model): void
    {
        $this->ping($model, false);
    }

    private function ping(Model $model, bool $saving): void
    {
        $type = match (true) {
            $model instanceof Product => 'products',
            $model instanceof Offer => 'offers',
            $model instanceof ProductType => 'categories',
            $model instanceof Order => 'orders',
            default => null,
        };
        if ($type === null) {
            return;
        }
        if ($type !== 'orders') {
            $was = (bool) $model->getOriginal('show_on_icafe');
            $now = (bool) $model->show_on_icafe;
            if (! $was && ! $now && ! ($type === 'products' && config('services.icafe.show_all'))) {
                return;
            }
        }
        IcafeWebhook::notify($type);
    }
}
