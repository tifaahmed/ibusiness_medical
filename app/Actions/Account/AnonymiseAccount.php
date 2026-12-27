<?php

namespace App\Actions\Account;

use App\Models\ErasedPhone;
use App\Models\MemberLog;
use App\Models\Membership;
use App\Models\User;
use App\Models\WalletWithdrawal;
use App\Support\PhoneCopies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Erases a member for good (Apple 5.1.1(v)). The `users` and `memberships` rows stay, emptied and soft-deleted,
 * because orders, payments and the wallet / points ledgers point at their ids. ORDERS AND SUBSCRIPTION PAYMENTS ARE
 * NOT TOUCHED (accounting records). Nothing here can be undone.
 *
 * A relative who has no other card goes with the primary card. Staff accounts are refused, and so is an account with
 * a cash-out still on its way. Deletion by an admin in the dashboard stays the restorable soft delete.
 */
class AnonymiseAccount
{
    public const DELETED_NAME = 'حساب محذوف';

    /** Files are removed only after the database work committed. @var list<callable> */
    private array $afterCommit = [];

    /** @return int how many relatives went with the account */
    public function handle(User $member, ?Request $request = null): int
    {
        if ($member->roles()->exists()) {
            throw ValidationException::withMessages(['account' => ['الحساب ده حساب موظف. كلّم الإدارة لمسحه.']]);
        }

        $this->afterCommit = [];

        $removed = DB::transaction(function () use ($member, $request) {
            $cards = Membership::withTrashed()->where('user_id', $member->id)->get();
            $primaryIds = $cards->where('member_type', '!=', Membership::TYPE_RELATIVE)->pluck('id');
            $relatives = Membership::withTrashed()->whereIn('parent_membership_id', $primaryIds)->where('user_id', '!=', $member->id)->get();

            $userIds = collect([$member->id]);
            foreach ($relatives->pluck('user_id')->filter()->unique() as $userId) {
                $keeps = Membership::query()->where('user_id', $userId)->whereNotIn('id', $relatives->pluck('id'))->exists();
                $staff = User::withTrashed()->find($userId)?->roles()->exists();
                if (! $keeps && ! $staff) {
                    $userIds->push($userId);
                }
            }

            $open = WalletWithdrawal::query()->whereIn('user_id', $userIds)
                ->whereIn('status', [WalletWithdrawal::PENDING, WalletWithdrawal::PROCESSING])->lockForUpdate()->exists();
            if ($open) {
                throw ValidationException::withMessages(['account' => ['عندك طلب سحب لسه شغال. استنى لما يخلص (أو الغيه) وبعدين امسح الحساب.']]);
            }

            // Counted first: deleting a card marks the models as deleted.
            $count = $relatives->whereNull('deleted_at')->count();
            $phones = $this->ownPhones($userIds->all());

            foreach ($cards->concat($relatives) as $card) {
                $this->eraseCard($card, $request, $member);
            }
            foreach (User::withTrashed()->whereIn('id', $userIds)->get() as $user) {
                $this->eraseUser($user);
            }
            PhoneCopies::erase($phones);

            return $count;
        });

        foreach ($this->afterCommit as $task) {
            try {
                $task();
            } catch (\Throwable $e) {
                Log::error('Account erased but a file could not be removed.', ['user_id' => $member->id, 'message' => $e->getMessage()]);
            }
        }

        return $removed;
    }

    /**
     * The numbers of the accounts being erased, their extra numbers included. A number another account signs in with
     * stays: it is that member's data.
     *
     * @param  list<int>  $userIds
     * @return list<string>
     */
    private function ownPhones(array $userIds): array
    {
        return User::withTrashed()->whereIn('id', $userIds)->pluck('phone')
            ->concat(DB::table('member_extra_phones')->whereIn('user_id', $userIds)->pluck('phone'))
            ->filter()
            ->reject(function (string $phone) use ($userIds) {
                $key = PhoneCopies::key($phone);

                return $key === null || User::query()->whereNotIn('id', $userIds)->where('phone', 'like', '%'.$key)->exists();
            })
            ->values()->all();
    }

