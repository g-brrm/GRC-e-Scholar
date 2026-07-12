<?php

namespace App\Support;

class UserPasswordGenerator
{
    /**
     * Generate a default password for newly imported users.
     *
     * Formula (all lowercase, no spaces/dashes):
     *   lastname + user_code (e.g. "delacruz20240092" or "obriengrc0726001")
     *
     * Legacy behavior maintained: strips only spaces and dashes.
     * Special characters (ñ, apostrophe, accents) are kept.
     */
    public static function generate(string $lastName, string $userCode): string
    {
        $normalizedLastName = self::normalizeSegment($lastName);
        $normalizedUserCode = self::normalizeSegment($userCode);

        if ($normalizedLastName === '' && $normalizedUserCode === '') {
            return 'User123456';
        }

        if ($normalizedLastName === '') {
            $normalizedLastName = 'user';
        }

        return $normalizedLastName.$normalizedUserCode;
    }

    /**
     * Normalize a single segment:
     * - Convert to lowercase
     * - Remove spaces and dashes only
     * - Keep all other characters (ñ, apostrophe, accents, etc.)
     */
    private static function normalizeSegment(string $input): string
    {
        return str_replace([' ', '-'], '', mb_strtolower($input, 'UTF-8'));
    }
}
