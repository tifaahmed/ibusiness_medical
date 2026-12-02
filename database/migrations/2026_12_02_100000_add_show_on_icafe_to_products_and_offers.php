<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * "Show on the iCafe site": an admin ticks it per product / offer. Additive only —
 * a nullable-by-default boolean (false), nothing is dropped or rewritten.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['products', 'offers'] as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'show_on_icafe')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->boolean('show_on_icafe')->default(false)->index();
                });
            }
        }
    }

    public function down(): void
    {
        // Intentionally empty: never drop a column on a table that holds data (see AGENTS.md).
    }
};
