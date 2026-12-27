<?php

namespace App\Models;

use App\Support\PhoneNumbers;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * What is kept of an erased account's phone: a keyed hash (HMAC) and the day, for a limited time, so that one phone still
 * gets one free trial. The number cannot be read back. A database without the table (not migrated yet) never stops a
 * trial or a deletion: it is logged and treated as «nothing remembered».
 */
class ErasedPhone extends Model
{
    public $timestamps = false;

    protected $fillable = ['phone_hash', 'erased_on'];

    public static function remember(?string $phone): void
    {
        if (($hash = self::hash($phone)) !== null && self::ready()) {
            self::query()->updateOrCreate(['phone_hash' => $hash], ['erased_on' => now()->toDateString()]);
        }
    }

    public static function has(?string $phone): bool
    {
        $hash = self::hash($phone);

        return $hash !== null && self::ready()
            && self::query()->where('phone_hash', $hash)->whereDate('erased_on', '>', self::cutOff())->exists();
    }

    /** Rows past the retention period. Returns how many were removed. */
    public static function prune(): int
    {
        return self::ready() ? self::query()->whereDate('erased_on', '<=', self::cutOff())->delete() : 0;
    }

    private static function cutOff(): string
    {
        return now()->subMonths(max(1, (int) config('privacy.erased_phone_months')))->toDateString();
    }

    private static function ready(): bool
    {
        if (Schema::hasTable('erased_phones')) {
            return true;
        }

        Log::error('The erased_phones table is missing: run the pending migration. The one-trial-per-erased-phone rule is off until then.');

        return false;
    }

    private static function hash(?string $phone): ?string
    {
        $national = PhoneNumbers::national((string) $phone);
        $key = (string) config('privacy.erased_phone_key');

        if ($national !== null && $key === '') {
            Log::error('ERASED_PHONE_KEY is not set: the one-trial-per-erased-phone rule is off until it is.');

            return null;
        }

        return $national === null ? null : hash_hmac('sha256', 'erased:'.$national, $key);
    }
}
