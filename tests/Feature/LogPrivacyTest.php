<?php

namespace Tests\Feature;

use App\Support\PiiMask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LogPrivacyTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function personal_data_is_masked_before_a_line_is_written(): void
    {
        $path = storage_path('logs/pii-test.log');
        @unlink($path);
        config(['logging.channels.failures.driver' => 'single', 'logging.channels.failures.path' => $path]);
        Log::forgetChannel('failures');

        Log::channel('failures')->error('Call from 01012345678', [
            'national_id' => '29001011234567',
            'header' => 'Bearer 12|abcdefSECRET',
            'exception' => new \RuntimeException("SQLSTATE[23000]: dup (Connection: mysql, SQL: insert into users values ('Secretname'))"),
        ]);

        $line = file_get_contents($path);
        @unlink($path);
        foreach (['01012345678', '29001011234567', 'abcdefSECRET', 'Secretname'] as $secret) {
            $this->assertStringNotContainsString($secret, $line);
        }
        $this->assertStringContainsString('678', $line);
    }

    #[Test]
    public function a_crash_report_is_stored_masked_with_a_shortened_address(): void
    {
        $this->postJson('/api/v1/client-errors', ['message' => 'failed for 01012345678'])->assertCreated();

        $row = DB::table('client_error_logs')->first();
        $this->assertStringNotContainsString('01012345678', $row->message);
        $this->assertSame('127.0.0.0', $row->ip_address);
    }

    #[Test]
    public function retention_counts_first_and_changes_only_with_apply(): void
    {
        DB::table('client_error_logs')->insert(['message' => 'x', 'created_at' => now()->subDays(40), 'updated_at' => now()]);

        $this->artisan('privacy:prune-logs')->assertSuccessful();
        $this->assertSame(1, DB::table('client_error_logs')->count());

        $this->artisan('privacy:prune-logs', ['--apply' => true])->assertSuccessful();
        $this->assertSame(0, DB::table('client_error_logs')->count());
    }

    #[Test]
    public function the_national_id_migration_is_not_run_by_a_deploy(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('memberships', 'national_id_encrypted'));
        $this->assertSame('41.33.12.0', PiiMask::ip('41.33.12.99'));
    }
}
