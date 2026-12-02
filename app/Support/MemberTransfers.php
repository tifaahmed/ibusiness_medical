<?php

namespace App\Support;

use App\Models\LoyaltyTransaction;
use App\Models\Membership;
use App\Models\Setting;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\WalletTransfer;
use App\Services\Otp\MemberOtp;
use Illuminate\Support\Facades\DB;

/**
 * Members sending loyalty points or wallet money to each other. BOTH sides agree: the sender asks, the recipient accepts (or
 * declines), the sender may cancel while it waits, and it expires. Nothing moves before the acceptance; at that moment, in ONE
 * database transaction with both members locked in a fixed order, the sender must still have enough, and two rows are written
 * (a debit and a credit that share `transfer-out:<id>` / `transfer-in:<id>`), so a repeated tap books once.
 *
 *   loyalty_transfers_points_enabled / loyalty_transfers_wallet_enabled   one INDEPENDENT admin switch per kind (default OFF).
 *   The old `loyalty_transfers_enabled` is kept as a row but no longer read.
 *
 * The recipient is found by phone or by card number; a client never picks a user id.
 */
final class MemberTransfers
{
    public const ENABLED = 'loyalty_transfers_enabled';

    /** How long a request waits for an answer. */
    public const EXPIRES_HOURS = 48;

    /** The most open requests one sender may have. */
    public const MAX_OPEN = 5;

    public const POINTS_ENABLED = 'loyalty_transfers_points_enabled';
    public const WALLET_ENABLED = 'loyalty_transfers_wallet_enabled';

    /** The admin setting (default OFF = anyone): POINTS may be shared only inside the same family card. Wallet money is not affected. */
    public const POINTS_FAMILY_ONLY = 'loyalty_transfers_points_family_only';

    public static function pointsFamilyOnly(): bool
    {
        return (bool) SiteSettings::get(self::POINTS_FAMILY_ONLY, false);
    }

    /**
     * Whether two members sit on the same family card: one is the primary and the other their relative, or both are
     * relatives of one primary. A relative still waiting or rejected does not count.
     */
    public static function sameFamily(int $a, int $b): bool
    {
        $cards = fn (int $userId) => Membership::query()->where('user_id', $userId)->get(['id', 'member_type', 'parent_membership_id', 'approval_status'])
            ->filter(fn (Membership $m) => ! $m->isRelative() || in_array($m->getRawOriginal('approval_status'), [null, \App\Enums\FamilyMember\ApprovalStatusEnum::APPROVED->value], true))
            ->map(fn (Membership $m) => $m->isRelative() ? (int) $m->parent_membership_id : (int) $m->id)->filter()->all();

        return array_intersect($cards($a), $cards($b)) !== [];
    }

    /** May these two move this kind between them? */
    private static function allowedBetween(string $kind, int $from, int $to): bool
    {
        return $kind !== WalletTransfer::KIND_POINTS || ! self::pointsFamilyOnly() || self::sameFamily($from, $to);
    }

    /** The admin setting: the share (0-100, default 50) of a transfer kept as a transfer fee, for points and wallet money alike. */
    public const FEE_PERCENT = 'loyalty_transfers_fee_percent';

    public const DEFAULT_FEE_PERCENT = 50;

    public static function feePercent(): float
    {
        return min(100.0, max(0.0, (float) SiteSettings::get(self::FEE_PERCENT, self::DEFAULT_FEE_PERCENT)));
    }

    /**
     * What a transfer of `$amount` costs and what arrives. The sender is debited the whole `amount`; the recipient is credited `net`;
     * the difference is the fee. Points are whole (the recipient's share is rounded DOWN, so the fee never rounds away); wallet pounds have pennies.
     *
     * @return array{fee: float, net: float, percent: float}
     */
    public static function split(string $kind, float $amount): array
    {
        $percent = self::feePercent();
        $net = $kind === WalletTransfer::KIND_POINTS ? floor($amount * (100 - $percent) / 100) : round($amount * (100 - $percent) / 100, 2);

        return ['fee' => round($amount - $net, 2), 'net' => (float) $net, 'percent' => $percent];
    }

