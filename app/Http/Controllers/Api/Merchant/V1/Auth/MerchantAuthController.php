<?php

namespace App\Http\Controllers\Api\Merchant\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class MerchantAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = \App\Support\MerchantLogin::find($data['login']);

        if (! $user || ! \App\Support\PasswordSignIn::allows($user, $data['password'])) {
            throw ValidationException::withMessages([
                'login' => ['The provided credentials are incorrect.'],
            ]);
        }

        $stores = $user->activeMerchantStores()->get(['stores.id', 'stores.title', 'stores.slug']);
        if ($stores->isEmpty()) {
            throw ValidationException::withMessages([
                'login' => ['This account does not have merchant store access.'],
            ]);
        }

        $token = $user->createToken($data['device_name'] ?? 'merchant-portal')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userPayload($user),
            'stores' => $stores->map(fn ($store) => $this->storePayload($store))->values(),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $stores = $user->activeMerchantStores()->get(['stores.id', 'stores.title', 'stores.slug']);

        return response()->json([
            'user' => $this->userPayload($user),
            'stores' => $stores->map(fn ($store) => $this->storePayload($store))->values(),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'username' => \App\Support\MerchantLogin::hasUsernames() ? $user->username : null,
        ];
    }

    private function storePayload($store): array
    {
        $title = $store->getTranslations('title') ?? [];
        return [
            'id' => $store->id,
            'name' => $title['ar'] ?? $title['en'] ?? ($store->title ?? 'Store'),
            'name_translations' => $title,
            'slug' => $store->slug,
            'logo' => $store->getFirstMediaUrl('logo') ?: null,
            'role' => $store->pivot->role ?? null,
            'permissions' => \App\Support\MerchantPermissions::resolve($store->pivot->role ?? null, $store->pivot->permissions ?? null),
        ];
    }
}
