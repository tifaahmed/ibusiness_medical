<?php

namespace App\Http\Controllers\Admin\Store\Staff;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\StoreStaffLog;
use App\Models\User;
use App\Support\MerchantPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * People linked to a store (rows of `store_user`) and what they may do in the merchant portal.
 * Linking never touches the person's password/name when the account already exists, and
 * "remove" only unlinks from the store — the user account itself is never deleted.
 * Each store keeps exactly one active super admin; naming another one demotes the previous to owner.
 */
class AdminStoreStaffController extends Controller
{
    /** @return array<int, array<string, mixed>> */
    public static function payload(Store $store): array
    {
        return $store->merchantUsers()->orderBy('store_user.id')->get()->map(fn (User $u) => [
            'user_id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone,
            'role' => $u->pivot->role,
            'status' => $u->pivot->status,
            'permissions' => MerchantPermissions::resolve($u->pivot->role, $u->pivot->permissions),
            'custom_permissions' => $u->pivot->permissions !== null,
            // a shared account (panel admin / other stores): its sign-in details cannot be changed from this store
            'shared' => $u->roles()->exists() || \Illuminate\Support\Facades\DB::table('store_user')->where('user_id', $u->id)->where('store_id', '!=', $store->id)->exists(),
        ])->values()->all();
    }

