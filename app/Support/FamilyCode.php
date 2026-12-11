<?php

namespace App\Support;

use App\Models\Family;
use Illuminate\Support\Str;

/**
 * Family IDs use the FAMILYNAME-F## format agreed with GIA, e.g. PERSAUD-F01.
 * The surname alone is not an identifier: two unrelated Thomas families get
 * different codes, and a code number is never reused under another surname.
 */
final class FamilyCode
{
    public const PATTERN = '/^([A-Z][A-Z\'-]*)-F(\d{2,})$/';

    public static function isValid(string $code): bool
    {
        return (bool) preg_match(self::PATTERN, $code);
    }

    /** @return array{0: string, 1: int}|null [surname part, code number] */
    public static function parse(string $code): ?array
    {
        if (! preg_match(self::PATTERN, $code, $m)) {
            return null;
        }

        return [$m[1], (int) $m[2]];
    }

    public static function surnamePart(string $surname): string
    {
        $ascii = Str::upper(Str::ascii($surname));

        return trim(preg_replace('/[^A-Z\'-]+/', '', $ascii), "-'") ?: 'FAMILY';
    }

    public static function format(string $surname, int $number): string
    {
        return sprintf('%s-F%02d', self::surnamePart($surname), $number);
    }

    /** Suggest the next free code for a surname, e.g. MOHAMED-F11. */
    public static function suggest(string $surname): string
    {
        $next = (int) Family::withTrashed()->max('code_number') + 1;

        return self::format($surname, max($next, 1));
    }
}
