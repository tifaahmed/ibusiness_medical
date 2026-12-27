<?php

namespace Tests\Feature;

use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** The merchant app signs in by username, email or phone; one wrong shape never opens another account. */
class MerchantLoginTest extends TestCase
{
    use RefreshDatabase;

    private function merchant(array $over = []): User
    {
        $u = User::factory()->create($over + ['password' => Hash::make('secret1'), 'email' => 'owner@shop.test', 'phone' => '01012345678', 'username' => 'shop.owner']);
        $store = Store::factory()->create();
        $store->merchantUsers()->attach($u->id, ['role' => 'owner', 'status' => 'active', 'permissions' => null]);

        return $u;
    }

    public function test_signs_in_by_username_email_or_phone(): void
    {
        $this->merchant();
        foreach (['shop.owner', 'SHOP.Owner', 'owner@shop.test', '01012345678'] as $login) {
            $this->postJson('/api/merchant/v1/auth/login', ['login' => $login, 'password' => 'secret1'])->assertOk()->assertJsonStructure(['token', 'user' => ['username'], 'stores']);
        }
    }

    public function test_wrong_password_or_unknown_name_is_refused(): void
    {
        $this->merchant();
        $this->postJson('/api/merchant/v1/auth/login', ['login' => 'shop.owner', 'password' => 'nope'])->assertStatus(422);
        $this->postJson('/api/merchant/v1/auth/login', ['login' => 'nobody', 'password' => 'secret1'])->assertStatus(422);
    }
}
