<?php

namespace App\Support;

/**
 * Institutional vehicle plate format: AAA 1234 (3 alphanumerics, space, 3–4 alphanumerics).
 */
final class VehiclePlateNumber
{
    public const VALIDATION_REGEX = '/^[A-Z0-9]{3} [A-Z0-9]{3,4}$/';

    public static function normalize(string $value): string
    {
        $alnum = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $value) ?? '');
        $prefix = substr($alnum, 0, 3);
        $suffix = substr($alnum, 3, 4);

        if ($suffix === '') {
            return $prefix;
        }

        return $prefix.' '.$suffix;
    }

    public static function isValid(string $value): bool
    {
        return (bool) preg_match(self::VALIDATION_REGEX, $value);
    }
}