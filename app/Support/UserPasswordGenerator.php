<?php

namespace App\Support;

class UserPasswordGenerator
{
    /**
     * Generate a cryptographically random temporary password for newly
     * imported users.
     *
     * Uses a prefix + random hex to prevent predictable password attacks
     * (C-001 audit finding: old formula used lastname+user_code which are
     * quasi-public and enable credential stuffing).
     */
    public static function generate(?string $lastName = null, ?string $userCode = null): string
    {
        // 12 characters of hex = 48 bits of entropy
        $random = bin2hex(random_bytes(6));

        return 'Tmp'.$random;
    }
}
