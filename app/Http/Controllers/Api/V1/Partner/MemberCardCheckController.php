<?php

namespace App\Http\Controllers\Api\V1\Partner;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * "Is this card number good for the member price?" for a storefront checkout (iCafe).
 * Same lookup the order itself uses (`Membership::cardFor` + `isCurrent`), so the answer
 * can never disagree with the price. Answers yes/no and the expiry date only: no holder
 * name, phone or any other detail, so the endpoint cannot be used to read people's data.
 */
class MemberCardCheckController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['membership_number' => ['required', 'string', 'max:64']]);

        $card = Membership::cardFor($data['membership_number']);
        $valid = $card?->isCurrent() ?? false;

        return response()->json(['data' => [
            'valid' => $valid,
            'expires_at' => $valid ? $card->expiration_date?->format('Y-m-d') : null,
        ]]);
    }
}
