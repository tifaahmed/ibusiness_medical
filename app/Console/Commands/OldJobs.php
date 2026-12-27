<?php

namespace App\Console\Commands;

use App\Models\Membership;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * The jobs that piled up while no queue worker ran. They are NEVER run: this counts them, backs them up and deletes the
 * named types. `check` says whether any member data is only in them.
 */
class OldJobs extends Command
{
    protected $signature = 'jobs:old {action : report | backup | check | purge} {--type=* : job class name, e.g. SendMembershipNotificationJob} {--apply : purge really deletes}';

    protected $description = 'Report, back up, check or delete the old queued jobs (never runs them)';

    public function handle(): int
    {
        return match ($this->argument('action')) {
            'report' => $this->report(),
            'backup' => $this->backup(),
            'check' => $this->check(),
            'purge' => $this->purge(),
            default => self::INVALID,
        };
    }

    private function refusal(array $types): ?string
    {
        return null;
    }

    /** Only the deferred member form carries data of its own (relatives, photo); the others carry ids and send e-mail. */
    private function check(): int
    {
        $jobs = $relatives = $missing = $gone = 0;
        $members = [];

        DB::table('jobs')->select(['id', 'payload'])->orderBy('id')->chunkById(500, function ($rows) use (&$jobs, &$relatives, &$missing, &$gone, &$members) {
            foreach ($rows as $row) {
                if (class_basename($this->typeOf($row->payload)) !== 'ProcessMembershipSecondaryDataJob') {
                    continue;
                }

                $jobs++;
                $job = $this->properties($row->payload);
                $card = Membership::withTrashed()->find($job['membershipId'] ?? 0);
                $typed = array_filter((array) ($job['familyMembersData'] ?? []), fn ($r) => filled($r['name'] ?? null));
                $relatives += count($typed);

                if (! $card) {
                    $gone++;

                    continue;
                }

                $names = Membership::withTrashed()->where('parent_membership_id', $card->id)->with('user:id,name')->get()
                    ->map(fn ($m) => mb_strtolower(trim((string) $m->user?->name)));

                foreach ($typed as $relative) {
                    $name = mb_strtolower(trim($relative['name']));
                    if (! $names->contains(fn ($have) => $have === $name || str_starts_with($have, $name.' '))) {
                        $missing++;
                        $members[$card->id] = true;
                    }
                }
            }
        });

        $this->info("Deferred member-form jobs: $jobs. Relatives typed in them: $relatives. Not found on the card: $missing. Cards no longer there: $gone.");

        if ($members !== []) {
            $this->line('Membership ids to check by hand: '.implode(', ', array_keys($members)));
        }

        return self::SUCCESS;
    }

    private function folder(): string
    {
        $folder = storage_path('app/private/old-jobs');
        File::ensureDirectoryExists($folder, 0700);
        chmod($folder, 0700);

        return $folder;
    }

    /** Both job tables as gzipped JSON lines, readable by the owner of the files only. */
    private function backup(): int
    {
        $before = umask(0077);

        try {
            foreach (['jobs', 'failed_jobs'] as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                $path = $this->folder()."/{$table}-".now()->format('Y-m-d-His').'.jsonl.gz';
                $out = gzopen($path, 'w9');
                $written = 0;

                DB::table($table)->orderBy('id')->chunkById(500, function ($rows) use ($out, &$written) {
                    foreach ($rows as $row) {
                        gzwrite($out, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                        $written++;
                    }
                });
                gzclose($out);
                chmod($path, 0600);

                $read = 0;
                $in = gzopen($path, 'r');
                while (($line = gzgets($in)) !== false) {
                    $read += str_ends_with($line, "\n") ? 1 : 0;
                }
                gzclose($in);

                if ($read !== $written) {
                    $this->error("$table: wrote $written rows but read back $read. Do not delete anything.");

                    return self::FAILURE;
                }

                $this->info("$table: $written rows -> $path");
            }
        } finally {
            umask($before);
        }

        return self::SUCCESS;
    }

    private function backedUpToday(): bool
    {
        foreach (File::glob($this->folder().'/jobs-*.jsonl.gz') as $file) {
            if (filemtime($file) > now()->subDay()->getTimestamp()) {
                return true;
            }
        }

        return false;
    }

    /** @return array<string, array{count: int, from: int, to: int}> */
    private function byType(): array
    {
        $types = [];

        DB::table('jobs')->select(['id', 'payload', 'created_at'])->orderBy('id')->chunkById(1000, function ($rows) use (&$types) {
            foreach ($rows as $row) {
                $type = $this->typeOf($row->payload);
                $types[$type] ??= ['count' => 0, 'from' => $row->created_at, 'to' => $row->created_at];
                $types[$type]['count']++;
                $types[$type]['from'] = min($types[$type]['from'], $row->created_at);
                $types[$type]['to'] = max($types[$type]['to'], $row->created_at);
            }
        });

        return $types;
    }

    private function typeOf(string $payload): string
    {
        return (string) (json_decode($payload, true)['displayName'] ?? 'unknown');
    }

    /** The job's own properties, read without building any class (an old job's code may have changed since). */
    private function properties(string $payload): array
    {
        $command = json_decode($payload, true)['data']['command'] ?? null;
        $job = is_string($command) ? @unserialize($command, ['allowed_classes' => false]) : false;

        return $job ? (array) $job : [];
    }

    private function report(): int
    {
        $rows = [];
        foreach ($this->byType() as $type => $t) {
            $rows[] = [$type, $t['count'], date('Y-m-d', $t['from']), date('Y-m-d', $t['to'])];
        }
        $this->table(['job type', 'count', 'oldest', 'newest'], $rows);

        return self::SUCCESS;
    }

    /** Dry run unless --apply. Deletes only the named types, and only after today's backup. */
    private function purge(): int
    {
        $types = (array) $this->option('type');

        if ($types === []) {
            $this->error('Name the job types with --type= (see: jobs:old report).');

            return self::FAILURE;
        }

        if ($this->option('apply') && ! $this->backedUpToday()) {
            $this->error('No backup from the last 24 hours. Run: jobs:old backup');

            return self::FAILURE;
        }

        if ($this->option('apply') && ($refusal = $this->refusal($types)) !== null) {
            $this->error($refusal);

            return self::FAILURE;
        }

        $found = 0;
        DB::table('jobs')->select(['id', 'payload'])->orderBy('id')->chunkById(1000, function ($rows) use ($types, &$found) {
            $ids = $rows->filter(fn ($row) => in_array(class_basename($this->typeOf($row->payload)), $types, true))->pluck('id');
            $found += $ids->count();

            if ($this->option('apply') && $ids->isNotEmpty()) {
                DB::table('jobs')->whereIn('id', $ids)->delete();
            }
        });

        $this->info($this->option('apply') ? "Deleted $found job(s)." : "Dry run: $found job(s) would be deleted. Add --apply.");

        return self::SUCCESS;
    }
}
