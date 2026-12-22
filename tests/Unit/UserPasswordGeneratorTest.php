<?php

use App\Support\UserPasswordGenerator;

test('generated passwords always start with an uppercase character', function (): void {
    expect(UserPasswordGenerator::generate('Dela Cruz', 'GRC-100'))->toBe('DelacruzGRC100')
        ->and(UserPasswordGenerator::generate(null, null))->toMatch('/^[A-Z]/');
});

test('email-only role default passwords follow LastnameGRCYYYY format', function (): void {
    expect(UserPasswordGenerator::generateForEmailOnlyRole('Dela Cruz', 2026))->toBe('DelacruzGRC2026')
        ->and(UserPasswordGenerator::generateForEmailOnlyRole('Santos', 2026))->toBe('SantosGRC2026')
        ->and(UserPasswordGenerator::generateForEmailOnlyRole('Li', 2026))->toBe('LiGRC2026000');
});
