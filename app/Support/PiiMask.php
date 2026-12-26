<?php

namespace App\Support;

/** Takes national IDs, Egyptian mobiles, bearer tokens and SQL with its bound values out of text bound for a log. */
final class PiiMask
{
    private const PHONE = '/(?<![0-9])(?:\+?20|0)1[0125][0-9]{5}([0-9]{3})(?![0-9])/';

    public static function text(string $text): string
    {
        return preg_replace([
            // A query error carries the bound values inside its "SQL: …" tail.
            '/\(Connection: [^,()]+, (?:[^()]*?, )*?SQL: .*\)/s',
            '/\bSQL: .*/s',
            '/Bearer\s+[A-Za-z0-9|._~+\/=-]+/i',
            '/(?<![0-9])[23][0-9]{10}([0-9]{3})(?![0-9])/',
            self::PHONE,
        ], ['(SQL removed)', 'SQL removed', 'Bearer ***', '***********$1', '********$1'], $text) ?? '(unreadable)';
    }

    public static function phones(string $text): string
    {
        return preg_replace(self::PHONE, '********$1', $text) ?? $text;
    }

    public static function value(mixed $value): mixed
    {
        if (is_string($value)) {
            return self::text($value);
        }
        if (is_array($value)) {
            return array_map([self::class, 'value'], $value);
        }
        if ($value instanceof \Throwable) {
            return [
                'class' => $value::class,
                'message' => self::text($value->getMessage()),
                'at' => $value->getFile().':'.$value->getLine(),
                'trace' => self::text(mb_substr($value->getTraceAsString(), 0, 4000)),
            ];
        }

        return $value;
    }

    /** 41.33.12.99 → 41.33.12.0; an IPv6 address keeps its first three groups. */
    public static function ip(?string $ip): ?string
    {
        if ($ip === null || $ip === '') {
            return $ip;
        }

        return str_contains($ip, ':')
            ? implode(':', array_slice(explode(':', $ip), 0, 3)).'::'
            : preg_replace('/\.[0-9]+$/', '.0', $ip);
    }
}
