<?php

namespace App\Support;

use App\Models\Store;
use App\Models\User;

/**
 * What a person linked to a store may do in the merchant portal.
 *
 * - super_admin: everything, including managing the store's team. One per store.
 * - owner / manager: every operational permission (what these roles always had), no team management.
 * - staff: only the permissions ticked for them.
 * A stored list narrows or widens owner/manager/staff; super_admin always has all.
 */
final class MerchantPermissions
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_OWNER = 'owner';
    public const ROLE_MANAGER = 'manager';
    public const ROLE_STAFF = 'staff';

    public const ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_OWNER, self::ROLE_MANAGER, self::ROLE_STAFF];

    /** key => [ar, en] */
    public const ALL = [
        'products.view' => ['عرض المنتجات', 'View products'],
        'products.manage' => ['إضافة وتعديل وحذف المنتجات', 'Create, edit and delete products'],
        'orders.view' => ['عرض الطلبات', 'View orders'],
        'orders.manage' => ['قبول ورفض وتجهيز وشحن الطلبات', 'Accept, reject, prepare and ship orders'],
        'coupons.manage' => ['إدارة كوبونات المتجر', 'Manage store coupons'],
        'store.settings' => ['إعدادات المتجر', 'Store settings'],
        'staff.manage' => ['إدارة فريق المتجر', 'Manage the store team'],
    ];

    public static function keys(): array
    {
        return array_keys(self::ALL);
    }

    /** Defaults when no explicit list is stored. */
    public static function defaultsFor(?string $role): array
    {
        return match ($role) {
            self::ROLE_SUPER_ADMIN => self::keys(),
            self::ROLE_OWNER, self::ROLE_MANAGER => array_values(array_diff(self::keys(), ['staff.manage'])),
            default => ['products.view', 'orders.view'],
        };
    }

    /** @param  mixed  $stored  JSON string, array or null from the pivot */
    public static function resolve(?string $role, mixed $stored): array
    {
        if ($role === self::ROLE_SUPER_ADMIN) {
            return self::keys();
        }
        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }
        if (! is_array($stored)) {
            return self::defaultsFor($role);
        }

        return array_values(array_intersect(self::keys(), $stored));
    }

    public static function can(User $user, Store|int $store, string $permission): bool
    {
        $storeId = $store instanceof Store ? $store->id : $store;
        $row = $user->activeMerchantStores()->whereKey($storeId)->first();
        if (! $row) {
            return false;
        }

        return in_array($permission, self::resolve($row->pivot->role, $row->pivot->permissions ?? null), true);
    }
}
