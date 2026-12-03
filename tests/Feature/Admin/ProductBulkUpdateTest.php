<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductBulkUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::findOrCreate('manage products', 'web');
        Permission::findOrCreate('manage own products', 'web');
    }

    private function adminWith(string $permission): User
    {
        $user = User::factory()->create();
        $role = Role::findOrCreate($permission.'-role', 'web');
        $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        $user->assignRole($role);

        return $user;
    }

    private function product(string $name, ?int $creator = null): Product
    {
        return Product::create(['name' => ['en' => $name], 'created_by' => $creator, 'show_on_icafe' => false]);
    }

    public function test_it_changes_only_the_ticked_rows_and_logs_each_change(): void
    {
        $admin = $this->adminWith('manage products');
        [$a, $b, $c] = [$this->product('A'), $this->product('B'), $this->product('C')];

        $this->actingAs($admin)
            ->post(route('admin.product.bulk-update'), ['ids' => [$a->id, $b->id], 'field' => 'show_on_icafe', 'value' => true])
            ->assertSessionHas('success', '2 product(s) updated.');

        $this->assertTrue($a->fresh()->show_on_icafe);
        $this->assertTrue($b->fresh()->show_on_icafe);
        $this->assertFalse($c->fresh()->show_on_icafe);
        $this->assertSame(2, ProductLog::count());
    }

    public function test_an_own_products_admin_cannot_touch_other_rows(): void
    {
        $admin = $this->adminWith('manage own products');
        $mine = $this->product('Mine', $admin->id);
        $theirs = $this->product('Theirs');

        $this->actingAs($admin)
            ->post(route('admin.product.bulk-update'), ['ids' => [$mine->id, $theirs->id], 'field' => 'show_on_icafe', 'value' => true])
            ->assertSessionHas('success', '1 product(s) updated.');

        $this->assertFalse($theirs->fresh()->show_on_icafe);
    }

    public function test_other_columns_are_refused(): void
    {
        $product = $this->product('A');

        $this->actingAs($this->adminWith('manage products'))
            ->post(route('admin.product.bulk-update'), ['ids' => [$product->id], 'field' => 'new_price', 'value' => 1])
            ->assertSessionHasErrors('field');
    }
}
