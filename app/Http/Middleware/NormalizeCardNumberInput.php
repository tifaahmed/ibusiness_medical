<?php

namespace App\Http\Middleware;

use App\Support\CardNumber;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Every card number a client sends (body, query, URL) is reduced to digits before validation and lookups see it. */
class NormalizeCardNumberInput
{
    private const KEYS = ['membership_number', 'card_number', 'card', 'number'];

    private const LISTS = ['items', 'rows'];

    private const ROUTE_PARAMETERS = ['number', 'membershipNumber'];

    public function handle(Request $request, Closure $next): Response
    {
        $changes = [];

        foreach (self::KEYS as $key) {
            $value = $request->input($key);

            if (is_string($value) && $value !== '') {
                $changes[$key] = CardNumber::clean($value);
            }
        }

        // A general search box also takes names, phones and dates: only the printed shape (13-356) is folded.
        $search = $request->input('search');

        if (is_string($search) && preg_match('/^\s*\d{1,3}[\s\-]+\d{3}\s*$/', $search) === 1) {
            $changes['search'] = CardNumber::clean($search);
        }

        foreach (self::LISTS as $list) {
            $rows = $request->input($list);

            if (! is_array($rows)) {
                continue;
            }

            foreach ($rows as $i => $row) {
                if (is_array($row) && is_string($row['membership_number'] ?? null)) {
                    $rows[$i]['membership_number'] = CardNumber::clean($row['membership_number']);
                }
            }

            $changes[$list] = $rows;
        }

        if ($changes !== []) {
            $request->merge($changes);
        }

        foreach (self::ROUTE_PARAMETERS as $name) {
            $value = $request->route()?->parameter($name);

            if (is_string($value)) {
                $request->route()->setParameter($name, CardNumber::clean($value));
            }
        }

        return $next($request);
    }
}
