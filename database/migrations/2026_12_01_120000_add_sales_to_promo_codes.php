<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The sales rep a promo code belongs to (2026-12-01). ADDS one nullable column. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('promo_codes', 'sales_id')) {
            Schema::table('promo_codes', fn (Blueprint $table) => $table->unsignedBigInteger('sales_id')->nullable()->index());
        }
    }

    public function down(): void
    {
        // Left in place: dropping it would forget which rep each code belongs to.
    }
};
