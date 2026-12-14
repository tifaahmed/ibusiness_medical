<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Append-only history of a store's team changes (linked / updated / unlinked). */
class StoreStaffLog extends Model
{
    protected $fillable = ['store_id', 'user_id', 'user_email', 'actor_id', 'actor_name', 'action', 'old_values', 'new_values', 'ip_address'];

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }

    /** A failed log write must never cost the admin the action. */
    public static function record(int $storeId, User $member, string $action, ?array $old, ?array $new, Request $request): void
    {
        try {
            static::create([
                'store_id' => $storeId,
                'user_id' => $member->id,
                'user_email' => $member->email,
                'actor_id' => $request->user()?->id,
                'actor_name' => $request->user()?->name,
                'action' => $action,
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => $request->ip(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('store_staff_log.failed', ['store_id' => $storeId, 'message' => $e->getMessage()]);
        }
    }
}
