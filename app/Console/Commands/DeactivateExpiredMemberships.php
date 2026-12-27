<?php

namespace App\Console\Commands;

use App\Models\Membership;
use Illuminate\Console\Command;

class DeactivateExpiredMemberships extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'memberships:deactivate-expired';

    protected $description = 'Count the cards that have passed their expiration date (nothing is changed)';

    /**
     * Changes nothing on purpose: expiry is read from the date everywhere (Membership::state / isCurrent). Switching an
     * expired card off hid it from `User::membership()`, so its holder lost the «expired» sign and the way to renew.
     */
    public function handle(): int
    {
        $this->info(Membership::where('expiration_date', '<', now()->startOfDay())->count().' expired card(s). Nothing changed.');

        return Command::SUCCESS;
    }
}
