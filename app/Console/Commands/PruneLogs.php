<?php

namespace App\Console\Commands;

use App\Support\PiiMask;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Retention: app crash reports are kept 30 days; payment and audit logs are kept, with phones masked after 90 days.
 * It changes data for good, so it only counts unless `--apply` is given, and it is scheduled only when
 * `privacy.prune_logs` is on. Take a database backup before switching it on.
 */
class PruneLogs extends Command
{
    protected $signature = 'privacy:prune-logs {--apply : Delete and mask; without it only counts are shown}';

    protected $description = 'Delete old client error reports and mask phones in old payment and audit logs';

    public const TABLES = [
        'order_payment_logs' => ['url', 'request_body', 'response_body', 'error_message'],
        'admin_user_logs' => ['old_values', 'new_values'],
        'member_logs' => ['old_values', 'new_values'],
        'order_logs' => ['old_values', 'new_values'],
        'store_staff_logs' => ['old_values', 'new_values'],
    ];

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');

        $old = DB::table('client_error_logs')->where('created_at', '<', now()->subDays(30));
        $this->line('client_error_logs older than 30 days: '.($apply ? $old->delete() : $old->count()));

        foreach (self::TABLES as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $changed = 0;
            DB::table($table)->where('created_at', '<', now()->subDays(90))->select(['id', ...$columns])->chunkById(200, function ($rows) use ($table, $columns, $apply, &$changed) {
                foreach ($rows as $row) {
                    $update = [];
                    foreach ($columns as $column) {
                        if (is_string($row->$column) && ($masked = PiiMask::phones($row->$column)) !== $row->$column) {
                            $update[$column] = $masked;
                        }
                    }
                    if ($update !== []) {
                        $changed++;
                        if ($apply) {
                            DB::table($table)->where('id', $row->id)->update($update);
                        }
                    }
                }
            });
            $this->line("$table rows with old phones: $changed");
        }

        return self::SUCCESS;
    }
}
