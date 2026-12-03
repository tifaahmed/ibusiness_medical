<?php

use App\Models\Setting;
use App\Support\MemberTransfers;
use App\Support\SiteSettings;
use Illuminate\Database\Migrations\Migration;

/** Points sharing: family only, or anyone (2026-12-01). ADDS one setting, OFF so nothing changes for members. */
return new class extends Migration
{
    public function up(): void
    {
        if (SiteSettings::get(MemberTransfers::POINTS_FAMILY_ONLY) === null) {
            SiteSettings::put(MemberTransfers::POINTS_FAMILY_ONLY, false, Setting::TYPE_BOOLEAN, [
                'en' => 'Sharing loyalty POINTS: family members only (off = with any member)',
                'ar' => 'مشاركة نقاط الولاء: بين أفراد الأسرة بس (لو مقفول = مع أي عضو)',
            ]);
        }
    }

    public function down(): void {}
};
