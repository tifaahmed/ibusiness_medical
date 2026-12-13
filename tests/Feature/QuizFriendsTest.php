<?php

namespace Tests\Feature;

use App\Models\LoyaltyTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** «Your rank among friends»: only players among the sent numbers, plus the caller; signed in only. */
class QuizFriendsTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function it_ranks_the_players_among_the_sent_numbers_with_me(): void
    {
        $player = function (string $phone, string $name, ?int $points) {
            $user = User::factory()->create(['phone' => $phone, 'name' => $name]);
            if ($points !== null) {
                LoyaltyTransaction::query()->create(['user_id' => $user->id, 'source' => LoyaltyTransaction::SOURCE_QUIZ, 'client_id' => 'q'.$user->id, 'points' => $points]);
            }

            return $user;
        };
        $me = $player('01011111111', 'Mona Ali', 50);
        $player('01022222222', 'Omar Hassan', 200);
        $player('+201033333333', 'Sara Adel', 10);
        $player('01044444444', 'Never Played', null);
        $player('01055555555', 'Not Asked', 900);

        $this->postJson('/api/v1/loyalty/friends', ['phones' => []])->assertUnauthorized();

        Sanctum::actingAs($me);
        $rows = $this->postJson('/api/v1/loyalty/friends', ['phones' => ['+20 102 222 2222', '01033333333', '01044444444', '01011111111', '01099999999', 'abc']])
            ->assertOk()->json('data.friends');

        $this->assertSame([
            ['rank' => 1, 'phone' => '+20 102 222 2222', 'name' => 'Omar H.', 'points' => 200, 'me' => false],
            ['rank' => 2, 'phone' => null, 'name' => 'Mona A.', 'points' => 50, 'me' => true],
            ['rank' => 3, 'phone' => '01033333333', 'name' => 'Sara A.', 'points' => 10, 'me' => false],
        ], $rows);
    }

    /** @test */
    public function it_matches_sha256_hashes_of_e164_numbers_and_returns_only_the_hash_it_was_given(): void
    {
        $make = function (string $phone, string $name, int $points) {
            $user = User::factory()->create(['phone' => $phone, 'name' => $name]);
            LoyaltyTransaction::query()->create(['user_id' => $user->id, 'source' => LoyaltyTransaction::SOURCE_QUIZ, 'client_id' => 'h'.$user->id, 'points' => $points]);

            return $user;
        };
        $me = $make('01011111111', 'Mona Ali', 50);
        $make('01022222222', 'Omar Hassan', 200);
        $make('01055555555', 'Not Asked', 900);

        $h = fn (string $e164) => hash('sha256', $e164);
        Sanctum::actingAs($me);

        $this->postJson('/api/v1/loyalty/friends', ['hashes' => ['not-a-hash']])->assertUnprocessable();

        $rows = $this->postJson('/api/v1/loyalty/friends', ['hashes' => [$h('+201022222222'), $h('+201099999999')]])->assertOk()->json('data.friends');
        $this->assertSame([
            ['rank' => 1, 'phone' => $h('+201022222222'), 'name' => 'Omar H.', 'points' => 200, 'me' => false],
            ['rank' => 2, 'phone' => null, 'name' => 'Mona A.', 'points' => 50, 'me' => true],
        ], $rows);
    }
}
