<?php

use App\Models\Setting;
use App\Support\SiteSettings;
use Illuminate\Database\Migrations\Migration;

/**
 * Owner decision 2026-11-28: tapping "share" earns no extra quiz play — only a friend REGISTERING with the code does
 * (`quiz_referral_refills_per_day`). Changes one setting value; the refill rows already booked are kept.
 */
return new class extends Migration
{
    public function up(): void
    {
        Setting::query()->where('slug', 'quiz_share_refills_per_day')->get()->each(fn (Setting $s) => $s->update(['value' => '0']));
        SiteSettings::forget();
    }

    public function down(): void
    {
        Setting::query()->where('slug', 'quiz_share_refills_per_day')->get()->each(fn (Setting $s) => $s->update(['value' => '1']));
        SiteSettings::forget();
    }
};
