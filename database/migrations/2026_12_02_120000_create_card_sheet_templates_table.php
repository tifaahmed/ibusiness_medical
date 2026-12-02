<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Named presets of the A4 print-sheet layout (card sizes + position/size of every card + cut lines + pin). Additive only. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('card_sheet_templates')) {
            return;
        }
        Schema::create('card_sheet_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->json('layout'); // normalized sheet + 'print' sizes
            $t->foreignId('created_by')->nullable()->index();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        // Intentionally empty: never drop a table that may hold saved layouts.
    }
};
