<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The cached soft cards still carry the «صالح إلى» words the renderer no longer prints. Only the pointer to the
     * cached picture is cleared (no row or file is removed), so each card is drawn again on its next view.
     */
    public function up(): void
    {
        DB::table('membership_cards')->where('mode', 'soft')->whereNotNull('generated_image_path')->update(['generated_image_path' => null]);
    }

    public function down(): void
    {
        // Nothing to restore: the pictures are redrawn on demand.
    }
};
