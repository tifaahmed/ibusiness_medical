<?php

namespace Tests\Feature;

use App\Models\LoyaltyTransaction;
use App\Models\Setting;
use App\Support\LoyaltyPoints;
use App\Support\SiteSettings;
use App\Models\QuizBadgeDefinition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Loyalty points from the app's quiz: paid by speed, a wrong answer costs the admin setting `loyalty_points_wrong` (default 0), may go below zero, idempotent upload. */
class QuizLoyaltyTest extends TestCase
{
    use RefreshDatabase;

    private function answer(string $id, bool $correct, array $extra = []): array
    {
        return array_merge(['id' => $id, 'play_id' => 'play-1', 'quiz' => 'mcq:football', 'question_id' => 1, 'correct' => $correct, 'seconds' => 1, 'answered_at' => now()->toIso8601String()], $extra);
    }

    /** The admin setting `loyalty_points_wrong`, as /admin/setting stores it. */
    private function setWrongCost(string $value): void
    {
        SiteSettings::put(LoyaltyPoints::POINTS_WRONG, $value, Setting::TYPE_NUMBER, ['en' => 'x', 'ar' => 'x']);
        SiteSettings::forget();
    }

    /** The admin setting `loyalty_quiz_plays_per_day`, as /admin/setting stores it. */
    private function setPlays(string $value): void
    {
        SiteSettings::put(LoyaltyPoints::PLAYS_PER_DAY, $value, Setting::TYPE_NUMBER, ['en' => 'x', 'ar' => 'x']);
        SiteSettings::forget();
    }

