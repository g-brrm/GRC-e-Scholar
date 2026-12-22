<?php

return [
    'bulk' => [
        'sync_threshold' => (int) env('SCHOLARSHIP_BULK_SYNC_THRESHOLD', 50),
        'chunk_size' => (int) env('SCHOLARSHIP_BULK_CHUNK_SIZE', 50),
        'poll_interval_ms' => (int) env('SCHOLARSHIP_BULK_POLL_MS', 2000),
        'readiness_chunk_size' => (int) env('SCHOLARSHIP_READINESS_CHUNK_SIZE', 200),
    ],
    'auto_approve' => [
        'sweep_chunk_size' => (int) env('SCHOLARSHIP_AUTO_APPROVE_CHUNK_SIZE', 100),
    ],
    'automation' => [
        'enabled' => (bool) env('SCHOLARSHIP_AUTOMATION_ENABLED', true),
        'sweep_chunk_size' => (int) env('SCHOLARSHIP_AUTOMATION_CHUNK_SIZE', 100),
    ],
    'nudges' => [
        'enabled' => (bool) env('SCHOLARSHIP_NUDGES_ENABLED', true),
        'days_before_close' => [7, 2],
        'chunk_size' => (int) env('SCHOLARSHIP_NUDGE_CHUNK_SIZE', 100),
    ],
];
