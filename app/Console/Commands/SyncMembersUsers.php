<?php

namespace App\Console\Commands;

use App\Models\Membership;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SyncMembersUsers extends Command
{
    protected $signature = 'members:sync-users';
    protected $description = 'Ensure every membership has a linked user ; replace any password that is still the card number';

    public function handle(): int
    {
        $total = Membership::withTrashed()->count();
        $withUser = Membership::withTrashed()->whereNotNull('user_id')->count();
        $orphans = $total - $withUser;

        $this->table(
            ['Total Memberships', 'With User', 'Without User'],
            [[$total, $withUser, $orphans]]
        );
        $this->newLine();

        $created = $this->createMissingUsers();
        $updated = $this->syncPasswords();

        $this->newLine();
        $this->table(
            ['Action', 'Count'],
            [
                ['Users created', $created],
                ['Card-number passwords replaced', $updated],
            ]
        );

        return self::SUCCESS;
    }

    private function createMissingUsers(): int
    {
        $orphans = Membership::withTrashed()
            ->whereNull('user_id')
            ->get(['id', 'membership_number']);

        if ($orphans->isEmpty()) {
            $this->info('No orphan memberships to process.');
            return 0;
        }

        $this->info("Creating users for {$orphans->count()} orphan memberships...");
        $bar = $this->output->createProgressBar($orphans->count());
        $bar->start();

        $pairs = [];

        foreach ($orphans as $membership) {
            $user = User::create([
                'name' => "Member {$membership->membership_number}",
                'email' => null,
                'password' => Hash::make(\Illuminate\Support\Str::random(40)),
                'email_verified_at' => now(),
            ]);
            $pairs[] = [
                'membership_id' => $membership->id,
                'user_id' => $user->id,
            ];
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();

        $this->info('Linking users to memberships...');
        DB::transaction(function () use ($pairs) {
            foreach (array_chunk($pairs, 500) as $chunk) {
                foreach ($chunk as $pair) {
                    DB::table('memberships')
                        ->where('id', $pair['membership_id'])
                        ->update(['user_id' => $pair['user_id']]);
                }
            }
        });

        return count($pairs);
    }

    /** Old imports set the password to the card number: replace exactly those, and leave every other password alone. */
    private function syncPasswords(): int
    {
        $this->info('Replacing card-number passwords...');
        $count = 0;

        Membership::withTrashed()->whereNotNull('user_id')->select('id', 'membership_number', 'user_id')
            ->chunkById(500, function ($memberships) use (&$count) {
                $passwords = DB::table('users')->whereIn('id', $memberships->pluck('user_id'))->pluck('password', 'id');

                foreach ($memberships as $m) {
                    if (isset($passwords[$m->user_id]) && Hash::check((string) $m->membership_number, (string) $passwords[$m->user_id])) {
                        DB::table('users')->where('id', $m->user_id)
                            ->update(['password' => Hash::make(\Illuminate\Support\Str::random(40)), 'password_set_at' => null]);
                        $count++;
                    }
                }
            });

        return $count;
    }
}
