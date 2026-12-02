<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Append-only: every time a code was tried (accepted or refused), reserved, used, given back, or changed by an admin. */
class PromoLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['promo_code_id', 'code', 'action', 'reason', 'context', 'user_id', 'phone', 'admin_id', 'channel', 'ip_address', 'details'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    /** Writes a line; a log that cannot be written never breaks a payment. */
    public static function record(array $attributes): void
    {
        try {
            self::query()->create($attributes);
        } catch (Throwable $exception) {
            Log::error('Promo code log could not be written.', ['action' => $attributes['action'] ?? null, 'code' => $attributes['code'] ?? null, 'message' => $exception->getMessage()]);
        }
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
