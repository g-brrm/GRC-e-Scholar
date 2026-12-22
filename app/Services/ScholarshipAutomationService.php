<?php

namespace App\Services;

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ScholarshipAutomationService
{
    public function __construct(
        private readonly ScholarshipReviewService $reviewService,
    ) {}

    /**
     * Run only deterministic scholarship automation that is already policy-gated.
     * Evidence workflows without a trusted deterministic check remain pending for review.
     *
     * @return array{
     *     status: 'completed'|'disabled',
     *     updating: array{approved: int, needs_review: int, reasons: array<int, string>},
     *     renewal: array{approved: int, needs_review: int, reasons: array<int, string>}
     * }
     */
    public function sweep(): array
    {
        $empty = $this->emptyResult();

        if (! (bool) config('scholarship.automation.enabled', true)) {
            return [
                'status' => 'disabled',
                'updating' => $empty,
                'renewal' => $empty,
            ];
        }

        return [
            'status' => 'completed',
            'updating' => $this->sweepUpdating(),
            'renewal' => $empty,
        ];
    }

    /**
     * Trigger immediate, fail-safe auto-submit and auto-approval for a single student's
     * Updating application(s) in the given term. Never touches Renewal requests and never
     * overrides a human rejection.
     */
    public function tryAutoApprovePendingUpdatingFor(int $userId, int $academicTermId): bool
    {
        if (! (bool) config('scholarship.automation.enabled', true)) {
            return false;
        }

        $cycles = ScholarshipCycle::query()
            ->where('academic_term_id', $academicTermId)
            ->where('is_active', true)
            ->where('auto_approve_updating', true)
            ->whereIn('purpose', [
                ScholarshipApplicationPurpose::UpdatingMidterm->value,
                ScholarshipApplicationPurpose::UpdatingFinals->value,
            ])
            ->get();

        if ($cycles->isEmpty()) {
            return false;
        }

        $approvedAny = false;
        $cycleIds = $cycles->modelKeys();

        $applications = UpdatingApplication::query()
            ->where('user_id', $userId)
            ->where('academic_term_id', $academicTermId)
            ->whereIn('scholarship_cycle_id', $cycleIds)
            ->whereIn('status', ['submitted', 'pending_review'])
            ->with(['scholarshipCycle', 'scholarshipRuleSet', 'user'])
            ->orderBy('id')
            ->get();

        foreach ($applications as $application) {
            try {
                $this->reviewService->autoApproveUpdating($application);
                $approvedAny = true;
            } catch (ValidationException) {
                continue;
            }
        }

        $existingCycleIds = UpdatingApplication::query()
            ->where('user_id', $userId)
            ->where('academic_term_id', $academicTermId)
            ->whereIn('scholarship_cycle_id', $cycleIds)
            ->pluck('scholarship_cycle_id')
            ->all();

        $missingCycles = $cycles->filter(
            fn (ScholarshipCycle $cycle): bool => ! in_array($cycle->id, $existingCycleIds, true)
                && $cycle->isOpen(now()),
        );

        if ($missingCycles->isEmpty()) {
            return $approvedAny;
        }

        $student = User::query()->find($userId);

        if ($student === null || ! $student->isActive() || ! $student->hasRole('student')) {
            return $approvedAny;
        }

        if (! $student->academicTerms()->whereKey($academicTermId)->exists()) {
            return $approvedAny;
        }

        $compliance = app(StudentComplianceService::class);
        $applicationService = app(ScholarshipApplicationService::class);

        foreach ($missingCycles as $cycle) {
            $rules = ScholarshipRuleSet::forTermAndPurpose($academicTermId, $cycle->purpose);

            if ($rules === null) {
                continue;
            }

            $snapshot = $compliance->evaluationSnapshot($student, $academicTermId, $cycle->purpose, $rules);

            if (($snapshot['policy_pending'] ?? true) === true || ! ($snapshot['requirements_complete'] ?? false)) {
                continue;
            }

            try {
                $created = $applicationService->submitUpdating($student, $cycle);
                if ($created->status === 'approved') {
                    $approvedAny = true;
                }
            } catch (ValidationException) {
                continue;
            }
        }

        return $approvedAny;
    }

    /**
     * @return array{approved: int, needs_review: int, reasons: array<int, string>}
     */
    private function sweepUpdating(): array
    {
        $result = $this->emptyResult();
        $cycles = ScholarshipCycle::query()
            ->where('is_active', true)
            ->where('auto_approve_updating', true)
            ->whereIn('purpose', [
                ScholarshipApplicationPurpose::UpdatingMidterm->value,
                ScholarshipApplicationPurpose::UpdatingFinals->value,
            ])
            ->get();

        if ($cycles->isEmpty()) {
            return $result;
        }

        $cycleIds = $cycles->modelKeys();

        UpdatingApplication::query()
            ->whereIn('scholarship_cycle_id', $cycleIds)
            ->whereIn('status', ['submitted', 'pending_review'])
            ->with(['scholarshipCycle', 'scholarshipRuleSet', 'user'])
            ->orderBy('id')
            ->chunkById($this->chunkSize(), function ($applications) use (&$result): void {
                foreach ($applications as $application) {
                    try {
                        $this->reviewService->autoApproveUpdating($application);
                        $result['approved']++;
                    } catch (ValidationException $exception) {
                        $result['needs_review']++;
                        $result['reasons'][] = $this->validationReason($exception, 'Updating application requires review.');
                    }
                }
            }, 'id');

        $compliance = app(StudentComplianceService::class);
        $applicationService = app(ScholarshipApplicationService::class);

        foreach ($cycles as $cycle) {
            if (! $cycle->isOpen(now())) {
                continue;
            }

            $rules = ScholarshipRuleSet::forTermAndPurpose((int) $cycle->academic_term_id, $cycle->purpose);

            if ($rules === null) {
                continue;
            }

            User::query()
                ->where('status', 'active')
                ->whereHas('roles', fn ($q) => $q->where('name', 'student'))
                ->whereHas('academicTerms', fn ($q) => $q->whereKey($cycle->academic_term_id))
                ->whereDoesntHave('updatingApplications', fn ($q) => $q->where('scholarship_cycle_id', $cycle->id))
                ->orderBy('id')
                ->chunkById($this->chunkSize(), function ($students) use ($cycle, $rules, $compliance, $applicationService, &$result): void {
                    foreach ($students as $student) {
                        $snapshot = $compliance->evaluationSnapshot(
                            $student,
                            (int) $cycle->academic_term_id,
                            $cycle->purpose,
                            $rules,
                        );

                        if (($snapshot['policy_pending'] ?? true) === true || ! ($snapshot['requirements_complete'] ?? false)) {
                            continue;
                        }

                        try {
                            $created = $applicationService->submitUpdating($student, $cycle);
                            if ($created->status === 'approved') {
                                $result['approved']++;
                            } else {
                                $result['needs_review']++;
                            }
                        } catch (ValidationException $exception) {
                            $result['needs_review']++;
                            $result['reasons'][] = $this->validationReason($exception, 'Updating application requires review.');
                        }
                    }
                }, 'id');
        }

        return $result;
    }

    /**
     * @return array{approved: int, needs_review: int, reasons: array<int, string>}
     */
    public function sweepRenewal(): array
    {
        // Renewal is strictly manual-only because voucher issuance is gated on human approval.
        return $this->emptyResult();
    }

    /**
     * @return array{approved: int, needs_review: int, reasons: array<int, string>}
     */
    private function emptyResult(): array
    {
        return [
            'approved' => 0,
            'needs_review' => 0,
            'reasons' => [],
        ];
    }

    private function chunkSize(): int
    {
        return max(1, (int) config(
            'scholarship.automation.sweep_chunk_size',
            config('scholarship.auto_approve.sweep_chunk_size', 100),
        ));
    }

    private function validationReason(ValidationException $exception, string $fallback): string
    {
        return (string) (collect($exception->errors())->flatten()->filter()->first() ?? $fallback);
    }
}
