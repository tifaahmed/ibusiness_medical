<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Which printed sheets of a card batch were printed ("done printing" pressed). Additive only; a row is never deleted, taking one back stamps undone_at. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('membership_card_print_marks')) {
            return;
        }
        Schema::create('membership_card_print_marks', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('membership_card_id')->index();
            $t->string('run_id', 36)->index(); // one "done printing" press = one file = one run
            $t->string('mode', 20); // both | fronts | flipped | mirror
            $t->unsignedInteger('sheet_no'); // 1-based A4 sheet of the batch
            $t->string('from_number', 40)->nullable(); // first / last card on that sheet when it was marked
            $t->string('to_number', 40)->nullable();
            $t->foreignId('printed_by')->nullable()->index();
            $t->timestamp('printed_at')->nullable();
            $t->foreignId('undone_by')->nullable();
            $t->timestamp('undone_at')->nullable()->index();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        // Intentionally empty: never drop a table that holds the printing record.
    }
};
