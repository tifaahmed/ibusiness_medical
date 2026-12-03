<?php

namespace App\Support;

use App\Enums\CardTemplate\CardTemplateStatusEnum;
use App\Models\CardTemplate;
use App\Models\MembershipCard;

/**
 * The card design every membership card PATCH (batch) is printed with, controlled from one place.
 *
 * - The DEFAULT per status (no partner / with partner) is what a NEW batch starts with. Stored in the settings as
 *   `patch_default_template_<status>` (a physical design id). Nothing set = the old rule (the newest physical design of
 *   that status).
 * - Moving every batch from one design to another is a plain update of `membership_card_patches.card_template_id`.
 *   A single batch can still be switched on its own page, and that is never undone by a move.
 */
final class PatchDesigns
{
    private const PREFIX = 'patch_default_template_';

    /** @return array<string, int|null> status value => physical design id */
    public static function defaults(): array
    {
        $out = [];
        foreach (CardTemplateStatusEnum::cases() as $status) {
            $id = (int) SiteSettings::get(self::PREFIX.$status->value, 0);
            $out[$status->value] = $id > 0 && CardTemplate::physical()->whereKey($id)->exists() ? $id : null;
        }

        return $out;
    }

    public static function setDefault(CardTemplateStatusEnum $status, ?int $templateId): void
    {
        SiteSettings::put(self::PREFIX.$status->value, (string) ($templateId ?? 0), \App\Models\Setting::TYPE_STRING);
    }

    /** Batches printed with this design. */
    public static function batchesOn(int $templateId): int
    {
        return MembershipCard::query()->where('card_template_id', $templateId)->count();
    }

    /** Move every batch on `$from` to `$to`. Returns how many moved. Only the design changes; nothing else on a batch. */
    public static function moveBatches(int $from, int $to): int
    {
        return MembershipCard::query()->where('card_template_id', $from)->update(['card_template_id' => $to]);
    }
}
