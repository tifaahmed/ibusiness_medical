<?php

namespace App\Support;

/** A visit's address is stored without the visitor's position (owner decision 2026-12-27). */
final class VisitUrl
{
    public static function withoutCoordinates(?string $url): ?string
    {
        if ($url === null || ! preg_match('/[?&](lat|lng|latitude|longitude)=/i', $url)) {
            return $url;
        }

        [$base, $query] = explode('?', $url, 2) + [1 => ''];
        [$query, $hash] = explode('#', $query, 2) + [1 => null];
        $kept = array_filter(explode('&', $query), fn (string $pair) => ! preg_match('/^(lat|lng|latitude|longitude)=/i', $pair));

        return $base.($kept === [] ? '' : '?'.implode('&', $kept)).($hash === null ? '' : '#'.$hash);
    }
}
