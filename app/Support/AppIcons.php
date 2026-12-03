<?php

namespace App\Support;

/** The app's floating icons, each with its own switch in /admin/setting. Defaults keep what members saw when the switches arrived. */
final class AppIcons
{
    public const REFER_PROVIDER = 'app_icon_refer_provider';

    public const WHATSAPP = 'app_icon_whatsapp';

    /** @return array{refer_provider: bool, whatsapp: bool} */
    public static function current(): array
    {
        return [
            'refer_provider' => (bool) SiteSettings::get(self::REFER_PROVIDER, false),
            'whatsapp' => (bool) SiteSettings::get(self::WHATSAPP, true),
        ];
    }
}
