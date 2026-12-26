<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NOT run by `php artisan migrate` (it is outside database/migrations on purpose). Adds the columns only; see README.md here.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['memberships', 'trial_claims'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                if (! Schema::hasColumn($name, 'national_id_encrypted')) {
                    $table->text('national_id_encrypted')->nullable();
                    $table->string('national_id_hash', 64)->nullable()->index();
                }
            });
        }
    }

    public function down(): void
    {
        // Additive only: nothing is dropped.
    }
};
