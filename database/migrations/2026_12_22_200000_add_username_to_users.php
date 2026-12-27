<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Additive only: an optional sign-in name for merchant staff (the merchant mobile app signs in by username, email or phone). */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'username')) {
            return;
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('phone');
        });
    }

    public function down(): void
    {
        // Intentionally empty: migrations here are additive only (no column is ever dropped).
    }
};
