<?php

namespace App\Services\Loyalty;

use App\Models\LoyaltyTransaction;
use App\Models\User;
use App\Support\PhoneNumbers;
use Illuminate\Support\Facades\DB;

/**
 * The quiz ranking: everyone who has played, ordered by the loyalty balance they hold NOW (the SUM of their ledger), so a
 * member who spends points drops down by themselves. Names are shown as first name + the first letter of the last one.
 * Players with the same balance share a rank (1, 2, 2, 4...). Computed here only; the apps just draw it.
 */
class QuizLeaderboard
{
    public const LIMIT = 100;

    /** @return list<array{rank: int, name: string, points: int, me: bool}> */
    public function top(?int $meId = null): array
    {
        $rows = $this->balances()->orderByDesc('points')->orderBy('user_id')->limit(self::LIMIT)->get();
        $out = [];
        $rank = 0;
        $last = null;

        foreach ($rows as $i => $row) {
            $points = (int) $row->points;

            if ($points !== $last) {
                $rank = $i + 1;
                $last = $points;
            }

            $out[] = ['rank' => $rank, 'name' => self::display((string) $row->name), 'points' => $points, 'me' => $meId !== null && (int) $row->user_id === $meId];
        }

        return $out;
    }

    /** @return array{rank: int|null, points: int, players: int}|null null when the member has never played */
    public function mine(User $member): ?array
    {
        $played = LoyaltyTransaction::query()->where('user_id', $member->id)->where('source', LoyaltyTransaction::SOURCE_QUIZ)->exists();

        if (! $played) {
            return null;
        }

        $points = (int) LoyaltyTransaction::query()->where('user_id', $member->id)->sum('points');
        $above = DB::query()->fromSub($this->balances(), 'b')->where('points', '>', $points)->count();

        return ['rank' => $points > 0 ? $above + 1 : null, 'points' => $points, 'players' => $this->balances()->get()->where('points', '>', 0)->count()];
    }

    /**
     * «Your rank among friends»: the players among the phone numbers the app sent, plus the caller, ranked by the balance
     * they hold now. Each friend comes back with the number AS SENT (so the app can show the name on the phone). Nothing
     * is stored.
     *
     * @param  list<string>  $phones
     * @return list<array{rank: int, phone: string|null, name: string, points: int, me: bool}>
     */
    public function friends(User $member, array $phones): array
    {
        /* Every way one number may be stored → the text the app sent. */
        $sent = [];
        foreach ($phones as $phone) {
            $national = PhoneNumbers::national((string) $phone);
            if ($national === null) {
                continue;
            }
            $bare = ltrim($national, '0');
            foreach (['0'.$bare, $bare, '20'.$bare] as $variant) {
                $sent[$variant] ??= (string) $phone;
            }
        }

        $matched = [];
        foreach (array_chunk(array_map('strval', array_keys($sent)), 1000) as $chunk) {
            $rows = User::query()->toBase()->whereNull('deleted_at')
                ->whereIn(DB::raw(User::phoneDigitsSql()), $chunk)
                ->selectRaw('id, '.User::phoneDigitsSql().' as digits')->get();
            foreach ($rows as $row) {
                if ((int) $row->id !== $member->id) {
                    $matched[(int) $row->id] = $sent[(string) $row->digits] ?? null;
                }
            }
        }

        return $this->rank($member, $matched);
    }

    /**
     * Same ranking, but the app sends only SHA-256 hashes (lower-case hex) of E.164 numbers ("+201012345678"), never the numbers.
     * Each friend comes back with the hash AS SENT. The hashes are compared in memory and never stored or logged.
     *
     * @param  list<string>  $hashes
     * @return list<array{rank: int, phone: string|null, name: string, points: int, me: bool}>
     */
    public function friendsByHash(User $member, array $hashes): array
    {
        $wanted = array_fill_keys(array_map('strtolower', $hashes), true);
        $matched = [];
        User::query()->toBase()->whereNull('deleted_at')->whereNotNull('phone')->where('id', '!=', $member->id)
            ->select(['id', 'phone'])->orderBy('id')->chunkById(2000, function ($rows) use (&$matched, $wanted) {
                foreach ($rows as $row) {
                    $e164 = self::e164((string) $row->phone);
                    if ($e164 !== null && isset($wanted[hash('sha256', $e164)])) {
                        $matched[(int) $row->id] = hash('sha256', $e164);
                    }
                }
            });

        return $this->rank($member, $matched);
    }

