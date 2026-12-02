<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* "Show on the iCafe site" for product categories (product_types). Additive only: boolean, default false. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_types') && ! Schema::hasColumn('product_types', 'show_on_icafe')) {
            Schema::table('product_types', function (Blueprint $t) {
                $t->boolean('show_on_icafe')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        // Intentionally empty: never drop a column on a table that holds data (see AGENTS.md).
    }
};
