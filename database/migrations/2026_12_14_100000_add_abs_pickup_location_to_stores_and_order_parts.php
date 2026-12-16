<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * ABS shipping per store. Add-only.
 *
 * - stores.abs_location_id / abs_location_label: the store's own warehouse in ABS (the pickup location a courier
 *   collects from). The label is a snapshot of the address the ABS portal shows, so the store can read it in its own
 *   dashboard without us calling ABS on every page. Entered by the admin only; the store cannot change it.
 * - order_parts.abs_awb / abs_shipped_at: an order with several stores is booked parcel by parcel, one AWB per store.
 * - order_parts.courier_requested_at: the store asked for a courier; the admin is told and confirms the booking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->unsignedBigInteger('abs_location_id')->nullable()->after('shipping_group_id');
            $table->string('abs_location_label', 500)->nullable()->after('abs_location_id');
        });

        Schema::table('order_parts', function (Blueprint $table) {
            $table->string('abs_awb')->nullable()->unique();
            $table->timestamp('abs_shipped_at')->nullable();
            $table->timestamp('courier_requested_at')->nullable();
        });
    }

    public function down(): void
    {
        // Add-only release: nothing is dropped.
    }
};
