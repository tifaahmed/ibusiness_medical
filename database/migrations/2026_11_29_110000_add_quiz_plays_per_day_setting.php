<?php

use App\Models\Setting;
use App\Support\LoyaltyPoints;
use Illuminate\Database\Migrations\Migration;

/** Plays a day per quiz section become an admin setting. Seeded with the figure in force now. ADD ONLY. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Setting::query()->where('slug', LoyaltyPoints::PLAYS_PER_DAY)->exists()) {
            Setting::query()->create([
                'slug' => LoyaltyPoints::PLAYS_PER_DAY,
                'name' => ['en' => 'Quiz: plays a day for each section (at least 1)', 'ar' => 'اللعبة: عدد المحاولات في اليوم لكل قسم (أقل حاجة 1)'],
                'value' => (string) max(1, (int) config('loyalty.quiz.plays_per_day', 1)),
                'value_type' => Setting::TYPE_NUMBER,
            ]);
        }
    }

    public function down(): void
    {
        // Intentionally empty: an admin may have changed the value.
    }
};
