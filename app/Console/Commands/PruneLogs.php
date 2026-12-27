<?php

namespace App\Console\Commands;

use App\Support\PiiMask;
use App\Support\VisitUrl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Retention: page and screen visits are kept 90 days, and old website rows lose identity and position; app crash reports are kept 30 days; payment and audit logs are kept, with phones masked after 90 days.
 * It changes data for good, so it only counts unless `--apply` is given, and it is scheduled only when
 * `privacy.prune_logs` is on. Take a database backup before switching it on.
 */
class PruneLogs extends Command
{
    protected $signature = 'privacy:prune-logs {--apply : Delete and mask; without it only counts are shown}';

    protected $description = 'Delete old visits and client error reports, strip identity from website visits, mask phones in old logs';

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

        $this->visits($apply);

        return self::SUCCESS;
    }

    private function visits(bool $apply): void
    {
        $cutoff = now()->subDays(90);

        $old = DB::table('page_visits')->where('visited_at', '<', $cutoff);
        $this->line('page_visits older than 90 days: '.($apply ? $old->delete() : $old->count()));
        $gone = DB::table('visitors')->where(fn ($q) => $q->where('last_seen_at', '<', $cutoff)
            ->orWhere(fn ($q) => $q->whereNull('last_seen_at')->where('created_at', '<', $cutoff)));
        $this->line('visitors not seen for 90 days: '.($apply ? $gone->delete() : $gone->count()));

        // The iPhone app's screens are no longer stored at all; remove what was recorded before.
        $ios = DB::table('page_visits')->where('source', 'ios');
        $this->line('iPhone app screen visits: '.($apply ? $ios->delete() : $ios->count()));
        $iosVisitors = DB::table('visitors')->where('source', 'ios');
        $this->line('iPhone app visitors: '.($apply ? $iosVisitors->delete() : $iosVisitors->count()));

        // Website rows written before visits stopped carrying who and where.
        $identity = ['name', 'phone', 'email', 'user_id', 'membership_id', 'latitude', 'longitude', 'location_accuracy', 'location_at', 'governorate_id', 'city_id', 'governorate_name', 'city_name', 'identified_at'];
        $visitors = DB::table('visitors')->where('source', 'web')->where(function ($q) use ($identity) {
            foreach ($identity as $column) {
                $q->orWhereNotNull($column);
            }
        });
        $this->line('website visitors with identity or position: '.($apply ? $visitors->update(array_fill_keys($identity, null)) : $visitors->count()));

        $visitColumns = ['user_id', 'latitude', 'longitude', 'governorate_id', 'city_id'];
        $visits = DB::table('page_visits')->where('source', 'web')->where(function ($q) use ($visitColumns) {
            foreach ($visitColumns as $column) {
                $q->orWhereNotNull($column);
            }
        });
        $this->line('website visits with account or position: '.($apply ? $visits->update(array_fill_keys($visitColumns, null)) : $visits->count()));

        $changed = 0;
        DB::table('page_visits')->where(fn ($q) => $q->where('url', 'like', '%lat=%')->orWhere('url', 'like', '%lng=%')
            ->orWhere('referrer', 'like', '%lat=%')->orWhere('referrer', 'like', '%lng=%'))
            ->select(['id', 'url', 'referrer'])->chunkById(500, function ($rows) use ($apply, &$changed) {
                foreach ($rows as $row) {
                    $update = ['url' => VisitUrl::withoutCoordinates($row->url), 'referrer' => VisitUrl::withoutCoordinates($row->referrer)];
                    if ($update['url'] === $row->url && $update['referrer'] === $row->referrer) {
                        continue;
                    }
                    $changed++;
                    if ($apply) {
                        DB::table('page_visits')->where('id', $row->id)->update($update);
                    }
                }
            });
        $this->line("visit addresses with coordinates: $changed");
    }
}
