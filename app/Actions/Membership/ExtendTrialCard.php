<?php

namespace App\Actions\Membership;

use App\Models\Membership;
use App\Models\MemberLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Gives a TRIAL card more time by hand (owner decision 2026-12-01): one week or one month, counted either from the
 * trial's current end date (`from_expiry`) or from today (`from_today`).
 *
 * This is the one deliberate way round the trial lock: the form's date box stays locked once the trial has passed,
 * and this button is how staff give the member more time. It never shortens a trial, never turns a paid card into
 * a trial, and never moves a relative. The trial's end date and the membership expiry are written in ONE save, so the
 * trial history gets one `extended` row. The card is switched back on, because an expired trial is switched off.
 */
final class ExtendTrialCard
{
    public const FROM_EXPIRY = 'from_expiry';

    public const FROM_TODAY = 'from_today';

    /** A week or a month — nothing else is offered on the buttons. */
    public const ALLOWED_DAYS = [7, 30];

    public static function fromOptions(): array
    {
        return [self::FROM_EXPIRY, self::FROM_TODAY];
    }

    /**
     * @throws ValidationException when the card is not a trial, the days/base are not offered, or "from today" would
     *                             end the trial earlier than it already ends
     */
    public function handle(Membership $membership, int $days, string $from, ?int $adminId = null): Membership
    {
        if (! in_array($days, self::ALLOWED_DAYS, true) || ! in_array($from, self::fromOptions(), true)) {
            throw ValidationException::withMessages(['days' => __('admin.member.trial_extend_invalid')]);
        }

        return DB::transaction(function () use ($membership, $days, $from, $adminId) {
            $m = Membership::query()->whereKey($membership->id)->lockForUpdate()->firstOrFail();

            if ($m->plan !== Membership::PLAN_TRIAL) {
                throw ValidationException::withMessages(['days' => __('admin.member.trial_extend_not_trial')]);
            }

            $currentEnd = ($m->trialEndsOn() ?? now())->copy()->startOfDay();
            $base = $from === self::FROM_TODAY ? now()->startOfDay() : $currentEnd->copy();
            $newEnd = $base->copy()->addDays($days);

            if ($newEnd->lt($currentEnd)) {
                throw ValidationException::withMessages(['days' => __('admin.member.trial_extend_would_shorten', ['date' => $currentEnd->toDateString()])]);
            }

            $oldValues = [
                'trial_ends_at' => $m->trial_ends_at?->toDateString(),
                'expiration_date' => $m->expiration_date?->toDateString(),
                'is_active' => (bool) $m->is_active,
            ];

            $expiry = $m->expiration_date === null || $m->expiration_date->copy()->startOfDay()->lt($newEnd)
                ? $newEnd
                : $m->expiration_date;

            $m->forceFill([
                'trial_ends_at' => $newEnd->toDateString(),
                'expiration_date' => $expiry->toDateString(),
                'is_active' => true,
            ])->save();

            MemberLog::record(
                membershipId: $m->id,
                adminId: $adminId,
                action: MemberLog::ACTION_UPDATED,
                oldValues: $oldValues,
                newValues: [
                    'trial_ends_at' => $m->trial_ends_at?->toDateString(),
                    'expiration_date' => $m->expiration_date?->toDateString(),
                    'is_active' => true,
                    'reason' => 'trial_extended',
                    'days' => $days,
                    'from' => $from,
                ],
            );

            return $m->refresh();
        });
    }
}
