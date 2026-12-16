<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The rest of what ABS gives for a store's warehouse, typed by the admin on the store form. Additive only.
 * Unused since the same day (the owner had the fields removed from the form); kept so no data is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->unsignedBigInteger('abs_contact_id')->nullable()->after('abs_location_label');
            $table->unsignedBigInteger('abs_city_id')->nullable()->after('abs_contact_id');
            $table->unsignedBigInteger('abs_district_id')->nullable()->after('abs_city_id');
            $table->string('abs_sub_account_id', 64)->nullable()->after('abs_district_id');
        });
    }

    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['abs_contact_id', 'abs_city_id', 'abs_district_id', 'abs_sub_account_id']);
        });
    }
};
