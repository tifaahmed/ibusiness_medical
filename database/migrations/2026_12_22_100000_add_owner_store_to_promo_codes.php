<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Store coupons (2026-12-22). ADDS two columns: the store that owns a promo code (null = the administration's own code)
 * and the lock the administration puts on a store's code so the store cannot switch it back on.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('promo_codes', 'owner_store_id')) {
            Schema::table('promo_codes', fn (Blueprint $table) => $table->unsignedBigInteger('owner_store_id')->nullable()->index());
        }
        if (! Schema::hasColumn('promo_codes', 'locked_by_admin')) {
            Schema::table('promo_codes', fn (Blueprint $table) => $table->boolean('locked_by_admin')->default(false));
        }
    }

    public function down(): void
    {
        // Left in place: dropping the owner would turn every store coupon into a site-wide one.
    }
};
