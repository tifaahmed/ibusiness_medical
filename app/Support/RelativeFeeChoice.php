<?php

namespace App\Support;

use App\Models\Membership;

/**
 * Staff's choice for ONE relative (owner decision 2026-11-29): free, paid, or not chosen; for a paid one the plan and
 * their own monthly / yearly price (blank = the settings' price). Read by `CreateRelative` / `UpdateRelative`.
 */
final class RelativeFeeChoice
{
    /** @return array<string, string> */
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'fee_type' => 'nullable|in:'.Membership::FEE_FREE.','.Membership::FEE_PAID,
            $prefix.'fee_plan' => 'nullable|in:'.RelativeFee::PLAN_MONTH.','.RelativeFee::PLAN_YEAR,
            $prefix.'monthly_price' => 'nullable|numeric|min:1|max:100000',
            $prefix.'year_price' => 'nullable|numeric|min:1|max:100000',
            $prefix.'expiration_date' => 'nullable|date',
        ];
    }

    /**
     * The membership columns to write. No `fee_type` key = nothing changes; a free or unchosen relative keeps no plan or price.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function attributes(array $data): array
    {
        if (! array_key_exists('fee_type', $data)) {
            return [];
        }

        $type = $data['fee_type'] ?: null;
        $paid = $type === Membership::FEE_PAID;
        $price = fn (string $key) => $paid && isset($data[$key]) && $data[$key] !== '' ? round((float) $data[$key], 2) : null;

        return [
            'relative_fee_type' => $type,
            'relative_fee_plan' => $paid ? (($data['fee_plan'] ?? null) ?: RelativeFee::PLAN_YEAR) : null,
            'relative_monthly_price' => $price('monthly_price'),
            'relative_year_price' => $price('year_price'),
        ];
    }
}
