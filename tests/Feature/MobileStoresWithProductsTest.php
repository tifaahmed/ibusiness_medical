<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The products page's store filter lists only stores that have a product in the shop. */
class MobileStoresWithProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_has_products_leaves_empty_stores_out(): void
    {
        $selling = Store::query()->create(['title' => ['en' => 'Selling', 'ar' => 'Selling']]);
        $hidden = Store::query()->create(['title' => ['en' => 'Hidden', 'ar' => 'Hidden']]);
        Store::query()->create(['title' => ['en' => 'Empty', 'ar' => 'Empty']]);
        foreach ([[$selling, true], [$hidden, false]] as [$store, $visible]) {
            Product::query()->create(['name' => ['en' => 'P', 'ar' => 'P'], 'slug' => 'p-'.$store->id, 'store_id' => $store->id, 'is_visible' => $visible]);
        }

        $this->getJson('/api/v1/mobile/stores?has_products=1')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $selling->id);
        $this->getJson('/api/v1/mobile/stores')->assertOk()->assertJsonCount(3, 'data');
    }
}
