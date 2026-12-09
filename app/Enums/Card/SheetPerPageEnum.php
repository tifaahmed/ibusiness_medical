<?php

namespace App\Enums\Card;

/**
 * The kinds of printed A4 sheet (cards per page) and the starting layout of each. Every default of a new sheet design comes from here:
 * `CardPrint::normalizeSheet()` reads it for anything not set, and new sheet designs are made from it. Lengths are in cm.
 */
enum SheetPerPageEnum: int
{
    case PER_8 = 8;
    case PER_10 = 10;

    public static function default(): self
    {
        return self::PER_10;
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function tryFromAny(mixed $v): self
    {
        return self::tryFrom((int) $v) ?? self::default();
    }

    /** Starting layout of this kind of sheet: the strip kept free at the top, the side margin and the pin mark's height. */
    public function defaults(): array
    {
        return match ($this) {
            self::PER_8 => ['top_reserve' => 1.5, 'side_margin' => 0.25, 'pin_y' => 0.4],
            self::PER_10 => ['top_reserve' => 1.5, 'side_margin' => 0.25, 'pin_y' => 0.4],
        };
    }

    public static function getOptions(): array
    {
        $o = [];
        foreach (self::cases() as $c) {
            $o[$c->value] = ['value' => $c->value, 'label' => $c->label()];
        }

        return $o;
    }

    public static function getLabel(int $value): ?string
    {
        return self::tryFrom($value)?->label();
    }

    public function label(): string
    {
        return $this->value.' per page';
    }
}
