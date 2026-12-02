<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Member password sign-in (2026-12-01). ADDS one nullable column. NULL = the stored password was never chosen for member
 * sign-in (imports and quick-adds wrote the card number or a random string), so it must not open the app or the website.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'password_set_at')) {
            Schema::table('users', fn (Blueprint $table) => $table->timestamp('password_set_at')->nullable());
        }
    }

    public function down(): void
    {
        // Left in place: dropping it would forget which members chose a password.
    }
};
