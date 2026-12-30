<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Menyamakan ejaan supaya "strawberry" dan "stroberi", atau "tea" dan "teh", saling menemukan.
 * Aturan yang sama dipakai di resources/app/lib/search.ts.
 */
final class SearchText
{
    private const SAME = [
        '/\b(cokelat|chocolate|choco|coklat)\w*/' => 'coklat', '/\b(strawberry|strawberi|stroberi)\w*/' => 'stroberi', '/\b(lychee|leci|lecy)\w*/' => 'leci',
        '/\bice cream\b/' => 'es krim', '/\b(coffee|coffe|cofee|kopi)\b/' => 'kopi', '/\b(milk|susu)\b/' => 'susu', '/\b(tea|teh)\b/' => 'teh',
        '/\b(banana|pisang)\b/' => 'pisang', '/\b(orange|jeruk)\b/' => 'jeruk', '/\b(ice|iced|es)\b/' => 'es', '/\b(macha|maca|matcha)\b/' => 'matcha',
    ];

    public static function normalize(?string $text): string
    {
        $text = preg_replace(array_keys(self::SAME), array_values(self::SAME), Str::lower(Str::ascii((string) $text)));

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $text));
    }

    /** @return list<string> */
    public static function words(?string $text): array
    {
        return array_values(array_filter(explode(' ', self::normalize($text))));
    }
}