    /** @test */
    public function the_admin_decides_the_plays_a_day_and_every_client_is_told(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->assertDatabaseHas('settings', ['slug' => LoyaltyPoints::PLAYS_PER_DAY, 'value' => '1']);

        $this->setPlays('2');
        $this->getJson('/api/v1/mobile/loyalty/badges')->assertOk()->assertJsonPath('data.plays_per_day', 2);
        $this->getJson('/api/v1/loyalty')->assertOk()->assertJsonPath('data.plays_per_day', 2);

        $answers = array_merge($this->play('a1', 1), $this->play('a2', 1), $this->play('a3', 1));
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $answers])->assertOk()
            ->assertJsonPath('data.accepted', 2)->assertJsonPath('data.over_daily_limit', 1)->assertJsonPath('data.plays_per_day', 2);

        // zero or a negative number never closes the game, and never lifts the cap
        foreach (['0', '-3'] as $bad) {
            $this->setPlays($bad);
            $this->assertSame(1, LoyaltyPoints::playsPerDay());
        }
    }

    /** @test */
    public function a_wrong_answer_costs_nothing_until_the_admin_sets_a_price(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->assertSame(0, LoyaltyPoints::pointsWrong());
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [$this->answer('w1', false)]])->assertOk()->assertJsonPath('data.points', 0);
        $this->getJson('/api/v1/loyalty')->assertOk()->assertJsonPath('data.points_wrong', 0)->assertJsonPath('data.wrong_answers', 1);
    }

    /** @test */
    public function the_admin_decides_how_many_points_a_wrong_answer_takes_away(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->setWrongCost('5');
        $this->assertSame(-5, LoyaltyPoints::pointsWrong());
        $this->assertSame(-5, LoyaltyPoints::forAnswer(false, 3.0));
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [$this->answer('w1', false)]])->assertOk()->assertJsonPath('data.points', -5);
        $this->getJson('/api/v1/loyalty')->assertOk()->assertJsonPath('data.points_wrong', -5);

        // a minus sign typed by mistake means the same, and a right answer is not affected
        $this->setWrongCost('-8');
        $this->assertSame(-8, LoyaltyPoints::pointsWrong());
        $this->assertSame(100, LoyaltyPoints::forAnswer(true, 1.0));

        // answers already booked keep the figure they were booked with
        $this->setWrongCost('0');
        $this->getJson('/api/v1/loyalty')->assertOk()->assertJsonPath('data.points', -5);
    }

    /** @test */
    public function it_needs_a_token(): void
    {
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [$this->answer('a', true)]])->assertUnauthorized();
        $this->getJson('/api/v1/loyalty')->assertUnauthorized();
    }

    /** @test */
    public function the_backend_decides_the_points(): void
    {
        $this->setWrongCost('100');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [
            // A client-sent `points` is ignored.
            $this->answer('a', true, ['points' => 9999]),
            $this->answer('b', true),
            $this->answer('c', false, ['timed_out' => true]),
        ]])->assertOk()->assertJsonPath('data.accepted', 3)->assertJsonPath('data.points', 100);

        $this->assertSame(100, LoyaltyTransaction::balanceOf($user->id));
    }

    /** @test */
    public function the_balance_can_go_below_zero(): void
    {
        $this->setWrongCost('100');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [$this->answer('a', false), $this->answer('b', false)]])
            ->assertOk()->assertJsonPath('data.points', -200);
    }

    /** @test */
    public function sending_the_same_answers_twice_books_them_once(): void
    {
        $this->setWrongCost('100');
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $body = ['answers' => [$this->answer('a', true), $this->answer('b', false)]];

        $this->postJson('/api/v1/loyalty/quiz-answers', $body)->assertOk()->assertJsonPath('data.accepted', 2);
        $this->postJson('/api/v1/loyalty/quiz-answers', $body)->assertOk()->assertJsonPath('data.accepted', 0)->assertJsonPath('data.duplicates', 2)->assertJsonPath('data.points', 0);

        $this->assertSame(2, LoyaltyTransaction::query()->where('user_id', $user->id)->count());
    }

    /** @test */
    public function members_do_not_share_points_or_ids(): void
    {
        $this->setWrongCost('100');
        $one = User::factory()->create();
        $two = User::factory()->create();

        Sanctum::actingAs($one);
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [$this->answer('same', true)]])->assertOk();

        Sanctum::actingAs($two);
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [$this->answer('same', false)]])->assertOk()->assertJsonPath('data.points', -100);
        $this->getJson('/api/v1/loyalty')->assertOk()->assertJsonPath('data.points', -100)->assertJsonPath('data.wrong_answers', 1);
    }

    /** @test */
    public function it_refuses_a_malformed_or_oversized_batch(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => []])->assertUnprocessable();
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [['id' => 'x']]])->assertUnprocessable();

        $many = array_map(fn ($i) => $this->answer("id-$i", true), range(1, 101));
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $many])->assertUnprocessable();
    }

    private function batch(string $prefix, array $pattern, int $stage = 1): array
    {
        return array_map(fn (bool $correct, int $i) => $this->answer("$prefix-$i", $correct, ['question_id' => $i + 1, 'stage' => $stage, 'answered_at' => now()->subSeconds(1000 - $i)->toIso8601String()]), $pattern, array_keys($pattern));
    }

    /** @test */
    public function ten_right_answers_earn_the_first_solved_badge_once(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $first = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('a', array_fill(0, 10, true))])->assertOk();
        $this->assertContains('solved_10', array_column($first->json('data.new_badges'), 'key'));
        $this->assertContains('streak_10', array_column($first->json('data.new_badges'), 'key'));

        $second = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('b', array_fill(0, 3, true))])->assertOk();
        $this->assertSame([], $second->json('data.new_badges'));
    }

    /** @test */
    public function a_wrong_answer_breaks_the_streak(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $pattern = array_merge(array_fill(0, 6, true), [false], array_fill(0, 6, true));
        $response = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('s', $pattern)])->assertOk();

        $this->assertSame(6, $response->json('data.stats.mcq:football.best_streak'));
        $this->assertNotContains('streak_10', array_column($response->json('data.new_badges'), 'key'));
    }

    /** @test */
    public function reaching_a_new_stage_earns_the_stage_badge(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('g', [true, true], stage: 2)])->assertOk();

        $this->assertContains('stage_2', array_column($response->json('data.new_badges'), 'key'));
    }

    /** @test */
    public function the_catalog_lists_every_badge_with_progress_and_belongs_to_the_member(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('c', array_fill(0, 12, true))])->assertOk();

        $catalog = collect($this->getJson('/api/v1/loyalty')->assertOk()->json('data.badges'));
        $football = $catalog->where('quiz', 'mcq:football');
        // 7 kinds x 5 levels = 35 badges in each of the five sections.
        $this->assertSame(175, $catalog->count());
        $this->assertSame(35, $football->count());
        $this->assertTrue($football->firstWhere('key', 'solved_10')['earned']);
        $this->assertFalse($football->firstWhere('key', 'solved_50')['earned']);
        $this->assertSame(12, $football->firstWhere('key', 'solved_50')['progress']);
        // Right answers in football earn nothing in the other section.
        $this->assertFalse($catalog->where('quiz', 'mcq:fawazeer')->firstWhere('key', 'solved_10')['earned']);

        Sanctum::actingAs(User::factory()->create());
        $this->assertFalse(collect($this->getJson('/api/v1/loyalty')->json('data.badges'))->where('quiz', 'mcq:football')->firstWhere('key', 'solved_10')['earned']);
    }

    /** @test */
    public function earning_a_badge_pays_its_reward_points_once(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // 10 fast right answers (one perfect play): 10 x 100 points, plus solved_10 (10), streak_5 (10), streak_10 (20), plays_1 (10), perfect_1 (40) and fast_10 (20) from the seeded rewards.
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('r', array_fill(0, 10, true))])->assertOk()->assertJsonPath('data.points', 1110);

        // The same batch again books nothing, rewards included.
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('r', array_fill(0, 10, true))])->assertOk()->assertJsonPath('data.points', 1110);
        $this->assertSame(6, LoyaltyTransaction::query()->where('user_id', $user->id)->where('source', 'badge')->count());
    }

    /** @test */
    public function the_admin_controls_what_a_badge_needs_and_pays(): void
    {
        Sanctum::actingAs(User::factory()->create());

        QuizBadgeDefinition::query()->where('kind', 'solved')->where('threshold', 10)->update(['threshold' => 3, 'reward_points' => 77, 'title' => 'ثلاثة صح']);
        QuizBadgeDefinition::query()->where('kind', 'streak')->update(['is_active' => false]);

        $response = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('d', array_fill(0, 3, true))])->assertOk();

        $new = collect($response->json('data.new_badges'));
        $this->assertSame(['solved_3'], $new->pluck('key')->all());
        $this->assertSame('ثلاثة صح', $new->first()['title']);
        $this->assertSame(77, $new->first()['reward_points']);
        $this->assertSame(300 + 77, $response->json('data.points'));
        // A switched-off badge is neither earned nor listed.
        $this->assertNull(collect($response->json('data.badges'))->firstWhere('kind', 'streak'));
    }

    /** @test */
    public function the_history_lists_plays_badges_and_admin_grants_newest_first(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->batch('h', array_fill(0, 10, true))])->assertOk();
        LoyaltyTransaction::query()->create(['user_id' => $user->id, 'source' => 'admin', 'client_id' => 'admin:1', 'points' => 500, 'note' => 'مكافأة', 'created_at' => now()->addMinute()]);

        $entries = collect($this->getJson('/api/v1/loyalty/history')->assertOk()->json('data.entries'));

        $this->assertSame('admin', $entries->first()['type']);
        $this->assertSame(500, $entries->first()['points']);
        $this->assertSame('مكافأة', $entries->first()['note']);
        $this->assertSame(['admin', 'badge', 'play'], $entries->pluck('type')->unique()->sort()->values()->all());
        $play = $entries->firstWhere('type', 'play');
        $this->assertSame([10, 0, 1000], [$play['right'], $play['wrong'], $play['points']]);
        $this->assertSame(10 + 10 + 20 + 10 + 40 + 20, $entries->where('type', 'badge')->sum('points'));
    }

    /** One short play: `$n` answers sharing a play id, on the given section, at the given time. */
    private function play(string $playId, int $n = 2, string $quiz = 'mcq:football', ?string $at = null): array
    {
        return array_map(fn (int $i) => $this->answer("$playId-$i", true, ['play_id' => $playId, 'quiz' => $quiz, 'question_id' => $i + 1, 'answered_at' => $at ?? now()->toIso8601String()]), range(1, $n));
    }

    /** @test */
    public function a_section_allows_five_plays_a_day_and_the_sixth_earns_nothing(): void
    {
        $this->setPlays('5'); // the cap is an admin setting; these cases pin the mechanics at 5
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $answers = [];
        foreach (range(1, 6) as $n) {
            $answers = array_merge($answers, $this->play("p$n"));
        }

        $response = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $answers])->assertOk();

        $this->assertSame(10, $response->json('data.accepted'));
        $this->assertSame(2, $response->json('data.over_daily_limit'));
        $this->assertSame(5, LoyaltyTransaction::query()->where('user_id', $user->id)->where('source', 'quiz')->distinct()->count('play_id'));
        $this->assertDatabaseMissing('loyalty_transactions', ['user_id' => $user->id, 'play_id' => 'p6']);

        // Sending the sixth play again, or in a later request the same day, is still refused; the five stay.
        $again = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $this->play('p6')])->assertOk();
        $this->assertSame(0, $again->json('data.accepted'));
        $this->assertSame(2, $again->json('data.over_daily_limit'));
        // More answers of a play that already counts are fine.
        $more = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [$this->answer('p1-extra', true, ['play_id' => 'p1', 'quiz' => 'mcq:football'])]])->assertOk();
        $this->assertSame(1, $more->json('data.accepted'));
    }

    /** @test */
    public function by_default_a_section_allows_one_play_a_day_so_five_sections_allow_five(): void
    {
        $this->assertSame(1, LoyaltyPoints::playsPerDay());
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $answers = array_merge($this->play('a1', 1, 'mcq:football'), $this->play('a2', 1, 'mcq:football'), $this->play('b1', 1, 'mcq:fawazeer'));
        $response = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $answers])->assertOk();

        $this->assertSame(2, $response->json('data.accepted'));
        $this->assertSame(1, $response->json('data.over_daily_limit'));
    }

    /** @test */
    public function each_section_has_its_own_five_so_two_sections_allow_ten(): void
    {
        $this->setPlays('5'); // the cap is an admin setting; these cases pin the mechanics at 5
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $answers = [];
        foreach (range(1, 5) as $n) {
            $answers = array_merge($answers, $this->play("f$n", 1, 'mcq:football'), $this->play("w$n", 1, 'mcq:fawazeer'));
        }

        $response = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $answers])->assertOk();

        $this->assertSame(10, $response->json('data.accepted'));
        $this->assertSame(0, $response->json('data.over_daily_limit'));
    }

    /** @test */
    public function the_allowance_is_back_the_next_day(): void
    {
        $this->setPlays('5'); // the cap is an admin setting; these cases pin the mechanics at 5
        Sanctum::actingAs(User::factory()->create());
        $yesterday = now()->subDay()->toIso8601String();

        $answers = [];
        foreach (range(1, 6) as $n) {
            $answers = array_merge($answers, $this->play("y$n", 1, 'mcq:football', $yesterday));
        }
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $answers])->assertOk()->assertJsonPath('data.accepted', 5)->assertJsonPath('data.over_daily_limit', 1);

        // Today starts from zero again.
        $today = [];
        foreach (range(1, 5) as $n) {
            $today = array_merge($today, $this->play("t$n", 1));
        }
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $today])->assertOk()->assertJsonPath('data.accepted', 5)->assertJsonPath('data.over_daily_limit', 0);
    }

    /** @test */
    public function the_fawazeer_section_has_its_own_badges(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $answers = array_map(fn (int $i) => $this->answer("w-$i", true, ['play_id' => 'w1', 'quiz' => 'mcq:fawazeer', 'question_id' => $i]), range(1, 10));
        $response = $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $answers])->assertOk();

        $new = collect($response->json('data.new_badges'));
        $this->assertSame(['mcq:fawazeer'], $new->pluck('quiz')->unique()->values()->all());
        $this->assertContains('solved_10', $new->pluck('key')->all());
    }

    /** @test */
    public function every_section_starts_with_its_default_badges_and_earns_them_on_its_own(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $sections = ['mcq:football', 'mcq:fawazeer', 'mcq:general', 'mcq:history', 'mcq:cinema'];

        foreach ($sections as $quiz) {
            $this->assertSame(35, QuizBadgeDefinition::query()->where('quiz_key', $quiz)->count(), $quiz);
        }

        foreach (['mcq:general', 'mcq:history', 'mcq:cinema'] as $quiz) {
            $answers = array_map(fn (int $i) => $this->answer("$quiz-$i", true, ['play_id' => "play-$quiz", 'quiz' => $quiz, 'question_id' => $i]), range(1, 10));
            $new = collect($this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $answers])->assertOk()->json('data.new_badges'));

            $this->assertSame([$quiz], $new->pluck('quiz')->unique()->values()->all());
            $this->assertContains('solved_10', $new->pluck('key')->all());
        }
    }

    /** @test */
    public function anyone_can_list_all_the_badges_without_signing_in(): void
    {
        QuizBadgeDefinition::query()->where('kind', 'stage')->where('threshold', 5)->update(['is_active' => false, 'title' => 'مخفية']);
        QuizBadgeDefinition::query()->where('kind', 'solved')->where('threshold', 100)->update(['title' => 'مئة صح', 'icon' => '💯', 'reward_points' => 123]);

        $badges = collect($this->getJson('/api/v1/mobile/loyalty/badges')->assertOk()->json('data.badges'));

        $this->assertSame(170, $badges->count());
        $this->assertNull($badges->firstWhere('key', 'stage_5'));
        $hundred = $badges->firstWhere('key', 'solved_100');
        $this->assertSame(['مئة صح', '💯', 123, 'solved', 100], [$hundred['title'], $hundred['icon'], $hundred['reward_points'], $hundred['kind'], $hundred['threshold']]);
        // It is the catalog, not a member's record: no progress or earned flags.
        $this->assertArrayNotHasKey('earned', $hundred);
    }

    /** @test */
    public function a_right_answer_pays_by_speed_and_a_wrong_one_costs(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $at = fn (string $id, ?float $seconds, bool $correct = true) => $this->answer($id, $correct, ['seconds' => $seconds] + ['question_id' => crc32($id) % 1000]);
        $answers = [
            $at('a', 0.4), $at('b', 5.0), $at('c', 5.1), $at('d', 10.0), $at('e', 12.0), $at('f', 15.0), $at('g', 19.9), $at('h', 20.0), $at('i', 45.0),
        ];
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => $answers])->assertOk();

        $points = LoyaltyTransaction::query()->where('user_id', $user->id)->where('source', 'quiz')->orderBy('id')->pluck('points')->all();
        // within 5 s = 100, 5-10 s = 75, 10-15 s = 50, 15-20 s = 25, and slower than the clock pays the last tier.
        $this->assertSame([100, 100, 75, 75, 50, 50, 25, 25, 25], $points);
    }

    /** @test */
    public function an_answer_without_a_time_pays_the_lowest_tier_and_a_wrong_one_ignores_the_time(): void
    {
        $this->setWrongCost('100');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $noTime = $this->answer('n', true);
        unset($noTime['seconds']);
        $this->postJson('/api/v1/loyalty/quiz-answers', ['answers' => [$noTime, $this->answer('w', false, ['seconds' => 1])]])->assertOk();

        $this->assertSame([25, -100], LoyaltyTransaction::query()->where('user_id', $user->id)->where('source', 'quiz')->orderBy('id')->pluck('points')->all());
    }

    /** @test */
    public function the_summary_tells_the_scale_and_how_many_points_one_pound_is_worth(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $data = $this->getJson('/api/v1/loyalty')->assertOk()->json('data');
        $this->assertSame([['up_to_seconds' => 5, 'points' => 100], ['up_to_seconds' => 10, 'points' => 75], ['up_to_seconds' => 15, 'points' => 50], ['up_to_seconds' => 20, 'points' => 25]], $data['speed_tiers']);
        $this->assertEquals(100, $data['points_per_egp']);

        SiteSettings::put(LoyaltyPoints::POINTS_PER_EGP, '4', Setting::TYPE_NUMBER);
        SiteSettings::forget();
        $this->assertEquals(4, $this->getJson('/api/v1/mobile/loyalty/badges')->assertOk()->json('data.points_per_egp'));
    }
}
