<?php

namespace App\Support;

class UserPasswordGenerator
{
    public static function generate(string $lastName, string $userCode): string
    {
        $normalizedLastName = preg_replace('/[^A-Za-z0-9]+/', '', $lastName) ?? '';
        $normalizedUserCode = preg_replace('/[^A-Za-z0-9]+/', '', $userCode) ?? '';

        $normalizedLastName = ucfirst(strtolower(trim($normalizedLastName)));
        $normalizedUserCode = trim($normalizedUserCode);

        if (($normalizedLastName === '') && ($normalizedUserCode === '')) {
            return 'User123456';
        }

        return $normalizedLastName.$normalizedUserCode;
    }
}
