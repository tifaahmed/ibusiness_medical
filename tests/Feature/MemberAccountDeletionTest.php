<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** A member deleting their own account: the owner of a card takes the relatives along, a relative leaves alone. */
class MemberAccountDeletionTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function the_owner_deletes_the_account_and_every_relative_goes_with_it(): void
    {
        $owner = User::factory()->create(['phone' => '01062587475']);
        $card = Membership::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $relative = Membership::factory()->create([
            'user_id' => User::factory()->create()->id, 'member_type' => Membership::TYPE_RELATIVE,
            'parent_membership_id' => $card->id, 'relationship' => 'wife', 'national_id' => '29801010102345',
        ]);

        Sanctum::actingAs($owner);

        $this->deleteJson('/api/v1/account', ['confirm' => true])
            ->assertOk()->assertJsonPath('data.removed_relatives', 1);

        $this->assertSoftDeleted('users', ['id' => $owner->id]);
        $this->assertSoftDeleted('memberships', ['id' => $card->id]);
        $this->assertSoftDeleted('memberships', ['id' => $relative->id]);
        $this->assertSoftDeleted('users', ['id' => $relative->user_id]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /** @test */
    public function a_relative_deleting_themselves_leaves_the_card_alone(): void
    {
        $owner = User::factory()->create();
        $card = Membership::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $relativeUser = User::factory()->create();
        $relative = Membership::factory()->create([
            'user_id' => $relativeUser->id, 'member_type' => Membership::TYPE_RELATIVE,
            'parent_membership_id' => $card->id, 'relationship' => 'son', 'national_id' => '29801010102345',
        ]);

        Sanctum::actingAs($relativeUser);

        $this->deleteJson('/api/v1/account', ['confirm' => true])->assertOk()->assertJsonPath('data.removed_relatives', 0);

        $this->assertSoftDeleted('memberships', ['id' => $relative->id]);
        $this->assertNotSoftDeleted('memberships', ['id' => $card->id]);
        $this->assertNotSoftDeleted('users', ['id' => $owner->id]);
    }

    /** @test */
    public function it_needs_confirmation_and_a_signed_in_member(): void
    {
        $this->deleteJson('/api/v1/account', ['confirm' => true])->assertUnauthorized();

        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->deleteJson('/api/v1/account')->assertUnprocessable();
        $this->assertNotSoftDeleted('users', ['id' => $user->id]);
    }

    /** @test */
    public function deleting_the_account_deletes_its_push_tokens_only(): void
    {
        $owner = User::factory()->create();
        Membership::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $other = User::factory()->create();
        foreach ([[$owner, 'a'], [$other, 'b']] as [$user, $letter]) {
            \App\Models\DevicePushToken::create([
                'token' => str_repeat($letter, 40), 'token_hash' => hash('sha256', str_repeat($letter, 40)),
                'platform' => 'ios', 'user_id' => $user->id,
            ]);
        }

        Sanctum::actingAs($owner);
        $this->deleteJson('/api/v1/account', ['confirm' => true])->assertOk();

        $this->assertDatabaseMissing('device_push_tokens', ['user_id' => $owner->id]);
        $this->assertDatabaseHas('device_push_tokens', ['user_id' => $other->id]);
    }

    /** @test */
    public function the_personal_data_is_erased_and_orders_keep_theirs(): void
    {
        $owner = User::factory()->create(['name' => 'Erase Me', 'phone' => '01062587475', 'email' => 'erase@me.test', 'date_of_birth' => '1990-01-01', 'gender' => 'male']);
        $card = Membership::factory()->create(['user_id' => $owner->id, 'is_active' => true, 'national_id' => '29001010102345']);
        $wife = Membership::factory()->create([
            'user_id' => User::factory()->create(['name' => 'Wife Name', 'phone' => '01062587400'])->id, 'member_type' => Membership::TYPE_RELATIVE,
            'parent_membership_id' => $card->id, 'relationship' => 'wife', 'national_id' => '29801010102345',
        ]);
        \Illuminate\Support\Facades\DB::table('addresses')->insert(['membership_id' => $card->id, 'type' => 'home', 'address' => '1 Secret St']);

        Sanctum::actingAs($owner);
        $this->deleteJson('/api/v1/account', ['confirm' => true])->assertOk();

        foreach ([$owner->id, $wife->user_id] as $id) {
            $this->assertDatabaseHas('users', ['id' => $id, 'name' => 'حساب محذوف', 'phone' => null, 'email' => null, 'date_of_birth' => null, 'gender' => null]);
        }
        $this->assertDatabaseHas('memberships', ['id' => $card->id, 'national_id' => null]);
        $this->assertDatabaseHas('memberships', ['id' => $wife->id, 'national_id' => null]);
        $this->assertDatabaseMissing('addresses', ['membership_id' => $card->id]);
        $this->assertDatabaseHas('erased_phones', []);
        $this->assertDatabaseCount('erased_phones', 2);
        $logs = \Illuminate\Support\Facades\DB::table('member_logs')->get()->toJson();
        $this->assertStringNotContainsString('29001010102345', $logs);
    }

    /** @test */
    public function the_same_phone_starts_a_fresh_account_without_a_second_free_trial(): void
    {
        $owner = User::factory()->create(['phone' => '01062587475']);
        $card = Membership::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        Sanctum::actingAs($owner);
        $this->deleteJson('/api/v1/account', ['confirm' => true])->assertOk();

        $again = app(\App\Services\Otp\MemberRegistration::class)->register('01062587475');

        $this->assertNotSame($owner->id, $again->id);
        $this->assertSoftDeleted('memberships', ['id' => $card->id]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Actions\Membership\StartTrialCard::class)->handle($again, 'New Name');
    }

    /** @test */
    public function a_cash_out_still_on_its_way_postpones_the_deletion(): void
    {
        $owner = User::factory()->create(['phone' => '01062587475']);
        \App\Models\WalletWithdrawal::create([
            'user_id' => $owner->id, 'amount' => 100, 'method' => 'vodafone', 'msisdn' => '01062587475',
            'national_id' => '29001010102345', 'status' => 'pending', 'client_reference' => 'r-1',
        ]);
        Sanctum::actingAs($owner);

        $this->deleteJson('/api/v1/account', ['confirm' => true])->assertStatus(422);

        $this->assertDatabaseHas('users', ['id' => $owner->id, 'phone' => '01062587475', 'deleted_at' => null]);
    }
}
