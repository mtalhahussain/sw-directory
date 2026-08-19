<?php

namespace App\Support;

/**
 * The imported company data's own "county" column is unusable — every row
 * carries the literal country name "Sweden" instead of a län, so browse-by-
 * county only ever showed one (wrong) value. Postal codes are populated and
 * reliable, and Sweden's ~15K postnummer are each assigned to exactly one of
 * the 21 län, so we derive county from postal_code instead of trusting the
 * imported column.
 *
 * Lookup tables in resources/data are generated from PostNord postnummer
 * reference data (postnummer -> länsnamn). Exact 5-digit match first; if a
 * postal code isn't in the reference list, fall back to the most common län
 * among postal codes sharing its first 3 digits.
 */
class SwedishCountyResolver
{
    private static ?array $exact = null;

    private static ?array $prefix3 = null;

    public static function resolve(?string $postalCode): ?string
    {
        if ($postalCode === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $postalCode);

        if (strlen($digits) !== 5) {
            return null;
        }

        self::load();

        return self::$exact[$digits] ?? self::$prefix3[substr($digits, 0, 3)] ?? null;
    }

    private static function load(): void
    {
        if (self::$exact !== null) {
            return;
        }

        self::$exact   = json_decode(file_get_contents(resource_path('data/se-postal-exact-county.json')), true);
        self::$prefix3 = json_decode(file_get_contents(resource_path('data/se-postal-prefix3-county.json')), true);
    }
}
