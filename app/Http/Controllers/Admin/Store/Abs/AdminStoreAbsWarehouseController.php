<?php

namespace App\Http\Controllers\Admin\Store\Abs;

use App\Http\Controllers\Controller as BaseController;
use App\Models\Store;
use App\Services\Abs\AbsClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** «Add a new warehouse»: register a store's pickup location in ABS from here and link it to the store. */
class AdminStoreAbsWarehouseController extends BaseController
{
    public function __construct(private readonly AbsClient $client) {}

    public function create(Store $store): Response
    {
        $governorates = [];
        $error = AbsClient::isConfigured() ? null : 'ABS_API_KEY is not set.';
        if (! $error) {
            try {
                $governorates = $this->client->governorates();
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $manager = $store->managers()->first();

        return Inertia::render('Admin/Store/AbsWarehouse', [
            'store' => [
                'id' => $store->id,
                'name' => $store->getTranslation('title', 'ar') ?: $store->getTranslation('title', 'en'),
                'abs_location_id' => $store->abs_location_id,
                'abs_location_label' => $store->abs_location_label,
            ],
            'governorates' => $governorates,
            'loadError' => $error,
            'contact' => ['name' => $manager?->name ?? '', 'phone' => $manager?->phones[0] ?? ''],
        ]);
    }

    /** The cities of a governorate, or the districts of a city. Read only. */
    public function places(Request $request): JsonResponse
    {
        $data = $request->validate([
            'governorate_id' => ['required_without:city_id', 'integer', 'min:1'],
            'city_id' => ['required_without:governorate_id', 'integer', 'min:1'],
        ]);

        try {
            return response()->json(['options' => isset($data['city_id'])
                ? $this->client->districts((int) $data['city_id'])
                : $this->client->cities((int) $data['governorate_id'])]);
        } catch (\Throwable $e) {
            Log::error('ABS places could not be read.', ['route' => $request->path(), 'admin_id' => Auth::id(), 'message' => $e->getMessage()]);

            return response()->json(['message' => $e->getMessage()], 502);
        }
    }

    public function store(Request $request, Store $store): RedirectResponse
    {
        $data = $request->validate([
            'location_name' => ['required', 'string', 'max:150'],
            'street_name' => ['required', 'string', 'max:255'],
            'building_number' => ['required', 'string', 'max:30'],
            'floor' => ['nullable', 'string', 'max:30'],
            'apartment' => ['nullable', 'string', 'max:30'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'zip_code' => ['nullable', 'string', 'max:20'],
            'district_id' => ['required', 'integer', 'min:1'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'],
            'replace' => [filled($store->abs_location_id) ? 'accepted' : 'nullable'],
        ]);

        /* A double click must not register the same warehouse twice. */
        $lock = Cache::lock("abs-warehouse-{$store->id}", 60);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['abs' => 'This warehouse is already being added. / المخزن بيتضاف دلوقتي.']);
        }

        try {
            return $this->register($data, $store);
        } finally {
            $lock->release();
        }
    }

    private function register(array $data, Store $store): RedirectResponse
    {
        $name = trim($data['location_name']);

        try {
            $before = $this->client->pickupLocations();
            if (collect($before)->contains(fn ($l) => mb_strtolower($l['name']) === mb_strtolower($name))) {
                throw ValidationException::withMessages(['location_name' => 'ABS already has a warehouse with this name. Choose it from the list, or use another name. / فيه مخزن بنفس الاسم في ABS.']);
            }

            $body = array_filter([
                'locationName' => $name,
                'streetName' => $data['street_name'],
                'buildingNumber' => $data['building_number'],
                'floor' => $data['floor'] ?? null,
                'apartment' => $data['apartment'] ?? null,
                'landmarkNearby' => $data['landmark'] ?? null,
                'districtId' => (int) $data['district_id'],
                'zipCode' => $data['zip_code'] ?? null,
                'latitude' => isset($data['latitude']) ? (float) $data['latitude'] : null,
                'longitude' => isset($data['longitude']) ? (float) $data['longitude'] : null,
                'contacts' => [['firstName' => $data['first_name'], 'lastName' => $data['last_name'], 'phoneNumber' => [$data['phone']]]],
            ], fn ($v) => $v !== null && $v !== '');

            $id = $this->client->createPickupLocation($body);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['abs' => $e->getMessage()]);
        }

        /* ABS has it now. Find it in the list (by the id answered, else the one new entry with this name). */
        $row = null;
        try {
            $known = array_column($before, 'id');
            $row = collect($this->client->pickupLocations())->first(fn ($l) => $id
                ? $l['id'] === $id
                : ! in_array($l['id'], $known, true) && mb_strtolower($l['name']) === mb_strtolower($name));
        } catch (\Throwable $e) {
            Log::warning('ABS list could not be re-read after adding a warehouse.', ['store_id' => $store->id, 'message' => $e->getMessage()]);
        }
        $id ??= $row['id'] ?? null;
        $back = redirect()->to(route('admin.store.edit', $store->id).'?tab=abs');

        if (! $id) {
            Log::warning('ABS warehouse added but its id was not found.', ['store_id' => $store->id, 'name' => $name, 'admin_id' => Auth::id()]);

            return $back->with('error', 'The warehouse was added to ABS but its number was not found. Choose it from the list. / اتضاف في ABS، اختاره من القايمة. ما تضيفوش تاني.');
        }

        $old = $store->abs_location_id;
        $store->forceFill([
            'abs_location_id' => $id,
            'abs_location_label' => mb_substr($row['label'] ?? "{$name} — {$data['street_name']}، مبنى {$data['building_number']}", 0, 500),
        ])->save();
        Log::info('ABS warehouse added and linked to a store.', ['store_id' => $store->id, 'admin_id' => Auth::id(), 'from' => $old, 'to' => $id]);

        return $back->with('success', 'The warehouse was added to ABS and linked to the store. / المخزن اتضاف واتربط بالمتجر.');
    }
}
