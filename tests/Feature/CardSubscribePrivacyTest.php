<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Paying for a card needs no sign-in, so a stranger's attempt must not carry the holder's details anywhere it can be read. */
class CardSubscribePrivacyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.paymob.secret_key' => 'sk_test', 'services.paymob.public_key' => 'pk_test', 'services.paymob.card_integration_id' => 1, 'services.paymob.wallet_integration_id' => 2]);
        Http::fake(['*' => Http::response(['id' => 'pi_1', 'client_secret' => 'cs_1', 'intention_order_id' => 5, 'payment_keys' => []], 201)]);

        $this->owner = User::factory()->create(['name' => 'Owner Secretname', 'phone' => '01012345678', 'email' => 'owner@secret.test']);
        Membership::factory()->for($this->owner)->create(['membership_number' => '123456', 'is_active' => true, 'expiration_date' => now()->subDay()]);
    }

    #[Test]
    public function a_stranger_sends_placeholders_and_gets_no_holder_details_back(): void
    {
        $body = $this->postJson('/api/v1/card/123456/subscribe')->assertSuccessful()->getContent();

        $sent = Http::recorded()->map(fn (array $pair) => $pair[0]->body())->implode('');
        $this->assertStringContainsString('"NA"', $sent);
        foreach (['Secretname', '01012345678', 'owner@secret.test'] as $secret) {
            $this->assertStringNotContainsString($secret, $sent);
            $this->assertStringNotContainsString($secret, $body);
        }
    }

    #[Test]
    public function the_family_still_pays_with_its_own_details(): void
    {
        Sanctum::actingAs($this->owner);
        $this->postJson('/api/v1/card/123456/subscribe')->assertSuccessful();

        $this->assertStringContainsString('01012345678', Http::recorded()->map(fn (array $pair) => $pair[0]->body())->implode(''));
    }
}
