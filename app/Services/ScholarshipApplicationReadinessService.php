<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\RenewalRequest;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;

class ScholarshipApplicationReadinessService
{
    /**
     * @return array{
     *     state: string,
     *     label: string,
     *     is_ready: bool,
     *     rule_version: int|null,
     *     snapshot_integrity: string,
     *     current_snapshot: array<string, mixed>,
     *     requirements: array<int, array<string, mixed>>,
     *     blocking_reasons: array<int, string>
     * }
     */
    public function evaluate(UpdatingApplication|RenewalRequest $application): array
    {
        $application->loadMissing([
            'user',
            'academicTerm',
            'scholarshipRuleSet',
            ...($application instanceof RenewalRequest
                ? ['renewalDocuments', 'renewalWindow']
                : ['scholarshipCycle']),
        ]);

        $base = [
            'state' => 'excluded',
            'label' => 'Not in review queue',
            'is_ready' => false,
            'rule_version' => $application->scholarshipRuleSet?->version,
            'snapshot_integrity' => 'missing',
            'current_snapshot' => [],
            'requirements' => [],
            'blocking_reasons' => [],
        ];

        if (! in_array($application->status, ['submitted', 'pending_review'], true)) {
            return $base;
        }

        $rules = $application->scholarshipRuleSet;
        $purpose = $this->purposeFor($application);

        if ($application->user === null || $rules === null || $purpose === null) {
            return $this->result(
                'needs_attention',
                $base,
                ['The application is missing its student, purpose, or published rule version.'],
            );
        }

        $compliance = app(StudentComplianceService::class);
        $currentEvaluation = $compliance->evaluationSnapshotWithChecklist(
            $application->user,
            (int) $application->academic_term_id,
            $purpose,
            $rules,
            $application instanceof RenewalRequest ? $application : null,
        );
        $currentSnapshot = $currentEvaluation['snapshot'];
        $requirements = $currentEvaluation['checklist'];
        $snapshotIntegrity = $this->snapshotIntegrity($application, $rules, $purpose);
        [$reasons, $awaitingVerification, $needsAttention] = $this->blockingReasons(
            $application,
            $requirements,
            $rules,
        );

        if ($application instanceof RenewalRequest) {
            $window = $application->renewalWindow;
            $submittedAt = $application->submitted_at;

            if (AcademicTerm::activeId() !== (int) $application->academic_term_id) {
                $needsAttention = true;
                $reasons[] = 'The Renewal request is not attached to the current active academic term.';
            }

            if ($window === null
                || (int) $window->academic_term_id !== (int) $application->academic_term_id
                || $submittedAt === null
                || $submittedAt->lt($window->opens_at)
                || $submittedAt->gt($window->closes_at)) {
                $needsAttention = true;
                $reasons[] = 'The Renewal submission date is missing or outside its academic term application window.';
            }
        }

        if (($currentSnapshot['policy_pending'] ?? true) === true) {
            $needsAttention = true;
            $reasons[] = 'The approval policy reference is missing for this rule version. Publish a referenced policy before approval.';
        }

        if ($snapshotIntegrity !== 'valid') {
            $needsAttention = true;
            $reasons[] = match ($snapshotIntegrity) {
                'missing' => 'The submitted compliance snapshot is missing.',
                default => 'The submitted compliance snapshot is incomplete or does not match its rule version.',
            };
        }

        $currentComplete = (bool) ($currentSnapshot['requirements_complete'] ?? false);
        $state = 'incomplete';

        if ($needsAttention) {
            $state = 'needs_attention';
        } elseif ($currentComplete && ! $awaitingVerification && $snapshotIntegrity === 'valid') {
            $state = 'ready';
        } elseif ($awaitingVerification) {
            $state = 'awaiting_verification';
        }

        return [
            'state' => $state,
            'label' => $this->labelFor($state),
            'is_ready' => $state === 'ready',
            'rule_version' => $rules->version,
            'snapshot_integrity' => $snapshotIntegrity,
            'current_snapshot' => $currentSnapshot,
            'requirements' => $requirements,
            'blocking_reasons' => array_values(array_unique($reasons)),
        ];
    }

    /**
     * @return array{0: array<int, string>, 1: bool, 2: bool}
     */
    private function blockingReasons(
        UpdatingApplication|RenewalRequest $application,
        array $requirements,
        ScholarshipRuleSet $rules,
    ): array {
        $compliance = app(StudentComplianceService::class);
        $reasons = [];
        $awaitingVerification = false;
        $needsAttention = false;

        foreach ($requirements as $requirement) {
            if ($requirement['isComplete'] ?? false) {
                continue;
            }

            $key = $requirement['key'] ?? '';
            $status = $requirement['status'] ?? 'incomplete';

            if ($status === 'pending_verification') {
                $awaitingVerification = true;
            }

            if ($status === 'rejected') {
                $needsAttention = true;
            }

            if ($application instanceof RenewalRequest && in_array($key, ['grade_slip', 'old_cor'], true)) {
                $documentStatus = $this->renewalDocumentStatus($application, $key === 'old_cor' ? 'old_cor' : 'gradeslip');
                $awaitingVerification = $awaitingVerification || $documentStatus === 'pending';
                $needsAttention = $needsAttention || $documentStatus === 'rejected';
            }

            $reason = match ($key) {
                'gratis_hours' => $this->gratisReason($application, $rules),
                'fellowship' => $this->fellowshipReason($application, $rules),
                'caregroup' => $this->caregroupReason($application, $rules),
                'devotion_notebook' => $this->devotionReason($application, $rules),
                'grade_slip' => $this->renewalDocumentReason($application, 'gradeslip', 'Gradeslip'),
                'old_cor' => $this->renewalDocumentReason($application, 'old_cor', 'Old COR'),
                default => (string) ($requirement['label'] ?? 'Requirement is incomplete.'),
            };

            $reasons[] = $reason;
        }

        return [$reasons, $awaitingVerification, $needsAttention];
    }

