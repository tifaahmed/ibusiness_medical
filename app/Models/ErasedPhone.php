<?php

namespace App\Models;

use App\Support\PhoneNumbers;
use Illuminate\Database\Eloquent\Model;

/** Keyed hashes of the phones of erased accounts. The number itself cannot be read back from here. */
class ErasedPhone extends Model
{
    protected $fillable = ['phone_hash'];

    public static function remember(?string $phone): void
    {
        if (($hash = self::hash($phone)) !== null) {
            self::query()->firstOrCreate(['phone_hash' => $hash]);
        }
    }

    public static function has(?string $phone): bool
    {
        $hash = self::hash($phone);

        return $hash !== null && self::query()->where('phone_hash', $hash)->exists();
    }

    private static function hash(?string $phone): ?string
    {
        $national = PhoneNumbers::national((string) $phone);

        return $national === null ? null : hash_hmac('sha256', 'erased:'.$national, (string) config('app.key'));
    }
}
