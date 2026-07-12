<?php

namespace App\Services;

use Illuminate\Support\Str;

class PasswordGenerationService
{
    /**
     * Generate a default password for a newly imported user.
     *
     * Formula (all lowercase, no spaces/dashes):
     *   Student:  lastname + student_number   (e.g. "delacruz20240092")
     *   Employee: lastname + employee_id       (e.g. "delacruzgrc0726001")
     *
     * Edge cases:
     * - Multi-word lastname ("Dela Cruz"): spaces removed → "delacruz"
     * - Apostrophe ("O'Brien"): kept as-is → "o'brien"
     * - Accented chars ("Peña"): kept as-is → "peña"
     * - Dashes in lastname or code: removed
     * - If lastname is empty, falls back to first_name
     * - If both are empty, generates a random 12-char string
     */
    public function generateDefaultPassword(
        ?string $lastName,
        ?string $firstName,
        ?string $identifier,
    ): string {
        $base = $this->normalizeSegment($lastName ?? '');

        if ($base === '') {
            $base = $this->normalizeSegment($firstName ?? '');
        }

        if ($base === '') {
            return Str::random(12);
        }

        $codeSegment = $this->normalizeSegment($identifier ?? '');

        return $base.$codeSegment;
    }

    /**
     * Normalize a single password segment:
     * - Convert to lowercase
     * - Remove spaces and dashes
     * - Keep all other characters (ñ, apostrophe, accents, etc.)
     */
    private function normalizeSegment(string $input): string
    {
        return str_replace([' ', '-'], '', Str::lower($input));
    }
}
