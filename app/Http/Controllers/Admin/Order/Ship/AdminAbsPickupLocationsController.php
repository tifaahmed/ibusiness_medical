<?php

namespace App\Http\Controllers\Admin\Order\Ship;

use App\Http\Controllers\Controller as BaseController;
use App\Models\Store;
use App\Services\Abs\AbsClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AdminAbsPickupLocationsController extends BaseController
{
    public function __construct(private readonly AbsClient $client) {}

    /**
     * The warehouses registered on the ABS account, for the store form's picker.
     *
     * A failure is an answer, not an error page: the form keeps working and the
     * admin can still type the location id by hand.
     */
    public function __invoke(): JsonResponse
    {
        if (! AbsClient::isConfigured()) {
            return response()->json(['configured' => false, 'options' => [], 'message' => 'ABS_API_KEY is not set.']);
        }

        try {
            /* Which stores already use each number, so the form can warn about a number typed on the wrong store. */
            $used = Store::whereNotNull('abs_location_id')->get(['id', 'title', 'abs_location_id'])->groupBy('abs_location_id');
            $options = array_map(fn (array $o) => $o + ['used_by' => ($used[$o['id']] ?? collect())
                ->map(fn (Store $s) => ['id' => $s->id, 'name' => $s->getTranslation('title', 'ar') ?: $s->getTranslation('title', 'en')])
                ->values()->all()], $this->client->pickupLocations());

            return response()->json(['configured' => true, 'options' => $options]);
        } catch (\Throwable $e) {
            Log::error('ABS pickup locations for the store form failed.', ['admin_id' => Auth::id(), 'message' => $e->getMessage()]);

            return response()->json(['configured' => true, 'options' => [], 'message' => $e->getMessage()], 502);
        }
    }
}
