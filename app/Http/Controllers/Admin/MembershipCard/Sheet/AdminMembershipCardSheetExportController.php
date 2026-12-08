<?php

namespace App\Http\Controllers\Admin\MembershipCard\Sheet;

use App\Http\Controllers\Concerns\ScopesByMembershipCardCreator;
use App\Http\Controllers\Controller as BaseController;
use App\Models\MembershipCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Test exports of the print sheet. The browser sends the layout on screen; when it differs from the last export, the PDF it
 * built is kept in a private folder on the server (never public, it carries member numbers). When nothing has changed, the
 * last export is shown again and no PDF is built. Nothing here changes the saved layout, the batch or any member.
 *
 * Each batch's folder holds the PDFs plus `latest.json`: the fingerprint of the inputs the newest PDF was built from.
 */
class AdminMembershipCardSheetExportController extends BaseController
{
    use ScopesByMembershipCardCreator;

    /** Folder under storage/app/private, one sub-folder per batch. */
    private const ROOT = 'sheet-exports';
    private const LATEST = 'latest.json';

    /** The last export, if the inputs it was built from are exactly these. Builds nothing. */
    public function check(Request $request, MembershipCard $card): JsonResponse
    {
        $this->assertCanManageCard($card);

        $request->validate(['inputs' => ['required', 'string', 'max:200000']]);

        $latest = $this->latest($card);
        $fingerprint = hash('sha256', $request->string('inputs')->toString());

        if ($latest && $latest['fingerprint'] === $fingerprint && Storage::disk('local')->exists($this->relative($card, $latest['name']))) {
            return response()->json(['matched' => true, 'export' => $this->describe($card, $latest, reused: true)]);
        }

        return response()->json(['matched' => false]);
    }

    /** Keep a new PDF, built from `inputs`, and make it the latest export. */
    public function store(Request $request, MembershipCard $card): JsonResponse
    {
        $this->assertCanManageCard($card);

        $request->validate([
            'inputs' => ['required', 'string', 'max:200000'],
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:51200'],
        ]);

        $folder = self::ROOT.'/batch-'.$card->id;
        $name = 'sheet-test-'.now()->format('Ymd-His').'-'.substr(bin2hex(random_bytes(3)), 0, 6).'.pdf';
        $fingerprint = hash('sha256', $request->string('inputs')->toString());

        try {
            $request->file('pdf')->storeAs($folder, $name, ['disk' => 'local']);
            $latest = ['fingerprint' => $fingerprint, 'name' => $name, 'created_at' => now()->toIso8601String()];
            Storage::disk('local')->put($folder.'/'.self::LATEST, json_encode($latest, JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {
            Log::error('Failed to save a sheet test export', [
                'card_id' => $card->id,
                'error_message' => $e->getMessage(),
                'error_trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['message' => 'Could not save the test PDF on the server.'], 500);
        }

        Log::info('Sheet test export saved', ['card_id' => $card->id, 'name' => $name, 'by' => $request->user()?->id]);

        return response()->json(['matched' => true, 'export' => $this->describe($card, $latest, reused: false)], 201);
    }

    public function file(Request $request, MembershipCard $card, string $name): BinaryFileResponse
    {
        $this->assertCanManageCard($card);

        // A plain file name only: nothing may reach outside this batch's folder.
        abort_unless(preg_match('/^sheet-test-[0-9]{8}-[0-9]{6}-[a-f0-9]{6}\.pdf$/', $name) === 1, 404);

        $relative = $this->relative($card, $name);
        abort_unless(Storage::disk('local')->exists($relative), 404);

        $path = Storage::disk('local')->path($relative);

        return $request->boolean('download')
            ? response()->download($path, $name, ['Content-Type' => 'application/pdf'])
            : response()->file($path, ['Content-Type' => 'application/pdf']);
    }

    /** @return array{fingerprint: string, name: string, created_at: string}|null */
    private function latest(MembershipCard $card): ?array
    {
        $file = self::ROOT.'/batch-'.$card->id.'/'.self::LATEST;
        if (! Storage::disk('local')->exists($file)) {
            return null;
        }

        $data = json_decode((string) Storage::disk('local')->get($file), true);

        return is_array($data) && isset($data['fingerprint'], $data['name']) ? $data : null;
    }

    private function relative(MembershipCard $card, string $name): string
    {
        return self::ROOT.'/batch-'.$card->id.'/'.$name;
    }

    private function describe(MembershipCard $card, array $latest, bool $reused): array
    {
        $folder = self::ROOT.'/batch-'.$card->id;
        $relative = $this->relative($card, $latest['name']);

        return [
            'name' => $latest['name'],
            'folder' => Storage::disk('local')->path($folder),
            'path' => Storage::disk('local')->path($relative),
            'created_at' => $latest['created_at'] ?? null,
            'reused' => $reused,
            'url' => route('admin.membership-card-patches.sheet-exports.file', [$card->id, $latest['name']]),
            'download_url' => route('admin.membership-card-patches.sheet-exports.file', [$card->id, $latest['name'], 'download' => 1]),
        ];
    }
}
