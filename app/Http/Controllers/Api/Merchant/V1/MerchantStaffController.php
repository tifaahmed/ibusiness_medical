<?php

namespace App\Http\Controllers\Api\Merchant\V1;

use App\Http\Controllers\Admin\Store\Staff\AdminStoreStaffController;
use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\StoreStaffLog;
use App\Models\User;
use App\Support\MerchantPermissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A store's own team, managed by the people who hold `staff.manage` in the merchant portal.
 * Narrower than the admin panel on purpose: the store's super admin is named by the platform admin only, nobody
 * grants a permission they do not hold themselves, nobody edits or removes themselves, and an account used
 * elsewhere keeps its sign-in details. "Remove" only unlinks from the store — the account is never deleted.
 */
class MerchantStaffController extends Controller
{
    private const ROLES = [MerchantPermissions::ROLE_OWNER, MerchantPermissions::ROLE_MANAGER, MerchantPermissions::ROLE_STAFF];

    public function index(Store $store): JsonResponse
    {
        return response()->json(['data' => [
            'members' => AdminStoreStaffController::payload($store),
            'permissions' => collect(MerchantPermissions::ALL)->map(fn ($l, $k) => ['key' => $k, 'ar' => $l[0], 'en' => $l[1]])->values(),
            'roles' => self::ROLES,
        ]]);
    }

    public function store(Request $request, Store $store): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^01[0-9]{9}$/'],
            'username' => ['nullable', 'regex:'.\App\Support\MerchantLogin::USERNAME_RULE, \App\Support\MerchantLogin::hasUsernames() ? Rule::unique('users', 'username') : 'nullable'],
            'password' => ['nullable', 'string', 'min:6', 'max:255'],
            'role' => ['required', Rule::in(self::ROLES)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(MerchantPermissions::keys())],
        ], ['phone.regex' => 'The phone must be 11 digits and start with 01.']);
        $this->mayGrant($request, $store, $data['role'], $data['permissions'] ?? null);

        $email = mb_strtolower(trim($data['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user && (empty($data['password']) || empty($data['name']))) {
            throw ValidationException::withMessages(['email' => 'No account with this email: enter a name and a password (6+ characters) to create one.']);
        }
        if ($user && $store->merchantUsers()->whereKey($user->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'This person is already in your team. Edit them in the list.']);
        }
        // A customer's account is never pulled into a store by its e-mail: that would show the store their name and phone,
        // and open password sign-in on an account whose holder never chose one. The administration links those.
        if ($user && ! $this->alreadyStaff($store, $user)) {
            throw ValidationException::withMessages(['email' => 'This e-mail belongs to an existing account. Ask the administration to add it to your team.']);
        }

        $this->guarded('link', $store, $request, fn () => DB::transaction(function () use ($data, $email, $store, &$user, $request) {
            $user ??= User::create(['name' => $data['name'], 'email' => $email, 'phone' => $data['phone'] ?? null, 'password' => Hash::make($data['password'])] + (\App\Support\MerchantLogin::hasUsernames() && ! empty($data['username']) ? ['username' => mb_strtolower($data['username'])] : []));
            if ($user->wasRecentlyCreated && $user->email_verified_at === null) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            $perms = $this->encode($data['permissions'] ?? null);
            $store->merchantUsers()->attach($user->id, ['role' => $data['role'], 'status' => 'active', 'permissions' => $perms]);
            StoreStaffLog::record($store->id, $user, 'linked', null, ['role' => $data['role'], 'status' => 'active', 'permissions' => MerchantPermissions::resolve($data['role'], $perms), 'via' => 'merchant-portal'], $request);
        }));

        return $this->members($store, 201);
    }

    public function update(Request $request, Store $store, User $user): JsonResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(self::ROLES)],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(MerchantPermissions::keys())],
        ]);
        $row = $this->target($request, $store, $user);
        $this->mayGrant($request, $store, $data['role'], $data['permissions'] ?? null);

        $old = ['role' => $row->pivot->role, 'status' => $row->pivot->status, 'permissions' => MerchantPermissions::resolve($row->pivot->role, $row->pivot->permissions)];
        $perms = $this->encode($data['permissions'] ?? null);
        $this->guarded('update', $store, $request, function () use ($store, $user, $data, $perms, $old, $request) {
            $store->merchantUsers()->updateExistingPivot($user->id, ['role' => $data['role'], 'status' => $data['status'], 'permissions' => $perms]);
            StoreStaffLog::record($store->id, $user, 'updated', $old, ['role' => $data['role'], 'status' => $data['status'], 'permissions' => MerchantPermissions::resolve($data['role'], $perms), 'via' => 'merchant-portal'], $request);
        });

        return $this->members($store);
    }

    public function destroy(Request $request, Store $store, User $user): JsonResponse
    {
        $row = $this->target($request, $store, $user);
        $this->guarded('unlink', $store, $request, function () use ($store, $user, $row, $request) {
            $store->merchantUsers()->detach($user->id);
            StoreStaffLog::record($store->id, $user, 'unlinked', ['role' => $row->pivot->role, 'status' => $row->pivot->status, 'permissions' => MerchantPermissions::resolve($row->pivot->role, $row->pivot->permissions), 'via' => 'merchant-portal'], null, $request);
        });

        return $this->members($store);
    }

    /** Staff of the platform or of a store, or someone who was in this team before. */
    private function alreadyStaff(Store $store, User $user): bool
    {
        return $user->roles()->exists()
            || DB::table('store_user')->where('user_id', $user->id)->exists()
            || StoreStaffLog::query()->where('store_id', $store->id)->where('user_id', $user->id)->where('action', 'unlinked')->exists();
    }

    /** The member being changed: in this store, not oneself, and never the store's super admin. */
    private function target(Request $request, Store $store, User $user)
    {
        $row = $store->merchantUsers()->whereKey($user->id)->firstOrFail();
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => 'You cannot change or remove yourself.']);
        }
        if ($row->pivot->role === MerchantPermissions::ROLE_SUPER_ADMIN) {
            throw ValidationException::withMessages(['user' => 'The store super admin is changed by the platform administration only.']);
        }

        return $row;
    }

    /** Nobody hands out more than they hold: the permissions being set must be a subset of the caller's own. */
    private function mayGrant(Request $request, Store $store, string $role, ?array $permissions): void
    {
        $row = $request->user()->activeMerchantStores()->whereKey($store->id)->first();
        $mine = MerchantPermissions::resolve($row?->pivot->role, $row?->pivot->permissions ?? null);
        $granted = MerchantPermissions::resolve($role, $permissions === null ? null : $this->encode($permissions));
        if (array_diff($granted, $mine) !== []) {
            throw ValidationException::withMessages(['permissions' => 'You cannot give a permission you do not have yourself: '.implode(', ', array_diff($granted, $mine))]);
        }
    }

    private function members(Store $store, int $status = 200): JsonResponse
    {
        return response()->json(['data' => ['members' => AdminStoreStaffController::payload($store)]], $status);
    }

    private function guarded(string $what, Store $store, Request $request, callable $run): void
    {
        try {
            $run();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('merchant.staff_'.$what.'_failed', ['store_id' => $store->id, 'by' => $request->user()?->id, 'fields' => array_keys($request->except(['password'])), 'message' => $e->getMessage()]);
            throw $e;
        }
    }

    private function encode(?array $permissions): ?string
    {
        return $permissions === null ? null : json_encode(array_values(array_intersect(MerchantPermissions::keys(), $permissions)));
    }
}
