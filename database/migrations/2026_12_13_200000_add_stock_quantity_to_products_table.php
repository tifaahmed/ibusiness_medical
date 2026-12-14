<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Stock on hand per product. NULL = the store does not track this product's stock (nothing changes for existing rows). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('products', 'stock_quantity')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('stock_quantity')->nullable()->after('cost_price');
        });
    }

    public function down(): void
    {
        // Additive only: the column is kept (it may hold stock the stores entered).
    }
};
