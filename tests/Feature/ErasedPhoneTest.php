<?php

namespace Tests\Feature;

use App\Models\ErasedPhone;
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

        $this->travel(25)->months();
        $this->assertFalse(ErasedPhone::has('01012345678'));
        $this->assertSame(1, ErasedPhone::prune());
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
