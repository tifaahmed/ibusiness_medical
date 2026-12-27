<?php

namespace Tests\Feature;

use App\Models\ErasedPhone;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ErasedPhoneTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function only_a_hash_and_a_day_are_kept_and_they_expire(): void
    {
        ErasedPhone::remember('01012345678');

        $this->assertSame(['id', 'phone_hash', 'erased_on'], Schema::getColumnListing('erased_phones'));
        $this->assertTrue(ErasedPhone::has('+201012345678'));
        $this->assertStringNotContainsString('1012345678', (string) DB::table('erased_phones')->value('phone_hash'));

        $this->travel(11)->months();
        $this->assertTrue(ErasedPhone::has('01012345678'));
        $this->travel(2)->months();
        $this->assertFalse(ErasedPhone::has('01012345678'));
        $this->assertSame(1, ErasedPhone::prune());
    }

    /** @test */
    public function the_scheduled_purge_removes_rows_older_than_twelve_months(): void
    {
        $this->assertSame(12, config('privacy.erased_phone_months'));
        ErasedPhone::remember('01012345678');
        $this->travel(13)->months();
        ErasedPhone::remember('01099999999');

        $event = collect(app(Schedule::class)->events())->firstWhere('description', 'erased-phones-prune');
        $this->assertNotNull($event, 'the purge is not scheduled');
        $this->assertSame('40 2 * * *', $event->expression);
        $event->run(app());

        $this->assertDatabaseCount('erased_phones', 1);
    }

    /** @test */
    public function without_its_own_key_nothing_is_remembered_and_app_key_is_not_used(): void
    {
        config(['privacy.erased_phone_key' => null]);

        ErasedPhone::remember('01012345678');

        $this->assertDatabaseCount('erased_phones', 0);
        $this->assertFalse(ErasedPhone::has('01012345678'));
    }

    /** @test */
    public function a_missing_table_stops_nothing(): void
    {
        Schema::drop('erased_phones');

        ErasedPhone::remember('01012345678');
        $this->assertFalse(ErasedPhone::has('01012345678'));
        $this->assertSame(0, ErasedPhone::prune());
    }
}
