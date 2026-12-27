<?php

namespace App\Console\Commands;

use App\Enums\User\UserPermissionEnum;
use App\Enums\User\UserRoleEnum;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * READ ONLY. Recording a usage on a card needs a usage permission since 2026-12-26. This lists the staff accounts
 * (any role other than «member», or a permission of their own) that could not do it, so it can be granted before the
 * release. It cannot know who records usages in practice: a usage does not keep who recorded it.
 */
class ListProvidersMissingUsagePermission extends Command
{
    protected $signature = 'providers:missing-usage-permission';

    protected $description = 'Staff accounts without «manage own membership usages» (read only)';

    public function handle(): int
    {
        $rows = User::query()
            ->where(fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', '!=', UserRoleEnum::MEMBER))->orWhereHas('permissions'))
            ->with(['roles.permissions', 'permissions'])
            ->orderBy('id')->get()
            ->reject(function (User $user) {
                $held = $user->getAllPermissions()->pluck('name');

                return $user->hasRole(UserRoleEnum::SUPER_ADMIN)
                    || $held->contains(UserPermissionEnum::MANAGE_MEMBERSHIP_USAGES)
                    || $held->contains(UserPermissionEnum::MANAGE_OWN_MEMBERSHIP_USAGES);
            })
            ->map(fn (User $user) => [$user->id, $user->name, $user->roles->pluck('name')->implode(', ') ?: '(direct permissions)']);

        $this->table(['id', 'name', 'roles'], $rows->values()->all());
        $this->line($rows->count().' account(s) cannot record a usage.');

        return self::SUCCESS;
    }
}