    /** @return array<int, array<string, mixed>> */
    public static function logPayload(Store $store): array
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('store_staff_logs')) {
            return [];
        }

        return StoreStaffLog::query()->where('store_id', $store->id)->latest('id')->limit(100)->get()->map(fn (StoreStaffLog $l) => [
            'id' => $l->id,
            'action' => $l->action,
            'user_email' => $l->user_email,
            'actor' => $l->actor_name,
            'old' => $l->old_values,
            'new' => $l->new_values,
            'at' => $l->created_at?->format('Y-m-d H:i'),
        ])->values()->all();
    }

    public function store(Request $request, Store $store): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^01[0-9]{9}$/'],
            'password' => ['nullable', 'string', 'min:6', 'max:255'],
            'role' => ['required', Rule::in(MerchantPermissions::ROLES)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(MerchantPermissions::keys())],
            'replace_super_admin' => ['nullable', 'boolean'],
        ], ['phone.regex' => 'The phone must be 11 digits and start with 01.']);

        $data['email'] = mb_strtolower(trim($data['email']));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$data['email']])->first();
        if (! $user && (empty($data['password']) || empty($data['name']))) {
            throw ValidationException::withMessages(['email' => 'No account with this email: enter a name and a password (6+ characters) to create one.']);
        }
        if ($user && $store->merchantUsers()->whereKey($user->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'This person is already linked to this store. Edit them in the list.']);
        }

        $this->guarded('link', $store, $request, fn () => DB::transaction(function () use ($data, $store, &$user, $request) {
            $user ??= User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
            ]);
            if ($user->email_verified_at === null && $user->wasRecentlyCreated) {
                $user->forceFill(['email_verified_at' => now()])->save();
            }

            $this->handleSuperAdmin($store, $data['role'], (bool) ($data['replace_super_admin'] ?? false), $user->id, $request);

            $store->merchantUsers()->attach($user->id, [
                'role' => $data['role'],
                'status' => 'active',
                'permissions' => $data['role'] === MerchantPermissions::ROLE_SUPER_ADMIN ? null : $this->encode($data['permissions'] ?? null),
            ]);

            StoreStaffLog::record($store->id, $user, 'linked', null, ['role' => $data['role'], 'status' => 'active', 'permissions' => MerchantPermissions::resolve($data['role'], $this->encode($data['permissions'] ?? null))], $request);
            Log::info('store_staff.linked', ['store_id' => $store->id, 'user_id' => $user->id, 'role' => $data['role'], 'by' => $request->user()->id]);
        }));

        return back()->with('success', 'Linked to the store.');
    }

    private function isSharedAccount(User $user, Store $store): bool
    {
        return $user->roles()->exists()
            || DB::table('store_user')->where('user_id', $user->id)->where('store_id', '!=', $store->id)->exists();
    }

    public function update(Request $request, Store $store, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'regex:/^01[0-9]{9}$/'],
            'password' => ['nullable', 'string', 'min:6', 'max:255'],
            'role' => ['required', Rule::in(MerchantPermissions::ROLES)],
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(MerchantPermissions::keys())],
            'replace_super_admin' => ['nullable', 'boolean'],
        ], ['phone.regex' => 'The phone must be 11 digits and start with 01.']);

        $row = $store->merchantUsers()->whereKey($user->id)->firstOrFail();
        $wasSuper = $row->pivot->role === MerchantPermissions::ROLE_SUPER_ADMIN;
        $stillSuper = $data['role'] === MerchantPermissions::ROLE_SUPER_ADMIN && $data['status'] === 'active';
        if ($wasSuper && ! $stillSuper) {
            throw ValidationException::withMessages(['role' => 'A store must keep a super admin. Make someone else super admin first; the current one is then demoted automatically.']);
        }

        // A shared account (a panel admin, or linked to other stores) may only have its role here changed:
        // its sign-in details belong to the person, not to this store's team.
        if ($this->isSharedAccount($user, $store)) {
            $loginChanged = $data['email'] !== $user->email
                || ! empty($data['password'])
                || (($data['phone'] ?? '') !== '' ? $data['phone'] : null) !== $user->phone
                || $data['name'] !== $user->name;
            if ($loginChanged) {
                throw ValidationException::withMessages(['email' => 'This account is also used elsewhere (another store or the admin panel). Its name, email, phone and password cannot be changed from here.']);
            }
        }

        $old = ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'role' => $row->pivot->role, 'status' => $row->pivot->status, 'permissions' => MerchantPermissions::resolve($row->pivot->role, $row->pivot->permissions)];

        $passwordChanged = false;
        $this->guarded('update', $store, $request, fn () => DB::transaction(function () use ($data, $store, $user, $request, $old, &$passwordChanged) {
            $this->handleSuperAdmin($store, $data['role'], (bool) ($data['replace_super_admin'] ?? false), $user->id, $request);
            // Account fields: saved through Eloquent so the unique phone guard runs. A blank password keeps the current one.
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->phone = ($data['phone'] ?? '') !== '' ? $data['phone'] : null;
            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
                $passwordChanged = true;
            }
            $user->save();
            $store->merchantUsers()->updateExistingPivot($user->id, [
                'role' => $data['role'],
                'status' => $data['status'],
                'permissions' => $data['role'] === MerchantPermissions::ROLE_SUPER_ADMIN ? null : $this->encode($data['permissions'] ?? null),
            ]);
            StoreStaffLog::record($store->id, $user, 'updated', $old, ['name' => $user->name, 'email' => $user->email, 'phone' => $user->phone, 'password_changed' => $passwordChanged, 'role' => $data['role'], 'status' => $data['status'], 'permissions' => MerchantPermissions::resolve($data['role'], $this->encode($data['permissions'] ?? null))], $request);
            Log::info('store_staff.updated', ['store_id' => $store->id, 'user_id' => $user->id, 'role' => $data['role'], 'status' => $data['status'], 'by' => $request->user()->id]);
        }));

        return back()->with('success', 'Updated.');
    }

    public function destroy(Request $request, Store $store, User $user): RedirectResponse
    {
        $row = $store->merchantUsers()->whereKey($user->id)->firstOrFail();
        if ($row->pivot->role === MerchantPermissions::ROLE_SUPER_ADMIN) {
            throw ValidationException::withMessages(['role' => 'Make someone else super admin before unlinking this one.']);
        }
        $store->merchantUsers()->detach($user->id);
        StoreStaffLog::record($store->id, $user, 'unlinked', ['role' => $row->pivot->role, 'status' => $row->pivot->status, 'permissions' => MerchantPermissions::resolve($row->pivot->role, $row->pivot->permissions)], null, $request);
        Log::info('store_staff.unlinked', ['store_id' => $store->id, 'user_id' => $user->id, 'by' => $request->user()->id]);

        return back()->with('success', 'Unlinked from the store (the account itself is kept).');
    }

    /** One active super admin per store: naming a new one needs `replace_super_admin` and demotes the old to owner. */
    private function handleSuperAdmin(Store $store, string $role, bool $replace, int $userId, Request $request): void
    {
        if ($role !== MerchantPermissions::ROLE_SUPER_ADMIN) {
            return;
        }
        $existing = $store->merchantUsers()
            ->wherePivot('role', MerchantPermissions::ROLE_SUPER_ADMIN)
            ->wherePivot('status', 'active')
            ->where('users.id', '!=', $userId)
            ->get();
        if ($existing->isEmpty()) {
            return;
        }
        if (! $replace) {
            throw ValidationException::withMessages(['role' => 'This store already has a super admin ('.$existing->first()->email.'). Tick "replace the current super admin" to swap — the current one becomes an owner.']);
        }
        foreach ($existing as $old) {
            $store->merchantUsers()->updateExistingPivot($old->id, ['role' => MerchantPermissions::ROLE_OWNER, 'permissions' => null]);
            StoreStaffLog::record($store->id, $old, 'updated', ['role' => MerchantPermissions::ROLE_SUPER_ADMIN, 'status' => $old->pivot->status], ['role' => MerchantPermissions::ROLE_OWNER, 'status' => $old->pivot->status, 'permissions' => MerchantPermissions::resolve(MerchantPermissions::ROLE_OWNER, null)], $request);
        }
    }

    /** Run a write; anything that is not a validation message is logged with context and then re-thrown. */
    private function guarded(string $what, Store $store, Request $request, callable $run): void
    {
        try {
            $run();
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('store_staff.'.$what.'_failed', ['store_id' => $store->id, 'by' => $request->user()?->id, 'fields' => array_keys($request->except(['password'])), 'message' => $e->getMessage(), 'exception' => $e]);
            throw $e;
        }
    }

    private function encode(?array $permissions): ?string
    {
        return $permissions === null ? null : json_encode(array_values(array_intersect(MerchantPermissions::keys(), $permissions)));
    }
}
