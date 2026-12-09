<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Cards per A4 page chosen for ONE batch (8 or 10). NULL = follow the print-sheet layout, as every older batch does. Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('membership_card_patches', 'per_page')) {
            return;
        }
        Schema::table('membership_card_patches', function (Blueprint $t) {
            $t->unsignedTinyInteger('per_page')->nullable();
        });
    }

    public function down(): void
    {
        // Intentionally empty: never drop a column that may hold data.
    }
};
