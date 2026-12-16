<?php

namespace App\Support;

final class StatusBadge
{
    /**
     * Normalize raw domain status strings into a consistent label and Flux badge color.
     *
     * @return array{label: string, color: string}
     */
    public static function present(?string $status): array
    {
        $normalized = strtolower(trim((string) $status));

        return match ($normalized) {
            'approved', 'verified', 'complete', 'cleared', 'renewed', 'eligible', 'active', 'on_time', 'issued', 'redeemed' => [
                'label' => match ($normalized) {
                    'verified' => 'Approved',
                    'on_time' => 'On Time',
                    default => ucwords(str_replace('_', ' ', $normalized)),
                },
                'color' => 'green',
            ],
            'rejected', 'revoked', 'incomplete', 'absent', 'void', 'expired', 'closed' => [
                'label' => match ($normalized) {
                    'revoked' => 'Rejected',
                    default => ucwords(str_replace('_', ' ', $normalized)),
                },
                'color' => 'red',
            ],
            'pending', 'pending_review', 'pending_verification', 'submitted', 'in_progress', 'in_review', 'awaiting_final_approval', 'late' => [
                'label' => match ($normalized) {
                    'submitted', 'pending_review' => 'Pending Review',
                    'pending_verification' => 'Pending Verification',
                    'awaiting_final_approval' => 'Awaiting Final Approval',
                    default => ucwords(str_replace('_', ' ', $normalized)),
                },
                'color' => 'amber',
            ],
            'not_started', 'not_submitted', 'draft', 'upcoming', 'not_applicable' => [
                'label' => match ($normalized) {
                    'not_submitted' => 'Not Submitted',
                    'not_started' => 'Not Started',
                    'not_applicable' => 'N/A',
                    default => ucwords(str_replace('_', ' ', $normalized)),
                },
                'color' => 'zinc',
            ],
            default => [
                'label' => $normalized !== '' ? ucwords(str_replace('_', ' ', $normalized)) : 'Unknown',
                'color' => 'zinc',
            ],
        };
    }
}
