<?php

namespace App\Policies;

use App\Models\Store;
use App\Models\User;

class StorePolicy
{
    public function viewMerchant(User $user, Store $store): bool
    {
        return $user->activeMerchantStores()->whereKey($store->id)->exists();
    }

    public function manageMerchant(User $user, Store $store): bool
    {
        return $user->activeMerchantStores()
            ->whereKey($store->id)
            ->wherePivotIn('role', ['super_admin', 'owner', 'manager'])
            ->exists();
    }
}
