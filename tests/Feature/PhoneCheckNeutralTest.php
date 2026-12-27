<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Asking about a phone says nothing about whether it holds a card. */
class PhoneCheckNeutralTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function a_member_and_a_stranger_get_the_same_answers(): void
    {
        $user = User::factory()->create(['phone' => '01012345678']);
        $user->setMemberPassword('mine-own');
        Membership::factory()->active()->create(['user_id' => $user->id]);

        $member = $this->postJson('/api/v1/mobile/auth/phone-check', ['phone' => '01012345678'])->assertOk()->json();
        $stranger = $this->postJson('/api/v1/mobile/auth/phone-check', ['phone' => '01098765432'])->assertOk()->json();
        $this->assertSame($member, $stranger);

        $wrong = $this->postJson('/api/v1/mobile/auth/password', ['phone' => '01012345678', 'password' => 'nope-nope'])->json('reason');
        $unknown = $this->postJson('/api/v1/mobile/auth/password', ['phone' => '01098765432', 'password' => 'nope-nope'])->json('reason');
        $this->assertSame($wrong, $unknown);

        $this->postJson('/api/v1/mobile/auth/password', ['phone' => '01012345678', 'password' => 'mine-own'])->assertOk();
    }
}
