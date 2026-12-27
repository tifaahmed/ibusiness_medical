<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Card pictures made before 2026-12 carry guessable names (`cards/card-<id>-<time>.png`) in the public folder, and they
 * show the holder's name. This gives each one a random name and moves the old file out of the public folder, into
 * `storage/app/private/cards-retired`. Nothing is deleted. Without `--apply` it only counts.
 */
class SecureCardFiles extends Command
{
    protected $signature = 'cards:secure-files {--apply : Rename and move; without it only counts are shown}
        {--restore= : Put back what a run moved, from its manifest (path on the local disk)}';

    protected $description = 'Give old public card pictures random names';

    /** A safe name ends in 32 random characters; `cards/backs/` holds shared artwork with nobody\'s name on it. */
    private const SAFE = '#^cards/card-\d+(?:-back)?-[A-Za-z0-9]{32}\.png$#';

    private const COLUMNS = ['generated_image_path', 'generated_back_image_path'];

    public function handle(): int
    {
        if (($manifest = $this->option('restore')) !== null) {
            return $this->restore((string) $manifest);
        }

        $apply = (bool) $this->option('apply');
        $public = Storage::disk('public');
        $local = Storage::disk('local');
        $run = 'cards-retired/'.now()->format('Ymd-His');
        $moved = [];
        $failed = 0;

        $files = collect($public->files('cards'))->reject(fn (string $path) => preg_match(self::SAFE, $path));

        foreach ($files as $old) {
            $rows = [];
            foreach (self::COLUMNS as $column) {
                foreach (DB::table('membership_cards')->where($column, $old)->pluck('id') as $id) {
                    $rows[] = [$id, $column];
                }
            }
            if (! $apply) {
                $moved[] = [$old, $rows === [] ? '' : 'renamed', $rows];

                continue;
            }

            preg_match('#^cards/card-(\d+)(-back)?-#', $old, $m);
            $new = $rows === [] ? '' : 'cards/card-'.($m[1] ?? '0').($m[2] ?? '').'-'.Str::random(32).'.png';

            if (! $local->put($run.'/'.basename($old), $public->get($old)) || ($new !== '' && ! $public->copy($old, $new))) {
                $this->error("Could not copy $old: left where it is.");
                $failed++;

                continue;
            }
            foreach ($rows as [$id, $column]) {
                DB::table('membership_cards')->where('id', $id)->update([$column => $new]);
            }
            $public->delete($old);
            $moved[] = [$old, $new, $rows];
        }

        $used = collect($moved)->filter(fn (array $row) => $row[2] !== [])->count();
        $this->line('Public card files with a guessable name: '.count($moved)." ($used in use, ".(count($moved) - $used).' orphaned).');

        if (! $apply) {
            $this->line('Dry run. Nothing changed. Use --apply after a backup.');

            return self::SUCCESS;
        }

        $local->put($run.'/manifest.json', (string) json_encode($moved));
        $this->line("Moved. Manifest: $run/manifest.json".($failed ? " ($failed failed)" : ''));

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function restore(string $manifest): int
    {
        $local = Storage::disk('local');
        $public = Storage::disk('public');

        if (! $local->exists($manifest)) {
            $this->error('No such manifest.');

            return self::FAILURE;
        }

        foreach (json_decode((string) $local->get($manifest), true) as [$old, $new, $rows]) {
            $public->put($old, $local->get(dirname($manifest).'/'.basename($old)));
            foreach ($rows as [$id, $column]) {
                // Only a row still pointing at the renamed file: a card drawn again since keeps its new picture.
                DB::table('membership_cards')->where('id', $id)->where($column, $new)->update([$column => $old]);
            }
        }
        $this->line('Restored.');

        return self::SUCCESS;
    }
}
