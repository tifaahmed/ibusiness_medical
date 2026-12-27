<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use App\Support\MerchantPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** A store's team screen never pulls a customer's account in by its e-mail. */
class MerchantStaffLinkTest extends TestCase
{
    use RefreshDatabase;

    private function store(string $slug): array
    {
        $store = Store::create(['title' => ['en' => $slug, 'ar' => $slug], 'slug' => $slug]);
        $boss = User::factory()->create();
        $store->merchantUsers()->attach($boss->id, ['role' => MerchantPermissions::ROLE_SUPER_ADMIN, 'status' => 'active']);

        return [$store, $boss];
    }

    private function add(Store $store, string $email, array $more = [])
    {
        return $this->postJson("/api/merchant/v1/stores/{$store->id}/staff", ['email' => $email, 'role' => 'staff'] + $more);
    }

    public function test_an_existing_customer_account_is_not_linked_and_nothing_about_it_is_returned(): void
    {
        [$store, $boss] = $this->store('a');
        $customer = User::factory()->create(['email' => 'customer@example.com', 'name' => 'Private Name', 'phone' => '01012345678']);
        Sanctum::actingAs($boss);

        $response = $this->add($store, 'customer@example.com')->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertStringNotContainsString('Private Name', $response->getContent());
        $this->assertStringNotContainsString('01012345678', $response->getContent());
        $this->assertFalse($store->merchantUsers()->whereKey($customer->id)->exists());
    }

    public function test_new_people_other_stores_staff_and_removed_members_can_still_be_added(): void
    {
        [$a, $boss] = $this->store('a');
        [, $otherBoss] = $this->store('b');
        Sanctum::actingAs($boss);

        $this->add($a, 'new@example.com', ['name' => 'New Person', 'password' => 'secret-123'])->assertCreated();
        $this->add($a, $otherBoss->email)->assertCreated();

        $new = User::where('email', 'new@example.com')->sole();
        $this->deleteJson("/api/merchant/v1/stores/{$a->id}/staff/{$new->id}")->assertOk();
        $this->add($a, 'new@example.com')->assertCreated();
    }
}
