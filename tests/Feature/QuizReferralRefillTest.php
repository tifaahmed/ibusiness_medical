<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** An extra quiz play and the wallet bonus come from a friend REGISTERING with the code, never from a share tap. */
class QuizReferralRefillTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSettings::put('referral_signup_bonus', 1, Setting::TYPE_NUMBER);
        SiteSettings::forget();
    }

    private function member(string $number): User
    {
        $user = User::factory()->create(['phone' => '010'.random_int(10000000, 99999999), 'phone_verified_at' => now()]);
        Membership::factory()->create(['user_id' => $user->id, 'membership_number' => $number, 'member_kind' => 'individual', 'is_active' => true, 'is_visible' => true]);

        return $user;
    }

    public function test_sharing_alone_earns_nothing(): void
    {
        $referrer = $this->member('111111');
        Sanctum::actingAs($referrer);

        $this->postJson('/api/v1/referral/shared')->assertStatus(409)->assertJsonPath('reason', 'disabled');

        $this->getJson('/api/v1/loyalty')->assertOk()
            ->assertJsonPath('data.share_bonus_plays_today', 0)
            ->assertJsonMissingPath('data.share_refills_left_today');
        $this->assertDatabaseCount('quiz_share_refills', 0);
        $this->assertSame(0.0, WalletTransaction::balanceOf($referrer->id));
    }

    public function test_a_friend_registering_with_the_code_gives_one_play_and_one_pound_once(): void
    {
        $referrer = $this->member('111111');
        $friend = $this->member('222222');

        Sanctum::actingAs($friend);
        $this->postJson('/api/v1/referral/claim', ['number' => '111111', 'source' => 'card'])->assertCreated();
        $this->postJson('/api/v1/referral/claim', ['number' => '111111'])->assertStatus(422);

        Sanctum::actingAs($referrer);
        $this->getJson('/api/v1/loyalty')->assertOk()->assertJsonPath('data.share_bonus_plays_today', 1);
        $this->assertDatabaseCount('quiz_share_refills', 1);
        $this->assertSame(1.0, WalletTransaction::balanceOf($referrer->id));
    }

    public function test_two_friends_registering_give_two_plays_and_two_pounds(): void
    {
        $referrer = $this->member('111111');

        foreach (['222222', '333333'] as $number) {
            Sanctum::actingAs($this->member($number));
            $this->postJson('/api/v1/referral/claim', ['number' => '111111', 'source' => 'card'])->assertCreated();
        }

        Sanctum::actingAs($referrer);
        $this->getJson('/api/v1/loyalty')->assertOk()->assertJsonPath('data.share_bonus_plays_today', 2);
        $this->assertSame(2.0, WalletTransaction::balanceOf($referrer->id));
    }
}
