<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\Governorate;
use App\Models\Store;
use App\Models\StoreBranch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** A store card shows the nearest branch; with a governorate chosen, the branch inside it and ITS distance. */
class MobileStoreLeadBranchTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_card_follows_the_chosen_governorate(): void
    {
        $near = Governorate::factory()->create();
        $far = Governorate::factory()->create();
        $store = Store::query()->create(['title' => ['en' => 'Shop', 'ar' => 'Shop']]);
        $here = StoreBranch::factory()->create(['store_id' => $store->id, 'governorate_id' => $near->id, 'city_id' => City::factory()->create(['governorate_id' => $near->id])->id, 'latitude' => 30.05, 'longitude' => 31.24]);
        $there = StoreBranch::factory()->create(['store_id' => $store->id, 'governorate_id' => $far->id, 'city_id' => City::factory()->create(['governorate_id' => $far->id])->id, 'latitude' => 31.20, 'longitude' => 29.90]);

        $this->getJson('/api/v1/mobile/stores?lat=30.05&lng=31.24')->assertOk()->assertJsonPath('data.0.branch.lat', 30.05)->assertJsonPath('data.0.visits', 0);

        $filtered = $this->getJson('/api/v1/mobile/stores?lat=30.05&lng=31.24&governorate_id='.$far->id)->assertOk()->assertJsonPath('data.0.branch.lat', 31.2);
        $this->assertGreaterThan(100, $filtered->json('data.0.distance_km'));
    }
}