    /** Is ANY kind open? (Old clients read this as "transfers exist"; each kind is judged by kindEnabled.) */
    public static function enabled(): bool
    {
        return self::kindEnabled(WalletTransfer::KIND_POINTS) || self::kindEnabled(WalletTransfer::KIND_WALLET);
    }

    /** Is this kind (`points` | `wallet`) open for NEW requests? Only its own switch decides (default OFF). */
    public static function kindEnabled(string $kind): bool
    {
        return (bool) SiteSettings::get($kind === WalletTransfer::KIND_POINTS ? self::POINTS_ENABLED : self::WALLET_ENABLED, false);
    }

    /** The member behind a phone number or a card number, or null. A member never finds themself. */
    public static function find(?string $phone, ?string $card, int $exceptUserId): ?User
    {
        $user = null;

        if (filled($card)) {
            $user = Membership::query()->where('membership_number', trim((string) $card))->first()?->user;
        } elseif (filled($phone)) {
            $user = app(MemberOtp::class)->findMember((string) $phone);
        }

        return $user !== null && $user->id !== $exceptUserId ? $user : null;
    }

    /** A name that lets the sender check it is the right person without exposing them: first name and the last two digits of the phone. */
    public static function masked(User $user): string
    {
        $first = explode(' ', trim((string) $user->name))[0] ?: '—';
        $phone = preg_replace('/\D/', '', (string) $user->phone);

        return $first.($phone !== '' ? ' ••'.substr($phone, -2) : '');
    }

    /** What the sender has of this kind: points (whole) or wallet pounds. */
    public static function balance(int $userId, string $kind): float
    {
        return $kind === WalletTransfer::KIND_POINTS ? (float) LoyaltyTransaction::balanceOf($userId) : WalletTransaction::balanceOf($userId);
    }

    /**
     * @return array{ok: bool, reason: ?string, transfer?: WalletTransfer, duplicate?: bool}
     *         reason: disabled | kind_disabled | not_found | family_only | not_enough | too_many_open | bad_amount
     */
    public static function request(User $from, ?string $phone, ?string $card, string $kind, float $amount, string $clientId, ?string $note): array
    {
        if (! self::enabled()) {
            return ['ok' => false, 'reason' => 'disabled'];
        }

        if (! self::kindEnabled($kind)) {
            return ['ok' => false, 'reason' => 'kind_disabled'];
        }

        $to = self::find($phone, $card, $from->id);
        if ($to === null) {
            return ['ok' => false, 'reason' => 'not_found'];
        }

        if (! self::allowedBetween($kind, $from->id, $to->id)) {
            return ['ok' => false, 'reason' => 'family_only'];
        }

        $amount = $kind === WalletTransfer::KIND_POINTS ? floor($amount) : round($amount, 2);
        if ($amount < 1 || self::split($kind, $amount)['net'] <= 0) {
            return ['ok' => false, 'reason' => 'bad_amount'];
        }

        $existing = WalletTransfer::query()->where('from_user_id', $from->id)->where('client_id', $clientId)->first();
        if ($existing !== null) {
            return ['ok' => true, 'reason' => null, 'transfer' => $existing, 'duplicate' => true];
        }

        if (self::balance($from->id, $kind) < $amount) {
            return ['ok' => false, 'reason' => 'not_enough'];
        }

        $open = WalletTransfer::query()->where('from_user_id', $from->id)->where('status', WalletTransfer::PENDING)->where('expires_at', '>', now())->count();
        if ($open >= self::MAX_OPEN) {
            return ['ok' => false, 'reason' => 'too_many_open'];
        }

        $transfer = WalletTransfer::query()->create([
            'from_user_id' => $from->id, 'to_user_id' => $to->id, 'kind' => $kind, 'amount' => $amount, 'fee' => self::split($kind, $amount)['fee'], 'status' => WalletTransfer::PENDING,
            'client_id' => $clientId, 'note' => $note, 'expires_at' => now()->addHours(self::EXPIRES_HOURS),
        ]);

        // Owner decision 2026-11-23: no waiting for the recipient — the transfer is settled in the same call (the money moves now).
        // The request row is still written first so the client id keeps a repeat from booking twice.
        $done = self::accept($to, $transfer->id);
        if (! $done['ok']) {
            $transfer->forceFill(['status' => WalletTransfer::CANCELLED, 'responded_at' => now()])->save();

            return ['ok' => false, 'reason' => $done['reason'] ?? 'not_enough'];
        }

        return ['ok' => true, 'reason' => null, 'transfer' => $done['transfer']->refresh(), 'duplicate' => false];
    }

