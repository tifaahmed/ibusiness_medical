<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** A card number is never a password, and the two old login routes are for staff only. */
class CardNumberPasswordTest extends TestCase
{
    use RefreshDatabase;

    private const ROUTES = ['/api/auth/login', '/api/v1/auth/login'];

    private function member(string $password, ?\Illuminate\Support\Carbon $setAt = null): User
    {
        $user = User::factory()->create(['phone' => '01012345678', 'email' => 'm@example.com']);
        $user->forceFill(['password' => Hash::make($password), 'password_set_at' => $setAt])->saveQuietly();
        Membership::factory()->active()->withMembershipNumber('654321')->create(['user_id' => $user->id]);

        return $user;
    }

    private function attempt(string $route, string $login, string $password): int
    {
        return $this->postJson($route, ['login' => $login, 'password' => $password])->status();
    }

    /** @test */
    public function the_old_routes_refuse_every_member(): void
    {
        $this->member('secret1234', now());

        foreach (self::ROUTES as $route) {
            $this->assertSame(422, $this->attempt($route, '01012345678', 'secret1234'), $route);
        }

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    /** @test */
    public function staff_still_sign_in_there_but_never_with_a_card_number(): void
    {
        $user = $this->member('654321', now());
        $user->assignRole(Role::findOrCreate('editor', 'web'));

        foreach (self::ROUTES as $route) {
            $this->assertSame(422, $this->attempt($route, 'm@example.com', '654321'), $route);
        }

        $user->forceFill(['password' => Hash::make('staff-secret-9')])->saveQuietly();

        foreach (self::ROUTES as $route) {
            $this->assertSame(200, $this->attempt($route, 'm@example.com', 'staff-secret-9'), $route);
        }
    }

    /** @test */
    public function the_app_password_door_and_the_web_login_refuse_a_card_number_too(): void
    {
        $this->member('654321', now());

        $this->postJson('/api/v1/mobile/auth/password', ['phone' => '01012345678', 'password' => '654321'])
            ->assertJsonPath('reason', 'invalid_password');
        $this->post('/login', ['email' => 'm@example.com', 'password' => '654321']);
        $this->assertGuest('web');
    }

    /** @test */
    public function a_card_holder_who_never_chose_a_password_uses_the_code(): void
    {
        $this->member('some-old-random-text');

        $this->post('/login', ['email' => 'm@example.com', 'password' => 'some-old-random-text']);
        $this->assertGuest('web');
    }

    /** @test */
    public function the_repair_command_replaces_only_card_number_passwords(): void
    {
        $bad = $this->member('654321');
        $good = User::factory()->create();
        $good->forceFill(['password' => Hash::make('mine-own'), 'password_set_at' => now()])->saveQuietly();
        Membership::factory()->create(['user_id' => $good->id]);

        $this->artisan('members:sync-users')->assertSuccessful();

        $this->assertFalse(Hash::check('654321', (string) $bad->fresh()->password));
        $this->assertTrue(Hash::check('mine-own', (string) $good->fresh()->password));
    }
}
