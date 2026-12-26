<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What is left of a phone after its owner erased the account: a keyed hash, so one phone still gets one free trial. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erased_phones', function (Blueprint $table) {
            $table->id();
            $table->char('phone_hash', 64)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erased_phones');
    }
};
