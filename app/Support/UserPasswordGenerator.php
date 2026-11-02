<?php

namespace App\Support;

class UserPasswordGenerator
{
    /**
     * Generate a cryptographically random temporary password for newly
     * imported users.
     *
     * Identity fields are intentionally ignored so temporary passwords cannot
     * be guessed from a name or user code.
     */
    public static function generate(?string $lastName = null, ?string $userCode = null): string
    {
        $characters = array_merge(
            [self::randomCharacter('ABCDEFGHIJKLMNOPQRSTUVWXYZ')],
            [self::randomCharacter('abcdefghijklmnopqrstuvwxyz')],
            [self::randomCharacter('0123456789')],
            [self::randomCharacter('!@#$%^&*()-_=+')],
        );

        $pool = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*()-_=+';

        while (count($characters) < 20) {
            $characters[] = self::randomCharacter($pool);
        }

        for ($index = count($characters) - 1; $index > 0; $index--) {
            $swapIndex = random_int(0, $index);
            [$characters[$index], $characters[$swapIndex]] = [$characters[$swapIndex], $characters[$index]];
        }

        return implode('', $characters);
    }

    private static function randomCharacter(string $pool): string
    {
        return $pool[random_int(0, strlen($pool) - 1)];
    }
}
