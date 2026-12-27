<?php

namespace Tests\Feature;

use App\Enums\User\UserPermissionEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProvidersMissingPermissionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function the_providers_list_names_only_staff_without_a_usage_permission_and_changes_nothing(): void
    {
        $permission = Permission::findOrCreate(UserPermissionEnum::MANAGE_OWN_MEMBERSHIP_USAGES, 'web');
        $without = User::factory()->create(['name' => 'Desk Without']);
        $without->assignRole(Role::findOrCreate('clinic', 'web'));
        $with = User::factory()->create(['name' => 'Desk With']);
        $with->givePermissionTo($permission);
        User::factory()->create(['name' => 'Plain Member']);
        $grants = DB::table('model_has_permissions')->count();

        $this->artisan('providers:missing-usage-permission')
            ->expectsOutputToContain('1 account(s) cannot record a usage.')
            ->assertSuccessful();

        $this->assertSame($grants, DB::table('model_has_permissions')->count());
    }
}
