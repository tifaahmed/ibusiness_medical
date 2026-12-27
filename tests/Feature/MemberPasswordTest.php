<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Phone / card number + password, set with only the new password; the SMS code stays the other way in. */
class MemberPasswordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // These cover the answers old builds got; PhoneCheckNeutralTest covers the neutral one.
        config(['privacy.phone_check_neutral' => false]);
    }

    /** @test */
    public function a_member_sets_a_password_then_signs_in_by_phone_or_card_number(): void
    {
        [$user, $card] = $this->member();
        $this->postJson('/api/v1/mobile/auth/phone-check', ['phone' => $user->phone])->assertJsonPath('data.has_password', false);

        Sanctum::actingAs($user);
        $this->putJson('/api/v1/profile/member-password', ['password' => 'pass-1234'])->assertOk();
        $this->app['auth']->forgetGuards();

        $this->postJson('/api/v1/mobile/auth/phone-check', ['phone' => $user->phone])->assertJsonPath('data.has_password', true);
        $this->postJson('/api/v1/mobile/auth/card/phone-hint', ['card_number' => $card->membership_number])->assertJsonPath('data.has_password', true);

        $this->postJson('/api/v1/mobile/auth/password', ['phone' => '+20 106 666 6666', 'password' => 'pass-1234'])
            ->assertOk()->assertJsonPath('data.user.id', $user->id)->assertJsonStructure(['data' => ['token']]);
        $this->postJson('/api/v1/mobile/auth/password', ['card_number' => $card->membership_number, 'password' => 'pass-1234'])
            ->assertOk()->assertJsonPath('data.user.id', $user->id);
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    /** @test */
    public function an_old_password_such_as_the_card_number_never_opens_the_account(): void
    {
        [$user, $card] = $this->member();
        $user->update(['password' => Hash::make($card->membership_number)]);

        $this->postJson('/api/v1/mobile/auth/password', ['phone' => $user->phone, 'password' => $card->membership_number])
            ->assertUnprocessable()->assertJsonPath('reason', 'no_password');

        Sanctum::actingAs($user);
        $this->putJson('/api/v1/profile/member-password', ['password' => 'abc'])->assertUnprocessable();
        $this->putJson('/api/v1/profile/member-password', ['password' => 'thirteen-char'])->assertUnprocessable();

        // Any other write of the password takes the sign-in away again.
        $user->setMemberPassword('pass-1234');
        $user->update(['password' => Hash::make('123456789')]);
        $this->assertFalse($user->fresh()->hasMemberPassword());
    }

    /** @test */
    public function wrong_passwords_are_counted_and_lock_the_account_for_password_sign_in(): void
    {
        [$user] = $this->member();
        $user->setMemberPassword('pass-1234');
        $try = fn (string $password) => $this->postJson('/api/v1/mobile/auth/password', ['phone' => $user->phone, 'password' => $password]);

        $try('wrong-pass')->assertUnprocessable()->assertJsonPath('reason', 'invalid_password')->assertJsonPath('attempts_left', 4);
        foreach (range(1, 3) as $i) {
            $try('wrong-pass')->assertUnprocessable();
        }
        $try('wrong-pass')->assertStatus(429)->assertJsonPath('reason', 'too_many_attempts');
        $try('pass-1234')->assertStatus(429);

        // Changing the password (signed in by the code) opens it again.
        Sanctum::actingAs($user);
        $this->putJson('/api/v1/profile/member-password', ['password' => 'pass-5678'])->assertOk();
        $this->app['auth']->forgetGuards();
        $try('pass-5678')->assertOk();
    }

    /** @test */
    public function staff_accounts_neither_set_nor_use_a_member_password(): void
    {
        [$user] = $this->member();
        $user->setMemberPassword('pass-1234');
        \Spatie\Permission\Models\Role::findOrCreate('super_admin', 'web');
        $user->assignRole('super_admin');

        $this->postJson('/api/v1/mobile/auth/password', ['phone' => $user->phone, 'password' => 'pass-1234'])->assertJsonPath('reason', 'no_password');
        Sanctum::actingAs($user);
        $this->putJson('/api/v1/profile/member-password', ['password' => 'taken-over-99'])->assertForbidden();
        $this->assertTrue(Hash::check('pass-1234', $user->fresh()->password));
    }

    /** @test */
    public function the_registration_form_sets_the_password_and_a_new_phone_is_unverified(): void
    {
        $user = User::factory()->create(['phone' => '01055555555']);
        $user->forceFill(['phone_verified_at' => now()])->save();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/membership/trial', ['name' => 'Ali Hassan', 'gender' => 'male', 'password' => 'pass-1234'])->assertCreated()->assertJsonPath('data.has_password', true);
        $this->assertTrue(Hash::check('pass-1234', $user->fresh()->password));

        // The same number written another way stays verified; a different one does not.
        $user->fresh()->update(['phone' => '+201055555555']);
        $this->assertNotNull($user->fresh()->phone_verified_at);
        $user->fresh()->update(['phone' => '01044444444']);
        $this->assertNull($user->fresh()->phone_verified_at);
    }

    /** @test */
    public function the_members_list_filters_by_verified_phone(): void
    {
        $this->withoutVite();
        $this->seed(\Database\Seeders\PermissionSeeder::class);
        [$verified] = $this->member('01011111111', '111111');
        $verified->forceFill(['phone_verified_at' => now()])->save();
        [$other] = $this->member('01022222222', '222222');
        $admin = User::factory()->create(['phone' => '01000000001']);
        \Spatie\Permission\Models\Role::findOrCreate('super_admin', 'web');
        $admin->assignRole('super_admin');

        foreach ([1 => $verified, 0 => $other] as $value => $expected) {
            $ids = [];
            $this->actingAs($admin)->get('/admin/user/membership?phone_verified='.$value)->assertOk()
                ->assertInertia(function ($page) use (&$ids) {
                    $props = $page->toArray()['props'];
                    $ids = collect($props['users']['data'] ?? $props['members']['data'] ?? [])->pluck('id')->all();
                });
            $this->assertSame([$expected->id], $ids);
        }
    }

    /** @return array{0: User, 1: Membership} */
    private function member(string $phone = '01066666666', string $number = '123456'): array
    {
        $user = User::factory()->create(['phone' => $phone]);
        $card = Membership::factory()->create([
            'user_id' => $user->id, 'member_type' => Membership::TYPE_PRIMARY, 'plan' => Membership::PLAN_FULL, 'is_active' => true,
            'is_visible' => true, 'expiration_date' => now()->addYear(), 'membership_number' => $number, 'completed_at' => now(),
        ]);

        return [$user, $card];
    }
}
