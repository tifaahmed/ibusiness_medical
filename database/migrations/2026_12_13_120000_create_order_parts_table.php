<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Additive only. One row per (order, store): the part of an order that ONE store fulfils, with its own
 * order / delivery / payment status. `orders` keeps its columns — they now hold the overall state, derived
 * from the parts (see App\Support\OrderParts) — so the website, the app, Paymob and the admin keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('order_parts')) {
            return;
        }

        Schema::create('order_parts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->unsignedBigInteger('store_id');
            $table->json('store_name')->nullable(); // archived, like order_products
            $table->string('order_status', 20)->default('pending');   // pending|success|failed
            $table->string('delivery_status', 20)->default('pending'); // pending|processing|on-delivery|completed
            $table->string('payment_status', 20)->default('pending');  // pending|accepted|rejected|canceled|refunded
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->unsignedInteger('items_count')->default(0);
            $table->string('courier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'store_id']);
            $table->index(['store_id', 'order_status']);
        });
    }

    public function down(): void
    {
        // Intentionally empty: never drop a table that may hold data.
    }
};
