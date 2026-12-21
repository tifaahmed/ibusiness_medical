<?php

namespace App\Console\Commands;

use App\Support\CardNumber;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Numbers saved with dashes / spaces / Arabic digits become plain digits. Shows what it would do unless `--apply`;
 * the old values are written to storage first; a number another card already holds is reported and left alone.
 */
class CleanCardNumbers extends Command
{
    protected $signature = 'cards:clean-numbers {--apply : write the changes (without it nothing is changed)}';

    protected $description = 'Strip non-digits from stored membership and card numbers';

    public function handle(): int
    {
        $changes = [];

        foreach ([['memberships', 'membership_number'], ['memberships', 'slug'], ['member_extra_cards', 'card_number']] as [$table, $column]) {
            foreach (DB::table($table)->whereNotNull($column)->orderBy('id')->select('id', $column)->cursor() as $row) {
                $old = (string) $row->{$column};
                $new = CardNumber::clean($old);

                if ($new === $old) {
                    continue;
                }

                if ($this->taken($table, $column, (int) $row->id, $new)) {
                    $this->warn("SKIPPED {$table}#{$row->id} {$column}: [{$old}] -> {$new} is held by another card. Fix by hand.");

                    continue;
                }

                $this->line("{$table}#{$row->id} {$column}: [{$old}] -> {$new}");
                $changes[] = compact('table', 'column', 'old', 'new') + ['id' => (int) $row->id];
            }
        }

        if ($changes === [] || ! $this->option('apply')) {
            $this->info(count($changes).' to change. '.($changes === [] ? '' : 'Nothing was written; run again with --apply.'));

            return self::SUCCESS;
        }

        $backup = 'card-number-cleanup/'.now()->format('Ymd-His').'.json';

        if (! Storage::disk('local')->put($backup, json_encode($changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
            $this->error('The backup file could not be written, so nothing was changed.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($changes): void {
            foreach ($changes as $change) {
                DB::table($change['table'])->where('id', $change['id'])->update([$change['column'] => $change['new']]);
            }
        });

        Log::info('Card numbers cleaned.', ['count' => count($changes), 'backup' => $backup]);
        $this->info(count($changes)." changed. Old values: {$backup} (local disk).");

        return self::SUCCESS;
    }

    private function taken(string $table, string $column, int $id, string $number): bool
    {
        if ($table === 'member_extra_cards') {
            $own = DB::table($table)->where('id', $id)->value('membership_id');

            return DB::table('memberships')->where('id', '!=', $own)->where(fn ($q) => $q->where('membership_number', $number)->orWhere('slug', $number))->exists()
                || DB::table($table)->where('membership_id', '!=', $own)->where('card_number', $number)->exists();
        }

        return DB::table($table)->where('id', '!=', $id)->where($column, $number)->exists();
    }
}
