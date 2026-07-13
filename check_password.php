<?php

use App\Models\User;
use App\Support\UserPasswordGenerator;

$user = User::find(1);
$attempts = [
    'superadmingrcsa0001',
    'superadmin123',
    'password',
    'admin123',
    'superadmin',
    'grcsuperadmin',
    'Super Admin123',
    'superadmin2024',
];

echo "User: {$user->name} ({$user->user_code})\n";
echo "Trying passwords...\n";

foreach ($attempts as $pwd) {
    if (Hash::check($pwd, $user->password)) {
        echo "MATCH: $pwd\n";
        exit;
    }
}

// Also try from UserPasswordGenerator
$generated = UserPasswordGenerator::generate($user->last_name, $user->user_code);
echo "Generated formula: $generated\n";
echo 'Hash check: '.(Hash::check($generated, $user->password) ? 'MATCH' : 'NO MATCH')."\n";
