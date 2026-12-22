<?php

namespace App\Support;

final class ReviewPresets
{
    public const OVERDUE_DAYS_THRESHOLD = 3;

    public const UNAVAILABLE_FILE_REUPLOAD_REASON = 'Document file is unavailable or unreadable. Please re-upload a clear copy.';

    /** @return array<int, string> */
    public static function forWorkflow(string $workflow): array
    {
        return match ($workflow) {
            'renewal' => [
                'Incomplete compliance requirements for this term.',
                'Old COR or Gradeslip is unreadable or incomplete.',
                'Submitted document does not match the current term.',
                'GWA does not meet the scholarship threshold.',
            ],
            'renewal_document' => [
                self::UNAVAILABLE_FILE_REUPLOAD_REASON,
                'Blurry or cropped scan — please upload a clearer copy.',
                'Wrong document type uploaded.',
                'Document is for a different academic term.',
            ],
            'updating' => [
                'Incomplete compliance requirements for this updating period.',
                'Gratis hours or attendance records are still pending verification.',
                'Devotion notebook requirement is not yet complete.',
            ],
            'grade_slip' => [
                'Blurry or unreadable grade slip image/PDF.',
                'GWA does not match the uploaded grade slip.',
                'Grade slip is missing student name or academic term.',
                'Wrong term grade slip uploaded.',
            ],
            'devotion' => [
                'Incomplete devotion entries for this month.',
                'Photos/scan are unreadable — please re-upload.',
                'Wrong month uploaded.',
            ],
            'voucher' => [
                'Duplicate or erroneously issued voucher.',
                'Student withdrew or became ineligible.',
                'Reissued under corrected renewal record.',
            ],
            'advance_duty' => [
                'Advance duty request does not match assigned duty track.',
                'Duplicate or unverified shift entry.',
                'Schedule conflict — coordinate with the Scholarship Office.',
            ],
            'attendance' => [
                'Attendance scan could not be verified.',
                'Student was not present for the full session.',
                'Duplicate or mismatched attendance record.',
            ],
            'community_service' => [
                'Missed required duty hours.',
                'Unexcused duty absence.',
                'Repeated late or incomplete duty attendance.',
                'Scholarship policy violation.',
            ],
            default => [
                'Submission is incomplete or unreadable.',
                'Record does not meet scholarship requirements.',
            ],
        };
    }
}
