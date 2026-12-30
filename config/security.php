<?php

return [
    'login' => [
        'max_attempts' => 5,
        'lockout_minutes' => 15,
    ],

    'otp' => [
        'expires_minutes' => 10,
        'max_attempts' => 5,
        'resend_attempts' => 1,
        'resend_decay_seconds' => 60,
    ],
];
