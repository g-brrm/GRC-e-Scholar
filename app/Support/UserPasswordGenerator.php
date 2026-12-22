<?php

namespace App\Support;

use Illuminate\Support\Str;

class UserPasswordGenerator
{
    /**
     * Build the queueing-compatible default password from the user's last name
     * and user code, falling back to a random password when either is missing.
     * The first character is always uppercase so temporary passwords are easier
     * to recognize and communicate accurately.
     */
    public static function generate(?string $lastName = null, ?string $userCode = null): string
    {
        $normalizedLastName = Str::lower((string) preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            Str::ascii(trim((string) $lastName)),
        ));
        $normalizedUserCode = Str::upper((string) preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            Str::ascii((string) $userCode),
        ));

        if ($normalizedLastName !== '' && $normalizedUserCode !== '') {
            return str_pad(Str::ucfirst($normalizedLastName).$normalizedUserCode, 12, '0');
        }

        return self::generateRandom();
    }

    /**
     * Build the default password for email-only partner church roles
     * (Cell Group Leader / Pastor) in LastnameGRCYYYY format.
     */
    public static function generateForEmailOnlyRole(string $lastName, ?int $year = null): string
    {
        $normalizedLastName = Str::lower((string) preg_replace(
            '/[^A-Za-z0-9]/',
            '',
            Str::ascii(trim($lastName)),
        ));

        if ($normalizedLastName === '') {
            return self::generateRandom();
        }

        $yearValue = $year ?? (int) now()->format('Y');

        return str_pad(Str::ucfirst($normalizedLastName).'GRC'.$yearValue, 12, '0');
    }

    private static function generateRandom(): string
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

        for ($index = count($characters) - 1; $index > 1; $index--) {
            $swapIndex = random_int(1, $index);
            [$characters[$index], $characters[$swapIndex]] = [$characters[$swapIndex], $characters[$index]];
        }

        return implode('', $characters);
    }

    private static function randomCharacter(string $pool): string
    {
        return $pool[random_int(0, strlen($pool) - 1)];
    }
}
