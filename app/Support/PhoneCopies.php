<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Takes an erased account's phone out of every place that keeps a copy of it. ORDERS ARE NOT IN THE LIST (accounting
 * records, owner decision), and neither are the business phones of stores, facilities, couriers and sales.
 *
 * A column that only holds the number is emptied; in free text and JSON the number is replaced by `[erased]`.
 * A new table that stores a member's phone belongs here: `AccountPhoneErasureTest` scans the whole database.
 */
final class PhoneCopies
{
    public const MASK = '[erased]';

    /** A number nobody owns, so a restricted promo code never opens to everyone when its only phone goes. */
    public const NOBODY = '00000000000';

    public const TEXT = [
        'push_notifications' => ['title', 'body', 'url', 'error', 'audience_filters'],
        'push_schedules' => ['title', 'body', 'url', 'audience_filters', 'last_error'],
        'admin_notifications' => ['title', 'body', 'url', 'data'],
        'notifications' => ['data'],
        'sms_messages' => ['body', 'reference', 'error'],
        'contact_messages' => ['name', 'email', 'subject', 'message', 'admin_notes', 'referrer'],
        'contact_message_logs' => ['old_value', 'new_value'],
        'card_deliveries' => ['notes'],
        'card_delivery_notes' => ['body'],
        'member_notes' => ['body'],
        'member_extra_phones' => ['note'],
        'member_extra_cards' => ['note'],
        'member_payments' => ['notes'],
        'membership_trials' => ['note'],
        'memberships' => ['legacy_notes', 'rejection_reason'],
        'member_logs' => ['old_values', 'new_values'],
        'admin_user_logs' => ['user_name', 'user_email', 'old_values', 'new_values'],
        'order_logs' => ['old_values', 'new_values'],
        'order_payment_logs' => ['url', 'request_body', 'response_body', 'error_message'],
        'store_staff_logs' => ['actor_name', 'user_email', 'old_values', 'new_values'],
        'client_error_logs' => ['route', 'message', 'stack', 'extra'],
        'wallet_transactions' => ['note'],
        'wallet_transfers' => ['note'],
        'loyalty_transactions' => ['note'],
        'failed_jobs' => ['payload', 'exception'],
        'page_visits' => ['url', 'referrer'],
        'visitors' => ['first_referrer'],
    ];

    /** Columns that hold the number and nothing else: table => [column, what is left]. */
    private const FIELDS = [
        'sms_messages' => ['phone', ''],
        'contact_messages' => ['phone', null],
        'family_members' => ['phone', null],
        'promo_redemptions' => ['phone', null],
        'promo_logs' => ['phone', null],
    ];

    /** @param  array<int, string|null>  $phones */
    public static function erase(array $phones): void
    {
        foreach (array_unique(array_filter(array_map(self::key(...), $phones))) as $key) {
            self::audiences($key);
            self::promoLists($key);

            foreach (self::FIELDS as $table => [$column, $left]) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where($column, 'like', '%'.$key)->update([$column => $left]);
                }
            }
            foreach (['member_extra_phones', 'trial_claims'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where('phone', 'like', '%'.$key)->delete();
                }
            }
            // The website sends a member's name and e-mail with the number; a row not linked to the account goes too.
            if (Schema::hasTable('visitors')) {
                DB::table('visitors')->where('phone', 'like', '%'.$key)->update(['name' => null, 'phone' => null, 'email' => null]);
            }
            foreach (self::TEXT as $table => $columns) {
                if (Schema::hasTable($table)) {
                    self::text($table, array_values(array_intersect($columns, Schema::getColumnListing($table))), $key);
                }
            }
        }
    }

    /** The ten digits every spelling of an Egyptian mobile ends with (010…, +2010…, 002010…). */
    public static function key(?string $phone): ?string
    {
        $digits = (string) preg_replace('/\D/', '', (string) $phone);

        return strlen($digits) >= 10 ? substr($digits, -10) : null;
    }

    private static function pattern(string $key): string
    {
        return '/(?<![0-9])(?:(?:\+|00)?20|0)?'.$key.'(?![0-9])/';
    }

    /** «Send to these members» lists: the number leaves the list, and a schedule with nobody left is switched off. */
    private static function audiences(string $key): void
    {
        foreach (['push_notifications', 'push_schedules'] as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            foreach (DB::table($table)->where('audience_phone', 'like', '%'.$key.'%')->get(['id', 'audience_phone']) as $row) {
                $left = array_filter(
                    preg_split('/[\s,;،]+/u', (string) $row->audience_phone, -1, PREG_SPLIT_NO_EMPTY) ?: [],
                    fn (string $phone) => self::key($phone) !== $key,
                );
                $update = ['audience_phone' => $left === [] ? null : implode(',', $left)];
                if ($left === [] && $table === 'push_schedules') {
                    $update['is_active'] = false;
                }
                DB::table($table)->where('id', $row->id)->update($update);
            }
        }
    }

    private static function promoLists(string $key): void
    {
        if (! Schema::hasTable('promo_codes')) {
            return;
        }
        foreach (DB::table('promo_codes')->where('allowed_phones', 'like', '%'.$key.'%')->get(['id', 'allowed_phones']) as $row) {
            $phones = array_map(
                fn ($phone) => self::key((string) $phone) === $key ? self::NOBODY : $phone,
                (array) json_decode((string) $row->allowed_phones, true),
            );
            DB::table('promo_codes')->where('id', $row->id)->update(['allowed_phones' => json_encode(array_values($phones))]);
        }
    }

    /** @param  list<string>  $columns */
    private static function text(string $table, array $columns, string $key): void
    {
        if ($columns === []) {
            return;
        }

        $rows = DB::table($table)->select(['id', ...$columns])->where(function ($query) use ($columns, $key) {
            foreach ($columns as $column) {
                $query->orWhere($column, 'like', '%'.$key.'%');
            }
        })->get();

        foreach ($rows as $row) {
            $update = [];
            foreach ($columns as $column) {
                if (is_string($row->$column) && ($clean = self::clean($row->$column, $key)) !== $row->$column) {
                    $update[$column] = $clean;
                }
            }
            if ($update !== []) {
                DB::table($table)->where('id', $row->id)->update($update);
            }
        }
    }

    private static function clean(string $value, string $key): string
    {
        $json = json_decode($value, true);

        // JSON is rewritten value by value: a number written as a number would otherwise break the document.
        if (is_array($json)) {
            $changed = false;
            array_walk_recursive($json, function (&$item) use ($key, &$changed) {
                if (is_string($item) || is_int($item)) {
                    $clean = preg_replace(self::pattern($key), self::MASK, (string) $item);
                    if ($clean !== (string) $item) {
                        $item = $clean;
                        $changed = true;
                    }
                }
            });

            return $changed ? (string) json_encode($json, JSON_UNESCAPED_UNICODE) : $value;
        }

        return preg_replace(self::pattern($key), self::MASK, $value) ?? $value;
    }
}
