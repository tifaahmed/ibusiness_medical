<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Additive only: a nullable list of merchant permissions per (store, user).
 * NULL = "the role's defaults" (what every existing owner/manager row already had),
 * so no existing row changes behaviour. Roles are plain strings, widened in code
 * to super_admin | owner | manager | staff.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('store_user') || Schema::hasColumn('store_user', 'permissions')) {
            return;
        }

        Schema::table('store_user', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        // Intentionally empty: never drop a column that may hold data.
    }
};
