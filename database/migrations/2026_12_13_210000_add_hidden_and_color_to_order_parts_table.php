<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The store's own tidy-up of its orders list: hide an order from the list (never deleted) and give its row a colour. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_parts', function (Blueprint $table) {
            if (! Schema::hasColumn('order_parts', 'hidden_at')) {
                $table->timestamp('hidden_at')->nullable();
            }
            if (! Schema::hasColumn('order_parts', 'row_color')) {
                $table->string('row_color', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Additive only: the columns are kept.
    }
};