    /**
     * The recipient says yes: the money moves now.
     *
     * @return array{ok: bool, reason: ?string, transfer?: WalletTransfer}  reason: not_found | not_open | not_enough
     */
    public static function accept(User $recipient, int $transferId): array
    {
        $result = DB::transaction(function () use ($recipient, $transferId) {
            $transfer = WalletTransfer::query()->where('id', $transferId)->where('to_user_id', $recipient->id)->lockForUpdate()->first();
            if ($transfer === null) {
                return ['ok' => false, 'reason' => 'not_found'];
            }

            if ($transfer->status !== WalletTransfer::PENDING) {
                return ['ok' => false, 'reason' => 'not_open', 'transfer' => $transfer];
            }

            if (! $transfer->expires_at->isFuture()) {
                $transfer->forceFill(['status' => WalletTransfer::EXPIRED, 'responded_at' => now()])->save();

                return ['ok' => false, 'reason' => 'not_open', 'transfer' => $transfer];
            }

            // A request that waited from before the rule was switched on obeys it too.
            if (! self::allowedBetween($transfer->kind, $transfer->from_user_id, $transfer->to_user_id)) {
                return ['ok' => false, 'reason' => 'family_only', 'transfer' => $transfer];
            }

            // Both members are locked in id order, so two transfers crossing each other cannot deadlock.
            User::query()->whereIn('id', [$transfer->from_user_id, $transfer->to_user_id])->orderBy('id')->lockForUpdate()->get();

            $amount = (float) $transfer->amount;
            if (self::balance($transfer->from_user_id, $transfer->kind) < $amount) {
                return ['ok' => false, 'reason' => 'not_enough', 'transfer' => $transfer];
            }

            // The sender gives the whole amount; the recipient gets it minus the fee fixed when the request was made.
            $fee = (float) $transfer->fee;
            $net = round($amount - $fee, 2);
            $feeNote = $fee > 0 ? " (fee {$fee})" : '';

            if ($transfer->kind === WalletTransfer::KIND_POINTS) {
                LoyaltyTransaction::query()->create(['user_id' => $transfer->from_user_id, 'source' => LoyaltyTransaction::SOURCE_TRANSFER, 'client_id' => 'transfer-out:'.$transfer->id, 'points' => -(int) $amount, 'note' => 'transfer to #'.$transfer->to_user_id.$feeNote]);
                LoyaltyTransaction::query()->create(['user_id' => $transfer->to_user_id, 'source' => LoyaltyTransaction::SOURCE_TRANSFER, 'client_id' => 'transfer-in:'.$transfer->id, 'points' => (int) $net, 'note' => 'transfer from #'.$transfer->from_user_id.$feeNote]);
            } else {
                WalletTransaction::query()->create(['user_id' => $transfer->from_user_id, 'source' => WalletTransaction::SOURCE_TRANSFER, 'client_id' => 'transfer-out:'.$transfer->id, 'amount' => -$amount, 'note' => 'transfer to #'.$transfer->to_user_id.$feeNote]);
                WalletTransaction::query()->create(['user_id' => $transfer->to_user_id, 'source' => WalletTransaction::SOURCE_TRANSFER, 'client_id' => 'transfer-in:'.$transfer->id, 'amount' => $net, 'note' => 'transfer from #'.$transfer->from_user_id.$feeNote]);
            }

            $transfer->forceFill(['status' => WalletTransfer::ACCEPTED, 'responded_at' => now()])->save();

            return ['ok' => true, 'reason' => null, 'transfer' => $transfer];
        });

        if ($result['ok']) {
            $moved = $result['transfer'];
            defer(fn () => self::notifyRecipient($moved));
        }

        return $result;
    }

