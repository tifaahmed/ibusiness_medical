<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per relative: free or paid, the plan staff chose and their own monthly / yearly price (owner decision 2026-11-29).
 * Only adds nullable columns: NULL everywhere = the relative behaves exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        $add = [
            'relative_fee_type' => fn (Blueprint $t) => $t->string('relative_fee_type', 10)->nullable(),
            'relative_fee_plan' => fn (Blueprint $t) => $t->string('relative_fee_plan', 10)->nullable(),
            'relative_monthly_price' => fn (Blueprint $t) => $t->decimal('relative_monthly_price', 10, 2)->nullable(),
            'relative_year_price' => fn (Blueprint $t) => $t->decimal('relative_year_price', 10, 2)->nullable(),
        ];

        foreach ($add as $column => $definition) {
            if (! Schema::hasColumn('memberships', $column)) {
                Schema::table('memberships', fn (Blueprint $table) => $definition($table));
            }
        }
    }

    public function down(): void
    {
        foreach (['relative_fee_type', 'relative_fee_plan', 'relative_monthly_price', 'relative_year_price'] as $column) {
            if (Schema::hasColumn('memberships', $column)) {
                Schema::table('memberships', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
