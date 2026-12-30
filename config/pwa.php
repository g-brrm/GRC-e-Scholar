<?php

return [
    'install_enabled' => filter_var(
        (string) env('PWA_INSTALL_ENABLED', true),
        FILTER_VALIDATE_BOOLEAN
    ),

    // Leave blank for ordinary optional updates. Set this to the first
    // version that must be running before continuing after a breaking or
    // security-sensitive release.
    'minimum_supported_version' => trim((string) env('PWA_MIN_SUPPORTED_VERSION', '')),

    'update_message' => env(
        'PWA_UPDATE_MESSAGE',
        'A newer version of GRC e-Scholar is available.'
    ),

    'web_push_enabled' => filter_var(
        (string) env('WEB_PUSH_ENABLED', false),
        FILTER_VALIDATE_BOOLEAN
    ),

    'web_push_queue' => env('WEB_PUSH_QUEUE', 'default'),

    'install_snooze_days' => [14, 30],

    'push_preference_groups' => [
        'action_required' => [
            'department_rejected',
            'final_correction_requested',
            'name_change_returned',
        ],
        'approval_assignments' => [
            'approval_queue_item',
            'final_approval_queue_item',
            'approver_assignment_changed',
            'name_change_submitted',
        ],
        'resubmission_activity' => [
            'resubmission_requested',
            'resubmission_approved',
            'resubmission_approved_cleared',
            'resubmission_denied',
            'resubmission_resolved_elsewhere',
            'final_correction_submitted',
            'final_reconsideration_requested',
            'final_reconsideration_reviewed',
            'final_department_verified',
            'final_department_verification_rejected',
        ],
        'clearance_results' => [
            'application_created',
            'application_submitted',
            'department_approved',
            'application_cleared',
            'awaiting_final_approval',
            'final_approved',
            'final_rejected',
            'name_change_under_review',
            'name_change_rejected',
            'name_change_approved',
            'name_change_approved_office',
        ],
        'deadlines_and_eligibility' => [
            'clearance_process_status',
            'clearance_process_published',
            'clearance_process_updated',
            'academic_term_eligibility_changed',
            'enrollment_import_eligibility_changed',
        ],
        'security_alerts' => [
            'security_user_access_changed',
            'security_role_changed',
            'user_profile_changed',
        ],
        'test' => [
            'web_push_test',
        ],
    ],

    'push_endpoint_hosts' => [
        'fcm.googleapis.com',
        'updates.push.services.mozilla.com',
        'push.services.mozilla.com',
        'web.push.apple.com',
    ],

    'push_endpoint_host_suffixes' => [
        '.push.apple.com',
        '.notify.windows.com',
    ],
];