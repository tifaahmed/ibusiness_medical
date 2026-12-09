<?php

namespace App\Http\Controllers\Admin\MembershipCard\Actions\Store;

use App\Models\MembershipCard;
use App\Support\BatchNumbers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StoreMembershipCardAction
{
    /**
     * Create one membership_card_patches row that reserves N numbers. It creates NO users or memberships.
     *
     * @return array{card: MembershipCard, memberships: array<int, array{id:int, membership_number:string, slug:string}>}
     */
    public function execute(array $validated, ?int $createdBy): array
    {
        return DB::transaction(function () use ($validated, $createdBy) {
            $quantity = (int) $validated['quantity'];
            $prefix = (string) ($validated['prefix'] ?? '');
            $random = ! empty($validated['random']);

            // No users, no memberships: the batch only reserves the numbers. A membership that later takes one of
            // them is filed under the batch ({@see \App\Support\BatchNumbers::linkMembership()}).
            $skipped = [];
            $numberList = null;
            if ($random) {
                // The numbers the admin saw in the preview. Every batch row is locked first so two batches made at the same moment
                // cannot draw the same number; any number that is held / reserved / repeated NOW is swapped for a fresh free one,
                // so a random batch always ends up with `quantity` numbers that nobody else holds.
                $batches = MembershipCard::query()->lockForUpdate()->get(['id', 'batch_name', 'prefix', 'start_number', 'quantity', 'membership_ids', 'skipped_numbers', 'number_list']);
                $wanted = array_values(array_unique(array_map('strval', $validated['numbers'])));
                $taken = array_flip(BatchNumbers::heldAmong($wanted, $batches));
                $stored = array_values(array_filter($wanted, fn ($n) => ! isset($taken[$n])));
                $swapped = count($wanted) - count($stored);
                $guard = 0;
                while (count($stored) < $quantity && $guard++ < 20) {
                    $have = array_flip($stored);
                    foreach (BatchNumbers::randomNumbers($prefix, ($quantity - count($stored)) + 10, $batches) as $n) {
                        if (count($stored) >= $quantity) {
                            break;
                        }
                        if (! isset($have[$n])) {
                            $stored[] = $n;
                            $have[$n] = true;
                        }
                    }
                }
                if (count($stored) < $quantity) {
                    throw new \RuntimeException('Could not find enough free random numbers.');
                }
                if ($swapped > 0) {
                    Log::warning('Random batch numbers were taken meanwhile and were replaced', ['replaced' => $swapped, 'prefix' => $prefix, 'quantity' => $quantity]);
                }
                $digits = array_map(fn ($n) => (int) substr($n, strlen($prefix)), $stored);
                sort($digits);
                $numberList = $digits;
                $start = $digits[0];
                $stored = array_map(fn ($d) => $prefix.$d, $digits);
            } elseif (! empty($validated['skip_taken'])) {
                $start = (int) $validated['start_number'];
                $plan = \App\Support\BatchNumbers::plan($prefix, $start, $quantity, true);
                if (count($plan['numbers']) < $quantity) {
                    throw new \RuntimeException('Not enough free numbers after skipping the taken ones.');
                }
                $stored = $plan['numbers'];
                $skipped = $plan['skipped'];
            } else {
                $start = (int) $validated['start_number'];
                $stored = [];
                for ($i = 0; $i < $quantity; $i++) {
                    $stored[] = $prefix.(string) ($start + $i);
                }
            }

            $generated = array_map(fn ($number) => [
                'id' => null,
                'membership_number' => $number,
                'slug' => trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($number)), '-'),
            ], $stored);

            $displayPrefix = (string) ($validated['display_prefix'] ?? '');
            $displayGroups = trim((string) ($validated['display_groups'] ?? ''));
            $card = MembershipCard::create([
                'batch_name' => $validated['batch_name'] ?? null,
                'prefix' => $prefix !== '' ? $prefix : null,
                'display_prefix' => $displayPrefix !== '' ? $displayPrefix : null,
                'display_groups' => $displayGroups !== '' ? $displayGroups : null,
                'layout_overrides' => $validated['layout_overrides'] ?? null,
                'per_page' => in_array((int) ($validated['per_page'] ?? 0), [8, 10], true) ? (int) $validated['per_page'] : null,
                'quantity' => $quantity,
                'start_number' => $start,
                'membership_ids' => [],
                'skipped_numbers' => $skipped ?: null,
                'number_list' => $numberList,
                'created_by' => $createdBy,
                'partner_id' => $validated['partner_id'] ?? null,
                'card_template_id' => $validated['card_template_id'] ?? null,
            ]);

            return [
                'card' => $card,
                'memberships' => $generated,
            ];
        });
    }
}
