<?php

namespace App\Support\Promo;

use App\Support\PromoCodes;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A code that cannot be used on what is being bought. The whole purchase is refused (never silently charged at full price);
 * the client shows why and the buyer fixes or removes the code. Thrown inside the order's transaction, so nothing is kept.
 */
final class PromoRejected extends RuntimeException
{
    public function __construct(public readonly PromoResult $result, public readonly ?PromoBasket $basket = null)
    {
        parent::__construct(PromoCodes::message($result->reason ?? 'not_found', $result->context));
    }

    public function render(): JsonResponse
    {
        // The refusal is logged here, after the transaction that threw has rolled back.
        if ($this->basket !== null) {
            PromoCodes::logRefusal($this->result, $this->basket);
        }

        return response()->json([
            'reason' => 'promo_'.$this->result->reason,
            'promo' => PromoCodes::payload($this->result),
            'message' => $this->getMessage(),
            'errors' => ['promo_code' => [$this->getMessage()]],
        ], 422);
    }

    /** Written to the log by `PromoCodes::refuse()` already; nothing to report. */
    public function report(): bool
    {
        return true;
    }
}
