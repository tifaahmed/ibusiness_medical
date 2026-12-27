<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Otp\MemberOtp;
use App\Support\OtpMasterCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Master and fixed codes cannot open a real member's account in production. */
class LoginCodeGuardTest extends TestCase
{
    use RefreshDatabase;

    private function member(string $phone): User
    {
        $user = User::factory()->create(['phone' => $phone]);
        \App\Models\Membership::factory()->for($user)->create();
        $user->setFixedLoginCode('4321', null, null);

        return $user;
    }

    #[Test]
    public function the_master_code_is_off_in_production(): void
    {
        OtpMasterCode::configure(true, '999999', null, null, null);
        $this->assertTrue(OtpMasterCode::matches('999999'));

        $this->app['env'] = 'production';
        $this->assertFalse(OtpMasterCode::matches('999999'));
    }

    #[Test]
    public function a_fixed_code_works_only_for_the_demo_accounts_and_is_logged(): void
    {
        config(['privacy.fixed_codes_demo_only' => true, 'privacy.demo_review_phones' => ['01011111111']]);
        $this->member('01011111111');
        $this->member('01022222222');
        $otp = app(MemberOtp::class);

        $this->assertFalse($otp->issue('01022222222')['member_fixed']);

        $this->assertTrue($otp->issue('01011111111')['member_fixed']);
        $this->assertTrue($otp->verify('01011111111', '4321')['verified']);
        $this->assertSame(1, DB::table('otp_master_code_logs')->where('action', 'fixed_used')->count());
    }
}
