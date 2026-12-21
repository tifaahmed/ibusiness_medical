<?php

namespace App\Support;

/**
 * A membership / card number is DIGITS ONLY wherever it is stored or looked up; dashes and spaces exist only on the
 * printed card. A value holding a letter is not a typed number (REG- placeholders, `~del` numbers, slugs) and is
 * left exactly as it is.
 */
class CardNumber
{
    public static function clean(string $value): string
    {
        if (preg_match('/\p{L}/u', $value) !== 0) {
            return $value;
        }

        $digits = (string) preg_replace('/[^0-9]+/', '', strtr($value, self::eastern()));

        return $digits === '' ? $value : $digits;
    }

    /** @return array<string, string> Arabic and Persian digits to ASCII. */
    private static function eastern(): array
    {
        return array_combine(
            [...mb_str_split('٠١٢٣٤٥٦٧٨٩'), ...mb_str_split('۰۱۲۳۴۵۶۷۸۹')],
            array_map('strval', [...range(0, 9), ...range(0, 9)]),
        );
    }
}
