<?php

namespace Tests\Feature;

use App\Http\Middleware\ThrottleCardGuessing;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** A card number alone must never reveal who holds the card. */
class CardLookupPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private Membership $card;

    private User $owner;

    private User $relative;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['name' => 'Owner Secretname', 'phone' => '01012345678', 'email' => 'owner@secret.test']);
        $this->card = Membership::factory()->for($this->owner)->create([
            'membership_number' => '123456', 'is_active' => true, 'expiration_date' => now()->addYear(),
        ]);
        $this->relative = User::factory()->create(['name' => 'Relative Secretname', 'phone' => '01098765432']);
        Membership::factory()->for($this->relative)->create([
            'member_type' => 'relative', 'parent_membership_id' => $this->card->id, 'relationship' => 'wife', 'is_active' => true,
        ]);
    }

    #[Test]
    public function without_a_sign_in_no_name_phone_or_email_is_answered(): void
    {
        foreach (['/api/v1/mobile/card/123456', '/api/v1/memberships/123456'] as $url) {
            $body = $this->getJson($url)->assertOk()->getContent();

            $this->assertStringNotContainsString('Secretname', $body, $url);
            $this->assertStringNotContainsString('01012345678', $body, $url);
            $this->assertStringNotContainsString('owner@secret.test', $body, $url);
        }

        $this->getJson('/api/v1/mobile/card/123456')
            ->assertJsonPath('holder', '')
            ->assertJsonPath('members', [])
            ->assertJsonPath('status.valid', true)
            ->assertJsonPath('valid_to', $this->card->expiration_date->format('Y-m-d'));
    }

    #[Test]
    public function another_signed_in_member_sees_no_names(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/mobile/card/123456')->assertOk()->assertJsonPath('holder', '')->assertJsonPath('members', []);
    }

    #[Test]
    public function the_owner_and_a_relative_still_see_the_family(): void
    {
        foreach ([$this->owner, $this->relative] as $who) {
            Sanctum::actingAs($who);

            $this->getJson('/api/v1/mobile/card/123456')->assertOk()
                ->assertJsonPath('holder', 'Owner Secretname')
                ->assertJsonPath('members.0.name', 'Relative Secretname');
        }
    }

    #[Test]
    public function guessing_unknown_numbers_is_blocked_without_touching_real_lookups_before_it(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->travel(4)->seconds();
            $this->getJson('/api/v1/mobile/card/123456')->assertOk();
        }
        $this->travel(2)->minutes();

        for ($i = 0; $i < ThrottleCardGuessing::MAX_MISSES_PER_HOUR; $i++) {
            $this->travel(4)->seconds();
            $this->getJson('/api/v1/mobile/card/9'.str_pad((string) $i, 5, '0', STR_PAD_LEFT))->assertNotFound();
        }
        $this->travel(2)->minutes();

        $this->getJson('/api/v1/mobile/card/123456')->assertStatus(429);
        $this->getJson('/api/v1/memberships/123456')->assertStatus(429);
    }

    /** @test */
    public function guessing_numbers_through_the_lookup_is_stopped_too(): void
    {
        \Illuminate\Support\Facades\RateLimiter::clear('card-miss:127.0.0.1');
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/api/v1/membership/lookup', ['membership_number' => '9999'.$i])->assertStatus(422);
        }

        $this->postJson('/api/v1/membership/lookup', ['membership_number' => '99999'])->assertStatus(429);
    }

    #[Test]
    public function the_public_web_page_shows_no_person(): void
    {
        $body = $this->withoutVite()->get('/membership/'.$this->card->slug)->assertOk()->getContent();

        $this->assertStringNotContainsString('Secretname', $body);
        $this->assertStringNotContainsString('01012345678', $body);
        $this->assertStringNotContainsString('owner@secret.test', $body);
    }

    #[Test]
    public function the_partner_lookup_answers_the_person_only_to_the_family(): void
    {
        config(['services.partner_api.key' => 'test-key']);
        $headers = ['X-Api-Key' => 'test-key'];

        $body = $this->getJson('/api/v1/partner/memberships/123456', $headers)->assertOk()
            ->assertJsonPath('data.member', null)->assertJsonPath('data.family_members', [])->getContent();
        $this->assertStringNotContainsString('Secretname', $body);

        Sanctum::actingAs($this->owner);
        $this->getJson('/api/v1/partner/memberships/123456', $headers)->assertOk()->assertJsonPath('data.member.name', 'Owner Secretname');
    }

    #[Test]
    public function card_images_are_only_for_the_family(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        foreach (['/api/v1/memberships/123456/card', '/api/v1/memberships/123456/card/back', '/api/v1/memberships/123456/card/url'] as $url) {
            $this->getJson($url)->assertForbidden();
        }

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/memberships/123456/card')->assertForbidden();

        Sanctum::actingAs($this->owner);
        $this->getJson('/api/v1/memberships/123456/card')->assertOk();
    }
}
