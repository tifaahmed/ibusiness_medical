<?php

namespace Tests\Feature;

use App\Actions\Account\AnonymiseAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountPhoneErasureTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = '1012345678';

    /** @test */
    public function no_copy_of_the_phone_is_left_outside_orders(): void
    {
        $member = User::factory()->create(['phone' => '01012345678']);
        $other = '01199999999';
        $now = ['created_at' => now(), 'updated_at' => now()];

        DB::table('push_notifications')->insert(['title' => 'a', 'body' => 'call 01012345678 now', 'audience' => 'member', 'audience_phone' => '01012345678,'.$other] + $now);
        DB::table('push_schedules')->insert(['title' => 'b', 'body' => 'x', 'audience' => 'member', 'audience_phone' => '+201012345678', 'frequency' => 'weekly', 'send_time' => '10:00', 'is_active' => true] + $now);
        DB::table('admin_notifications')->insert(['type' => 'order', 'title' => json_encode(['en' => 'x']), 'body' => json_encode(['en' => '01012345678 ordered']), 'data' => json_encode(['phone' => 201012345678]), 'created_at' => now()]);
        DB::table('sms_messages')->insert(['phone' => '01012345678', 'purpose' => 'otp', 'body' => 'hi', 'status' => 'queued', 'characters' => 2, 'segments' => 1] + $now);
        DB::table('contact_messages')->insert(['phone' => $other, 'message' => 'my friend is 01012345678', 'source' => 'contact'] + $now);
        DB::table('promo_codes')->insert(['code' => 'ONE', 'title' => 't', 'discount_type' => 'fixed', 'contexts' => '["products"]', 'allowed_phones' => '["01012345678"]'] + $now);
        DB::table('visitors')->insert(['visitor_key' => 'web-1', 'source' => 'website', 'phone' => '01012345678', 'name' => 'Sara'] + $now);

        app(AnonymiseAccount::class)->handle($member);

        $this->assertSame($other, DB::table('push_notifications')->value('audience_phone'));
        $this->assertSame('call [erased] now', DB::table('push_notifications')->value('body'));
        $this->assertNull(DB::table('push_schedules')->value('audience_phone'));
        $this->assertSame(0, (int) DB::table('push_schedules')->value('is_active'));
        // A restricted code stays restricted.
        $this->assertSame(['00000000000'], json_decode(DB::table('promo_codes')->value('allowed_phones'), true));
        $this->assertNull(DB::table('visitors')->value('name'));
        $this->assertSame([], $this->placesHoldingThePhone());
    }

    /** @return list<string> every text column of the whole database that still holds the number (orders excepted) */
    private function placesHoldingThePhone(): array
    {
        $found = [];
        $columns = DB::select("select table_name t, column_name c from information_schema.columns where table_schema = database() and data_type in ('char','varchar','tinytext','text','mediumtext','longtext','json','bigint')");

        foreach ($columns as $column) {
            if ($column->t !== 'orders' && DB::table($column->t)->where($column->c, 'like', '%'.self::KEY.'%')->exists()) {
                $found[] = $column->t.'.'.$column->c;
            }
        }

        return $found;
    }
}