    private function gratisReason(
        UpdatingApplication|RenewalRequest $application,
        ScholarshipRuleSet $rules,
    ): string {
        $service = app(StudentComplianceService::class);
        $status = $service->deriveGratisStatus($application->user, (int) $application->academic_term_id, $rules);
        $verified = $this->formatNumber($status['verifiedHours']);
        $required = $this->formatNumber($service->requiredGratisHours($rules));

        return $status['status'] === 'pending_verification'
            ? "Gratis hours: {$verified}/{$required} verified; verification is pending."
            : "Gratis hours: {$verified}/{$required} verified.";
    }

    private function fellowshipReason(
        UpdatingApplication|RenewalRequest $application,
        ScholarshipRuleSet $rules,
    ): string {
        $service = app(StudentComplianceService::class);
        $status = $service->deriveFellowshipStatus($application->user, (int) $application->academic_term_id, $rules);
        $required = $service->requiredFellowshipCount($rules);

        return $status['status'] === 'pending_verification'
            ? "Fellowship attendance: {$status['attended']}/{$required} attended; verification is pending."
            : "Fellowship attendance: {$status['attended']}/{$required} attended.";
    }

    private function caregroupReason(
        UpdatingApplication|RenewalRequest $application,
        ScholarshipRuleSet $rules,
    ): string {
        $service = app(StudentComplianceService::class);
        $status = $service->deriveCaregroupStatus($application->user, (int) $application->academic_term_id, $rules);
        $required = $service->requiredCaregroupCount($rules);

        return $status['status'] === 'pending_verification'
            ? "Caregroup attendance: {$status['attended']}/{$required} attended; verification is pending."
            : "Caregroup attendance: {$status['attended']}/{$required} attended.";
    }

    private function devotionReason(
        UpdatingApplication|RenewalRequest $application,
        ScholarshipRuleSet $rules,
    ): string {
        $service = app(StudentComplianceService::class);
        $months = collect($service->devotionMonthlyStatus(
            $application->user,
            (int) $application->academic_term_id,
            $rules,
        ));
        $approved = $months->where('status', 'approved')->count();
        $required = $service->devotionRequiredMonths($rules);

        if ($months->contains(fn (array $month): bool => $month['status'] === 'pending')) {
            return "Devotion verification: {$approved}/{$required} months approved; verification is pending.";
        }

        if ($months->contains(fn (array $month): bool => $month['status'] === 'rejected')) {
            return "Devotion verification: {$approved}/{$required} months approved; a correction is required.";
        }

        return "Devotion verification: {$approved}/{$required} months approved.";
    }

    private function renewalDocumentReason(
        UpdatingApplication|RenewalRequest $application,
        string $type,
        string $label,
    ): string {
        if (! $application instanceof RenewalRequest) {
            return "{$label} evidence is incomplete.";
        }

        $documentStatus = $this->renewalDocumentStatus($application, $type);

        return match ($documentStatus) {
            'pending' => "{$label} is awaiting verification.",
            'rejected' => "{$label} was rejected; a replacement is required.",
            'verified' => "{$label} is not yet reflected as complete.",
            default => "{$label} has not been submitted.",
        };
    }

    private function renewalDocumentStatus(RenewalRequest $application, string $type): ?string
    {
        return $application->renewalDocuments
            ->where('type', $type)
            ->sortByDesc('id')
            ->first()
            ?->status;
    }

    private function purposeFor(UpdatingApplication|RenewalRequest $application): ?string
    {
        if ($application instanceof RenewalRequest) {
            return 'renewal';
        }

        return $application->scholarshipCycle?->purpose;
    }

    private function snapshotIntegrity(
        UpdatingApplication|RenewalRequest $application,
        ScholarshipRuleSet $rules,
        string $purpose,
    ): string {
        $snapshot = $application instanceof RenewalRequest
            ? $application->compliance_snapshot
            : $application->evaluation_snapshot;

        if (! is_array($snapshot) || $snapshot === []) {
            return 'missing';
        }

        if (! filled(data_get($snapshot, 'evaluated_at'))
            || ! is_array(data_get($snapshot, 'requirements'))
            || ! array_key_exists('requirements_complete', $snapshot)
            || (int) data_get($snapshot, 'rule_set.id') !== (int) $rules->id
            || (int) data_get($snapshot, 'term_id') !== (int) $application->academic_term_id
            || data_get($snapshot, 'purpose') !== $purpose) {
            return 'malformed';
        }

        return 'valid';
    }

    /**
     * @param  array<string, mixed>  $base
     * @param  array<int, string>  $reasons
     * @return array<string, mixed>
     */
    private function result(string $state, array $base, array $reasons): array
    {
        return [
            ...$base,
            'state' => $state,
            'label' => $this->labelFor($state),
            'blocking_reasons' => $reasons,
        ];
    }

    private function labelFor(string $state): string
    {
        return match ($state) {
            'ready' => 'Ready',
            'needs_attention' => 'Needs Attention',
            'awaiting_verification' => 'Awaiting Verification',
            'incomplete' => 'Incomplete',
            default => 'Not in review queue',
        };
    }

    private function formatNumber(float|int $value): string
    {
        return fmod((float) $value, 1.0) === 0.0
            ? (string) (int) $value
            : number_format((float) $value, 2);
    }
}