    private function eraseCard(Membership $card, ?Request $request, User $member): void
    {
        $id = $card->id;

        foreach ($card->media()->get() as $media) {
            $this->afterCommit[] = fn () => $media->delete();
        }
        foreach (DB::table('membership_cards')->where('membership_id', $id)->get(['generated_image_path', 'generated_back_image_path']) as $render) {
            foreach (array_filter([$render->generated_image_path, $render->generated_back_image_path]) as $path) {
                $this->afterCommit[] = fn () => Storage::disk('public')->delete($path);
            }
        }
        DB::table('membership_cards')->where('membership_id', $id)->delete();
        DB::table('addresses')->where('membership_id', $id)->delete();
        DB::table('family_members')->where('membership_id', $id)->delete();
        DB::table('trial_claims')->where('membership_id', $id)->delete();

        $live = $card->deleted_at === null;
        if ($live) {
            $card->delete();
        }

        DB::table('memberships')->where('id', $id)->update([
            'national_id' => null, 'job_title' => null, 'company_id' => null, 'partner_id' => null,
            'governorate_id' => null, 'city_id' => null, 'legacy_notes' => null, 'rejection_reason' => null,
        ]);

        // The history keeps what happened and when, without the personal values.
        DB::table('member_logs')->where('membership_id', $id)->update([
            'old_values' => null, 'new_values' => null, 'changed_fields' => null, 'ip_address' => null, 'user_agent' => null,
        ]);
        MemberLog::record(
            membershipId: $id,
            adminId: null,
            action: MemberLog::ACTION_DELETED,
            oldValues: ['membership_number' => $card->membership_number],
            newValues: ['deleted' => 'erased', 'removed_by' => 'member', 'user_id' => $member->id],
            request: $request,
        );
        DB::table('member_logs')->where('membership_id', $id)->update(['ip_address' => null, 'user_agent' => null]);
    }

    private function eraseUser(User $user): void
    {
        $id = $user->id;
        $phone = (string) $user->phone;
        $digits = substr((string) preg_replace('/\D/', '', $phone), -10);

        if (Membership::withTrashed()->where('user_id', $id)->where('membership_number', 'not like', 'REG-%')->exists()) {
            ErasedPhone::remember($phone);
        }
        DB::table('trial_claims')->where('user_id', $id)->delete();

        foreach (DB::table('national_id_change_requests')->where('user_id', $id)->get(['front_path', 'back_path']) as $change) {
            foreach (array_filter([$change->front_path, $change->back_path]) as $path) {
                $this->afterCommit[] = fn () => Storage::disk('local')->delete($path);
            }
        }
        DB::table('national_id_change_requests')->where('user_id', $id)->delete();
        DB::table('device_push_tokens')->where('user_id', $id)->delete();
        DB::table('member_extra_phones')->where('user_id', $id)->delete();
        DB::table('member_notes')->where('user_id', $id)->delete();

        DB::table('visitors')->where('user_id', $id)->update([
            'name' => null, 'phone' => null, 'email' => null, 'ip_address' => null, 'user_agent' => null,
            'latitude' => null, 'longitude' => null, 'user_id' => null, 'membership_id' => null,
        ]);
        DB::table('page_visits')->where('user_id', $id)->update([
            'ip_address' => null, 'user_agent' => null, 'latitude' => null, 'longitude' => null, 'user_id' => null,
        ]);
        DB::table('sms_messages')->where('user_id', $id)->update(['phone' => '', 'body' => '']);
        DB::table('contact_messages')
            ->where(function ($q) use ($id, $digits) {
                $q->where('created_by', $id);
                if (strlen($digits) === 10) {
                    $q->orWhere('phone', 'like', '%'.$digits);
                }
            })
            ->update(['name' => null, 'email' => null, 'phone' => null, 'ip_address' => null, 'user_agent' => null, 'message' => '[erased]']);
        DB::table('promo_redemptions')->where('user_id', $id)->update(['name' => null, 'phone' => null, 'ip_address' => null]);
        DB::table('promo_logs')->where('user_id', $id)->update(['phone' => null, 'ip_address' => null]);
        DB::table('admin_user_logs')->where('user_id', $id)->update([
            'user_name' => null, 'user_email' => null, 'old_values' => null, 'new_values' => null, 'ip_address' => null, 'user_agent' => null,
        ]);
        // Finished cash-outs keep the amount and the outcome; the wallet number and national ID go.
        DB::table('wallet_withdrawals')->where('user_id', $id)->update(['msisdn' => '', 'national_id' => Crypt::encryptString('')]);

        foreach ($user->media()->get() as $media) {
            $this->afterCommit[] = fn () => $media->delete();
        }
        if ($user->profile_photo_path) {
            $path = $user->profile_photo_path;
            $this->afterCommit[] = fn () => Storage::disk(config('jetstream.profile_photo_disk', 'public'))->delete($path);
        }

        $user->tokens()->delete();
        if ($user->deleted_at === null) {
            $user->delete();
        }

        // Query builder on purpose: model events would refuse or re-derive the emptied values.
        $empty = [
            'name' => self::DELETED_NAME, 'phone' => null, 'username' => null, 'email' => null, 'email_verified_at' => null,
            'phone_verified_at' => null, 'gender' => null, 'date_of_birth' => null, 'profile_photo_path' => null,
            'slug' => 'erased-'.$id.'-'.Str::lower(Str::random(8)), 'password' => bcrypt(Str::random(64)), 'password_set_at' => null,
            'remember_token' => null, 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
            'otp_fixed_code' => null, 'otp_fixed_code_hash' => null, 'otp_fixed_code_encrypted' => null,
        ];
        // Not every database has every column (`username` is missing from a freshly migrated one).
        DB::table('users')->where('id', $id)->update(array_intersect_key($empty, array_flip(Schema::getColumnListing('users'))));
    }
}
