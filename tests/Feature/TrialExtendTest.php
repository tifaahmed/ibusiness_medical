<?php

namespace Tests\Feature;

use App\Actions\Membership\ExtendTrialCard;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Staff extend a trial by a week or a month (ExtendTrialCard). Needs a throwaway database (name ends in `_test`) —
 * never the live one. See AGENTS.md "NEVER LOSE DATA".
 */
class TrialExtendTest extends TestCase
{
    use RefreshDatabase;

    private function trialCard(string $end, string $expiry, string $plan = Membership::PLAN_TRIAL, bool $active = true): Membership
    {
        $user = User::factory()->create();

        return Membership::query()->forceCreate([
            'user_id' => $user->id, 'membership_number' => (string) random_int(100000, 999999), 'slug' => 'te'.random_int(1000, 9999),
            'registration_date' => now()->subDays(40), 'expiration_date' => $expiry, 'trial_started_at' => now()->subDays(40),
            'trial_ends_at' => $end, 'plan' => $plan, 'is_active' => $active, 'is_visible' => true, 'is_paid' => false,
        ]);
    }

    public function test_a_week_from_the_end_date_of_an_expired_trial_reopens_it(): void
    {
        // Ended less than a week ago, so one more week from that date is still ahead.
        $oldEnd = now()->subDays(3)->startOfDay();
        $m = $this->trialCard($oldEnd->toDateString(), $oldEnd->toDateString(), Membership::PLAN_TRIAL, false);

        $updated = app(ExtendTrialCard::class)->handle($m, 7, ExtendTrialCard::FROM_EXPIRY);

        $this->assertSame($oldEnd->copy()->addDays(7)->toDateString(), $updated->trial_ends_at->toDateString());
        $this->assertSame($oldEnd->copy()->addDays(7)->toDateString(), $updated->expiration_date->toDateString());
        $this->assertTrue((bool) $updated->is_active);
        $this->assertTrue($updated->isTrial());
        $this->assertSame(Membership::STATE_TRIAL, $updated->state());
        $this->assertSame(['started', 'extended'], $m->trials()->pluck('event')->all());
    }

    public function test_a_month_from_today_sets_the_end_from_today_not_from_the_old_date(): void
    {
        $oldEnd = now()->subDays(10)->startOfDay();
        $m = $this->trialCard($oldEnd->toDateString(), $oldEnd->toDateString(), Membership::PLAN_TRIAL, false);

        $updated = app(ExtendTrialCard::class)->handle($m, 30, ExtendTrialCard::FROM_TODAY);

        $this->assertSame(now()->startOfDay()->addDays(30)->toDateString(), $updated->trial_ends_at->toDateString());
        $this->assertSame($updated->trial_ends_at->toDateString(), $updated->expiration_date->toDateString());
    }

    public function test_from_today_is_refused_when_it_would_end_a_running_trial_earlier(): void
    {
        $end = now()->addDays(60)->startOfDay();
        $m = $this->trialCard($end->toDateString(), $end->toDateString());

        try {
            app(ExtendTrialCard::class)->handle($m, 7, ExtendTrialCard::FROM_TODAY);
            $this->fail('A trial must never be shortened by the extend button.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('days', $e->errors());
        }

        $this->assertSame($end->toDateString(), $m->fresh()->trial_ends_at->toDateString());
    }

    public function test_a_card_that_is_not_on_trial_is_refused(): void
    {
        $end = now()->subDays(3)->startOfDay();
        $m = $this->trialCard($end->toDateString(), $end->toDateString(), Membership::PLAN_FULL, false);

        $this->expectException(ValidationException::class);
        app(ExtendTrialCard::class)->handle($m, 7, ExtendTrialCard::FROM_EXPIRY);
    }

    public function test_only_a_week_or_a_month_is_offered(): void
    {
        $end = now()->subDays(3)->startOfDay();
        $m = $this->trialCard($end->toDateString(), $end->toDateString(), Membership::PLAN_TRIAL, false);

        $this->expectException(ValidationException::class);
        app(ExtendTrialCard::class)->handle($m, 14, ExtendTrialCard::FROM_EXPIRY);
    }
}