    /**
     * Tells the recipient on their phone (a push to every device linked to them) that points / wallet money arrived. Best effort: it runs
     * after the money has moved and can never fail or undo the transfer. The app also shows a pop-up the moment it sees the transfer.
     */
    private static function notifyRecipient(WalletTransfer $transfer): void
    {
        try {
            $fcm = app(\App\Services\Push\FcmClient::class);
            if (! $fcm->isConfigured()) {
                return;
            }

            $devices = \App\Models\DevicePushToken::query()->where('user_id', $transfer->to_user_id)->get(['token', 'locale']);
            if ($devices->isEmpty()) {
                return;
            }

            $net = round((float) $transfer->amount - (float) $transfer->fee, 2);
            $from = explode(' ', trim((string) User::query()->whereKey($transfer->from_user_id)->value('name')))[0] ?: '';
            $points = $transfer->kind === WalletTransfer::KIND_POINTS;
            $number = $points ? (string) (int) $net : rtrim(rtrim(number_format($net, 2, '.', ''), '0'), '.');

            foreach ($devices->groupBy(fn ($d) => str_starts_with((string) $d->locale, 'en') ? 'en' : 'ar') as $lang => $group) {
                $title = $lang === 'en' ? ($points ? '🎁 Points just arrived' : '🎁 Money just arrived in your wallet') : ($points ? '🎁 وصلتك نقاط' : '🎁 وصلك رصيد في محفظتك');
                $unit = $lang === 'en' ? ($points ? 'points' : 'EGP') : ($points ? 'نقطة' : 'جنيه');
                $body = $lang === 'en'
                    ? trim("{$from} sent you {$number} {$unit}. Tap to see your balance.")
                    : trim("{$from} بعتلك {$number} {$unit}. دوس تشوف رصيدك.");

                $fcm->sendMany($group->pluck('token')->all(), $title, $body, ['url' => '/account/share']);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Transfer notification could not be sent.', ['transfer_id' => $transfer->id, 'message' => $e->getMessage()]);
        }
    }

    /** Closes a waiting request without moving anything: the recipient declines, or the sender cancels. */
    public static function close(User $actor, int $transferId, string $as): bool
    {
        $column = $as === WalletTransfer::DECLINED ? 'to_user_id' : 'from_user_id';
        $transfer = WalletTransfer::query()->where('id', $transferId)->where($column, $actor->id)->where('status', WalletTransfer::PENDING)->first();

        if ($transfer === null) {
            return false;
        }

        $transfer->forceFill(['status' => $as, 'responded_at' => now()])->save();

        return true;
    }

    /** @return array<int, array{slug: string, name: array<string, string>, value: string, value_type: string}> */
    public static function seedRows(): array
    {
        return [
            ['slug' => self::ENABLED, 'name' => ['en' => 'Let members send points / wallet money to each other (with the recipient accepting)', 'ar' => 'السماح للأعضاء بتحويل النقاط / رصيد المحفظة لبعضهم (بموافقة المستلم)'], 'value' => '0', 'value_type' => Setting::TYPE_BOOLEAN],
            ['slug' => self::FEE_PERCENT, 'name' => ['en' => 'Member transfers: transfer fee, % of the amount kept (sender gives all, recipient gets the rest; points and wallet)', 'ar' => 'ضريبة التحويل بين الأعضاء: نسبة % من المبلغ تتخصم (المرسل بيدفع المبلغ كله والمستلم بياخد الباقي، للنقاط والمحفظة)'], 'value' => (string) self::DEFAULT_FEE_PERCENT, 'value_type' => Setting::TYPE_NUMBER],
            ['slug' => self::POINTS_ENABLED, 'name' => ['en' => 'Member transfers: allow sending POINTS (needs the main transfer switch)', 'ar' => 'تحويل النقاط بين الأعضاء (لازم مفتاح التحويل الرئيسي يكون شغال)'], 'value' => '1', 'value_type' => Setting::TYPE_BOOLEAN],
            ['slug' => self::WALLET_ENABLED, 'name' => ['en' => 'Member transfers: allow sending WALLET money (needs the main transfer switch)', 'ar' => 'تحويل رصيد المحفظة بين الأعضاء (لازم مفتاح التحويل الرئيسي يكون شغال)'], 'value' => '1', 'value_type' => Setting::TYPE_BOOLEAN],
        ];
    }
}
