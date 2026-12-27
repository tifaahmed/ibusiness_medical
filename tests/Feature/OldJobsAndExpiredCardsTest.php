<?php

namespace Tests\Feature;

use App\Jobs\Admin\User\Membership\AdminToMemberMembershipCreatedNotificationJob;
use App\Jobs\SendMembershipNotificationJob;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** No queue worker on the server: nothing new is queued, the old jobs are cleaned by hand, expired cards stay «expired». */
class OldJobsAndExpiredCardsTest extends TestCase
{
    use RefreshDatabase;

    private function card(array $more = []): Membership
    {
        return Membership::factory()->create($more + ['plan' => 'full', 'is_active' => true, 'approval_status' => 'approved', 'expiration_date' => now()->subDays(3)]);
    }

    public function test_an_expired_card_stays_expired_after_the_daily_command_and_is_not_hidden(): void
    {
        $card = $this->card();

        $this->artisan('memberships:deactivate-expired')->assertSuccessful();
        $this->assertTrue($card->fresh()->is_active);
        $this->assertNotNull($card->user->fresh()->membership);
        $this->assertSame(Membership::STATE_EXPIRED, $card->fresh()->state());

        // Cards an earlier run already switched off.
        DB::table('memberships')->where('id', $card->id)->update(['is_active' => false]);
        $this->assertSame(Membership::STATE_EXPIRED, $card->fresh()->state());
        $this->assertFalse($card->fresh()->isCurrent());
    }

    public function test_member_emails_are_sent_after_the_response_and_carry_no_password(): void
    {
        Bus::fake();
        Queue::fake();
        $card = $this->card();

        app(\App\Http\Controllers\Admin\User\Membership\Actions\Store\SendMembershipNotificationAction::class)->execute($card->user, $card);

        Bus::assertDispatchedAfterResponse(AdminToMemberMembershipCreatedNotificationJob::class);
        Queue::assertNothingPushed();
        $this->assertStringNotContainsString('password', strtolower(serialize(new AdminToMemberMembershipCreatedNotificationJob($card->user, $card->withoutRelations()))));
    }

    public function test_old_jobs_are_reported_backed_up_and_deleted_by_type_but_never_run(): void
    {
        File::deleteDirectory(storage_path('app/private/old-jobs'));
        $card = $this->card();
        config(['queue.default' => 'database']);
        Queue::connection('database')->push(new SendMembershipNotificationJob(User::factory()->create(), $card));

        $this->artisan('jobs:old report')->assertSuccessful();
        $this->artisan('jobs:old check')->assertSuccessful();
        $this->artisan('jobs:old purge --type=SendMembershipNotificationJob --apply')->assertFailed();
        $this->artisan('jobs:old backup')->assertSuccessful();
        foreach (File::glob(storage_path('app/private/old-jobs/*.gz')) as $file) {
            $this->assertSame('600', substr(sprintf('%o', fileperms($file)), -3));
        }
        $before = DB::table('jobs')->count();
        $this->artisan('jobs:old purge --type=SendMembershipNotificationJob')->assertSuccessful();
        $this->assertSame($before, DB::table('jobs')->count());
        $this->artisan('jobs:old purge --type=SendMembershipNotificationJob --apply')->assertSuccessful();
        $this->assertSame(0, DB::table('jobs')->count());
    }
}
