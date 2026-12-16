<?php

namespace Tests\Feature\Admin;

use App\Enums\User\UserRoleEnum;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Adding a store's warehouse in ABS from the admin. Everything is behind Http::fake(): nothing reaches ABS. */
class StoreAbsWarehouseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.abs.key' => 'test-key', 'services.abs.base_url' => 'https://core.absegy.com']);
    }

    private function userWith(string $permission): User
    {
        $user = User::factory()->create();
        $role = Role::findOrCreate(UserRoleEnum::ADMIN.'-wh-'.str_replace(' ', '-', $permission), 'web');
        $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        $user->assignRole($role);

        return $user;
    }

    private function store(?int $location = null): Store
    {
        return Store::create(['title' => ['ar' => 'متجر', 'en' => 'Store'], 'slug' => 'wh-store', 'abs_location_id' => $location]);
    }

    private function input(array $over = []): array
    {
        return $over + ['location_name' => 'مخزن جديد', 'street_name' => 'شارع', 'building_number' => '14', 'district_id' => 1214,
            'first_name' => 'Ahmed', 'last_name' => 'Zayed', 'phone' => '01007708384'];
    }

    private function fakeAbs(int $status = 201): void
    {
        Http::fake([
            '*/shared/dropdown/pickup-locations*' => Http::sequence()
                ->push(['data' => [['locationId' => 1, 'locationName' => 'قديم']]])
                ->push(['data' => [['locationId' => 1, 'locationName' => 'قديم'], ['locationId' => 2, 'locationName' => 'مخزن جديد', 'streetName' => 'شارع']]]),
            '*/verification/pickups-location*' => Http::response(['success' => $status === 201, 'message' => 'x'], $status),
        ]);
    }

    public function test_the_page_opens_with_the_governorates(): void
    {
        Http::fake(['*/dropdown/governorates*' => Http::response(['data' => ['content' => [['id' => 1, 'value' => 'القاهرة']]]])]);

        $this->actingAs($this->userWith('manage stores'))
            ->get(route('admin.store.abs-warehouse.create', $this->store()))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Store/AbsWarehouse')->where('governorates.0.id', 1)->where('loadError', null));
    }

    public function test_the_warehouse_is_added_and_linked_to_the_store(): void
    {
        $this->fakeAbs();
        $store = $this->store();

        $this->actingAs($this->userWith('manage stores'))
            ->post(route('admin.store.abs-warehouse.store', $store), $this->input())
            ->assertSessionHas('success');

        Http::assertSent(fn ($r) => str_contains($r->url(), '/verification/pickups-location') && $r['districtId'] === 1214
            && $r['contacts'][0]['phoneNumber'] === ['01007708384'] && ! isset($r['floor']));
        $this->assertSame(2, (int) $store->refresh()->abs_location_id);
    }

    public function test_a_refusal_from_abs_links_nothing(): void
    {
        $this->fakeAbs(400);
        $store = $this->store();

        $this->actingAs($this->userWith('manage stores'))
            ->post(route('admin.store.abs-warehouse.store', $store), $this->input())
            ->assertSessionHasErrors('abs');

        $this->assertNull($store->refresh()->abs_location_id);
    }

    public function test_an_existing_name_or_an_unconfirmed_replacement_sends_nothing(): void
    {
        $this->fakeAbs();
        $admin = $this->userWith('manage stores');
        $store = $this->store(1);

        $this->actingAs($admin)->post(route('admin.store.abs-warehouse.store', $store), $this->input())->assertSessionHasErrors('replace');
        $this->actingAs($admin)->post(route('admin.store.abs-warehouse.store', $store), $this->input(['replace' => true, 'location_name' => 'قديم']))->assertSessionHasErrors('location_name');

        Http::assertNotSent(fn ($r) => str_contains($r->url(), '/verification/'));
    }

    public function test_an_own_stores_user_cannot_add_warehouses(): void
    {
        Http::fake();
        $this->actingAs($this->userWith('manage own stores'))
            ->post(route('admin.store.abs-warehouse.store', $this->store()), $this->input())
            ->assertForbidden();
        Http::assertNothingSent();
    }
}
