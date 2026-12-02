<?php

use App\Models\Setting;
use App\Support\AppIcons;
use App\Support\SiteSettings;
use Illuminate\Database\Migrations\Migration;

/** Show / hide the app's two floating icons (2026-12-01). ADDS two settings: recommend-a-provider OFF, WhatsApp ON. */
return new class extends Migration
{
    public function up(): void
    {
        $rows = [
            AppIcons::REFER_PROVIDER => [false, ['en' => 'App: show the floating «recommend a provider» icon', 'ar' => 'التطبيق: إظهار الأيقونة الثابتة «رشّح مقدم خدمة»']],
            AppIcons::WHATSAPP => [true, ['en' => 'App: show the floating WhatsApp icon', 'ar' => 'التطبيق: إظهار أيقونة الواتساب الثابتة']],
        ];

        foreach ($rows as $slug => [$value, $name]) {
            if (SiteSettings::get($slug) === null) {
                SiteSettings::put($slug, $value, Setting::TYPE_BOOLEAN, $name);
            }
        }
    }

    public function down(): void {}
};