    /** A stored number as E.164: a local Egyptian 0-number gets +20, a number that already carries its country code keeps it. */
    public static function e164(string $stored): ?string
    {
        $digits = preg_replace('/\D+/', '', PhoneNumbers::foldDigits($stored)) ?? '';
        $digits = preg_replace('/^00/', '', $digits) ?? '';
        if ($digits === '') {
            return null;
        }
        if ($digits[0] === '0') {
            $digits = '20'.ltrim($digits, '0');
        }

        return strlen($digits) >= 8 && strlen($digits) <= 15 ? '+'.$digits : null;
    }

    /**
     * @param  array<int, string|null>  $matched  user id → what to hand back as `phone`
     * @return list<array{rank: int, phone: string|null, name: string, points: int, me: bool}>
     */
    private function rank(User $member, array $matched): array
    {
        $ids = [...array_keys($matched), $member->id];
        $players = LoyaltyTransaction::query()->where('source', LoyaltyTransaction::SOURCE_QUIZ)->whereIn('user_id', $ids)->select('user_id')->distinct();
        $rows = LoyaltyTransaction::query()
            ->join('users', 'users.id', '=', 'loyalty_transactions.user_id')
            // The caller is always on their own list, played or not.
            ->where(fn ($q) => $q->whereIn('loyalty_transactions.user_id', $players)->orWhere('loyalty_transactions.user_id', $member->id))
            ->groupBy('loyalty_transactions.user_id', 'users.name')
            ->selectRaw('loyalty_transactions.user_id as user_id, users.name as name, SUM(loyalty_transactions.points) as points')
            ->get()->keyBy('user_id');

        $all = $rows->map(fn ($r) => ['id' => (int) $r->user_id, 'name' => (string) $r->name, 'points' => (int) $r->points])->values();
        if (! $rows->has($member->id)) {
            $all->push(['id' => $member->id, 'name' => (string) $member->name, 'points' => 0]);
        }

        $out = [];
        $rank = 0;
        $last = null;
        foreach ($all->sortBy([['points', 'desc'], ['id', 'asc']])->values() as $i => $row) {
            if ($row['points'] !== $last) {
                $rank = $i + 1;
                $last = $row['points'];
            }
            $me = $row['id'] === $member->id;
            $out[] = ['rank' => $rank, 'phone' => $me ? null : $matched[$row['id']], 'name' => self::display($row['name']), 'points' => $row['points'], 'me' => $me];
        }

        return $out;
    }

    /** One row per player: user_id, name, current balance. Only users who played the quiz at least once. */
    private function balances()
    {
        $players = LoyaltyTransaction::query()->where('source', LoyaltyTransaction::SOURCE_QUIZ)->select('user_id')->distinct();

        return LoyaltyTransaction::query()
            ->join('users', 'users.id', '=', 'loyalty_transactions.user_id')
            ->whereIn('loyalty_transactions.user_id', $players)
            ->groupBy('loyalty_transactions.user_id', 'users.name')
            ->havingRaw('SUM(loyalty_transactions.points) > 0')
            ->selectRaw('loyalty_transactions.user_id as user_id, users.name as name, SUM(loyalty_transactions.points) as points');
    }

    /** «محمد أحمد علي» → «محمد ع.» */
    public static function display(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (count($parts) === 0) {
            return '—';
        }

        return count($parts) === 1 ? $parts[0] : $parts[0].' '.mb_substr(end($parts), 0, 1).'.';
    }
}
