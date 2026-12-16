<?php

namespace App\Rules;

use App\Services\Abs\AbsClient;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Log;

/**
 * A warehouse number typed on the store form must be one ABS actually has: a wrong digit would send the courier to
 * another address. An unchanged number is not re-checked, and if ABS cannot be read the save goes through (the form
 * says it could not check) so an ABS outage never blocks editing a store.
 */
class AbsWarehouseExists implements ValidationRule
{
    public function __construct(private readonly ?int $current = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $id = (int) $value;

        if ($id <= 0 || $id === $this->current || ! AbsClient::isConfigured()) {
            return;
        }

        try {
            $known = array_column(app(AbsClient::class)->pickupLocations(), 'id');
        } catch (\Throwable $e) {
            Log::warning('ABS warehouse number could not be checked.', ['abs_location_id' => $id, 'message' => $e->getMessage()]);

            return;
        }

        if (! in_array($id, $known, true)) {
            $fail("ABS has no warehouse number {$id}. Check the number in the ABS portal. / رقم المخزن {$id} مش موجود في ABS، راجعه.");
        }
    }
}
