<?php

namespace App\Actions\Membership;

use App\Models\MemberLog;
use App\Models\MemberPayment;
use App\Models\Membership;
use App\Support\RelativeFee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff record money a «paid» relative handed over outside the app: one `member_payments` row on the relative, and their
 * period moves a month or a year ahead (stacked on the time still left). They still end with the primary card.
 */
class RecordRelativePayment
{
    public function handle(Membership $relative, string $plan, float $amount, ?string $notes, ?int $adminId, ?Request $request = null): MemberPayment
    {
        return DB::transaction(function () use ($relative, $plan, $amount, $notes, $adminId, $request) {
            $locked = Membership::query()->lockForUpdate()->findOrFail($relative->id);

            if (! $locked->isRelative() || $locked->relative_fee_type !== Membership::FEE_PAID) {
                throw ValidationException::withMessages(['plan' => ['Mark this relative as paid (and save) before recording a payment.']]);
            }

            $months = $plan === RelativeFee::PLAN_MONTH ? 1 : RelativeFee::months();

            // A double click must not buy two periods.
            $repeat = MemberPayment::query()->where('membership_id', $locked->id)->where('months_paid', $months)
                ->where('amount', $amount)->where('created_at', '>=', now()->subMinute())->exists();
            if ($repeat) {
                throw ValidationException::withMessages(['amount' => ['This payment was just recorded. Wait a minute if it really is a second one.']]);
            }

            $oldUntil = $locked->expiration_date?->toDateString();
            $from = $locked->expiration_date?->isFuture() ? $locked->expiration_date->copy() : now();
            $until = $from->copy()->addMonthsNoOverflow($months);

            $locked->skipIdentityCheck = true;
            $locked->forceFill(['is_active' => true, 'expiration_date' => $until->toDateString()])->save();

            $payment = MemberPayment::query()->create([
                'membership_id' => $locked->id,
                'amount' => $amount,
                'months_paid' => $months,
                'from_date' => $from->toDateString(),
                'to_date' => $until->toDateString(),
                'type' => $amount > 0 ? 'commission' : 'free',
                'notes' => trim('Relative fee recorded by admin #'.$adminId.($notes ? ' — '.$notes : '')),
            ]);

            MemberLog::record(
                membershipId: $locked->parent_membership_id,
                adminId: $adminId,
                action: MemberLog::ACTION_FAMILY_UPDATED,
                oldValues: ['family_member_id' => $locked->id, 'expiration_date' => $oldUntil],
                newValues: ['family_member_id' => $locked->id, 'expiration_date' => $until->toDateString(), 'payment_id' => $payment->id, 'plan' => $plan, 'amount' => $amount],
                request: $request,
            );

            return $payment;
        });
    }
}
