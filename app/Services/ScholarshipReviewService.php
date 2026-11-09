<?php

namespace App\Services;

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\RenewalRequest;
use App\Models\ScholarshipOverrideDecision;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScholarshipReviewService
{
    public function approveUpdating(
        UpdatingApplication $application,
        User $actor,
    ): UpdatingApplication {
        $this->ensureUpdatingApprovalAccess($actor);

        return DB::transaction(function () use ($application, $actor): UpdatingApplication {
            $locked = UpdatingApplication::query()
                ->with(['user', 'scholarshipRuleSet', 'scholarshipCycle'])
                ->whereKey($application->getKey())
                ->lockForUpdate()
                ->first();
            $this->ensurePending($locked, 'updating application');
            $this->ensureSnapshotIntegrity(
                $locked->evaluation_snapshot,
                $locked->scholarshipRuleSet,
                $locked->academic_term_id,
                $locked->scholarshipCycle?->purpose,
            );
            $currentSnapshot = app(StudentComplianceService::class)->evaluationSnapshot(
                $locked->user,
                $locked->academic_term_id,
                (string) $locked->scholarshipCycle?->purpose,
                $locked->scholarshipRuleSet,
            );
            $this->ensureSnapshotCanBeApproved($currentSnapshot);

            $locked->forceFill([
                'status' => 'approved',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'updating_approved',
                $actor,
                $locked,
                [
                    'rule_version' => $locked->scholarshipRuleSet->version,
                    'submitted_evaluated_at' => $locked->evaluation_snapshot['evaluated_at'] ?? null,
                    'approved_evaluated_at' => $currentSnapshot['evaluated_at'],
                ],
            );

            return $locked->fresh();
        });
    }

    public function approveRenewal(
        RenewalRequest $request,
        User $actor,
    ): RenewalRequest {
        $this->ensureRenewalApprovalAccess($actor);

        $approvedRequest = DB::transaction(function () use ($request, $actor): RenewalRequest {
            $locked = RenewalRequest::query()
                ->with(['user', 'scholarshipRuleSet'])
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->first();
            $this->ensurePending($locked, 'renewal request');
            $this->ensureSnapshotIntegrity(
                $locked->compliance_snapshot,
                $locked->scholarshipRuleSet,
                $locked->academic_term_id,
                ScholarshipApplicationPurpose::Renewal->value,
            );
            $currentSnapshot = app(StudentComplianceService::class)->evaluationSnapshot(
                $locked->user,
                $locked->academic_term_id,
                ScholarshipApplicationPurpose::Renewal->value,
                $locked->scholarshipRuleSet,
                $locked,
            );
            $this->ensureSnapshotCanBeApproved($currentSnapshot);

            $locked->forceFill([
                'status' => 'approved',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            app(ScholarshipVoucherService::class)->issueFor($locked, $actor);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'renewal_approved',
                $actor,
                $locked,
                [
                    'rule_version' => $locked->scholarshipRuleSet->version,
                    'submitted_evaluated_at' => $locked->compliance_snapshot['evaluated_at'] ?? null,
                    'approved_evaluated_at' => $currentSnapshot['evaluated_at'],
                ],
            );

            return $locked->fresh(['user']);
        });

        $this->notifyRenewalDecision($approvedRequest, true);

        return $approvedRequest;
    }

    /**
     * Approve selected Updating applications independently so one stale record
     * cannot roll back valid decisions for the rest of the selection.
     *
     * @param  array<int, int|string>  $applicationIds
     * @return array{requested: int, approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    public function bulkApproveUpdating(array $applicationIds, User $actor): array
    {
        $this->ensureUpdatingApprovalAccess($actor);
        $normalizedIds = $this->normalizeIds($applicationIds);
        $items = UpdatingApplication::query()
            ->with('user')
            ->whereIn('id', $normalizedIds)
            ->get()
            ->keyBy('id');

        return $this->runBulkApproval(
            $normalizedIds->all(),
            $actor,
            'updating',
            fn (int $id): ?Model => $items->get($id),
            fn (Model $application): Model => $this->approveUpdating($application, $actor),
        );
    }

    /**
     * Final Renewal approval is available to the Scholarship Head and Super Admin.
     *
     * @param  array<int, int|string>  $requestIds
     * @return array{requested: int, approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    public function bulkApproveRenewal(array $requestIds, User $actor): array
    {
        $this->ensureRenewalApprovalAccess($actor);
        $normalizedIds = $this->normalizeIds($requestIds);
        $items = RenewalRequest::query()
            ->with('user')
            ->whereIn('id', $normalizedIds)
            ->get()
            ->keyBy('id');

        return $this->runBulkApproval(
            $normalizedIds->all(),
            $actor,
            'renewal',
            fn (int $id): ?Model => $items->get($id),
            fn (Model $request): Model => $this->approveRenewal($request, $actor),
        );
    }

    public function reject(Model $application, User $actor, string $reason): Model
    {
        $this->ensureReviewAccess($actor);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'A rejection reason is required.']);
        }

        $rejectedApplication = DB::transaction(function () use ($application, $actor, $reason): Model {
            $modelClass = $application::class;
            $locked = $modelClass::query()->whereKey($application->getKey())->lockForUpdate()->first();
            $this->ensurePending($locked, 'scholarship application');

            $locked->forceFill([
                'status' => 'rejected',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                $locked instanceof UpdatingApplication ? 'review_notes' : 'notes' => $reason,
            ])->save();

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $locked instanceof RenewalRequest ? 'renewal_rejected' : 'scholarship_application_rejected',
                $actor,
                $locked,
                ['reason' => $reason],
            );

            return $locked->fresh($locked instanceof RenewalRequest ? ['user'] : []);
        });

        if ($rejectedApplication instanceof RenewalRequest) {
            $this->notifyRenewalDecision($rejectedApplication, false, $reason);
        }

        return $rejectedApplication;
    }

    public function approveRenewalWithOverride(
        RenewalRequest $request,
        User $actor,
        string $reason,
    ): RenewalRequest {
        abort_unless($actor->hasRole('superadmin'), 403);

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'overrideReason' => 'A reason is required for a Super Admin override.',
            ]);
        }

        if (mb_strlen($reason) > 2000) {
            throw ValidationException::withMessages([
                'overrideReason' => 'The override reason may not exceed 2000 characters.',
            ]);
        }

        $approvedRequest = DB::transaction(function () use ($request, $actor, $reason): RenewalRequest {
            $locked = RenewalRequest::query()
                ->with(['user', 'scholarshipRuleSet'])
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->first();
            $this->ensurePending($locked, 'renewal request');
            $this->ensureSnapshotIntegrity(
                $locked->compliance_snapshot,
                $locked->scholarshipRuleSet,
                $locked->academic_term_id,
                ScholarshipApplicationPurpose::Renewal->value,
            );

            $currentSnapshot = app(StudentComplianceService::class)->evaluationSnapshot(
                $locked->user,
                $locked->academic_term_id,
                ScholarshipApplicationPurpose::Renewal->value,
                $locked->scholarshipRuleSet,
                $locked,
            );
            $previousState = [
                'status' => $locked->status,
                'compliance_snapshot' => $locked->compliance_snapshot,
                'current_evaluation_snapshot' => $currentSnapshot,
            ];

            $locked->forceFill([
                'status' => 'approved',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            $voucher = app(ScholarshipVoucherService::class)->issueFor($locked, $actor);
            $newState = [
                'status' => $locked->status,
                'voucher_id' => $voucher->id,
                'requirements_complete_at_submission' => (bool) data_get($locked->compliance_snapshot, 'requirements_complete'),
            ];
            $requirementKey = collect($currentSnapshot['requirements'] ?? [])
                ->filter(fn (mixed $requirement): bool => is_array($requirement) && ! ($requirement['is_complete'] ?? false))
                ->keys()
                ->implode(',');

            $decision = ScholarshipOverrideDecision::query()->create([
                'user_id' => $locked->user_id,
                'academic_term_id' => $locked->academic_term_id,
                'renewal_request_id' => $locked->id,
                'decision_type' => 'renewal_eligibility_exception',
                'requirement_key' => $requirementKey !== '' ? $requirementKey : 'renewal_eligibility',
                'reason' => $reason,
                'previous_state' => $previousState,
                'new_state' => $newState,
                'approved_by' => $actor->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'renewal_approved_override',
                $actor,
                $locked,
                [
                    'decision_id' => $decision->id,
                    'reason' => $reason,
                    'previous_state' => $previousState,
                    'new_state' => $newState,
                ],
            );

            return $locked->fresh(['user']);
        });

        $this->notifyRenewalDecision($approvedRequest, true);

        return $approvedRequest;
    }

    private function ensureUpdatingApprovalAccess(User $actor): void
    {
        if ($actor->isScholarshipOperator()
            || $actor->hasEffectivePermission('scholarship.applications.approve')) {
            return;
        }

        abort(403);
    }

    private function notifyRenewalDecision(RenewalRequest $request, bool $approved, ?string $reason = null): void
    {
        $request->user?->notify(new StudentPortalNotification(
            title: $approved ? 'Renewal approved' : 'Renewal request update',
            message: $approved
                ? 'Your renewal request has been approved. Your voucher is ready to view.'
                : 'Your renewal request was not approved. Review the reason and contact the Scholarship Office if you need help: '.(string) $reason,
            url: $approved ? route('student.vouchers') : route('student.renewal'),
            icon: $approved ? 'ticket' : 'document-text',
        ));
    }

    private function ensureRenewalApprovalAccess(User $actor): void
    {
        if ($actor->isScholarshipHead() || $actor->hasRole('superadmin')) {
            return;
        }

        throw ValidationException::withMessages([
            'application' => 'Only a Scholarship Head or Super Admin can finalize a Renewal request.',
        ]);
    }

    private function ensureReviewAccess(User $actor): void
    {
        if ($actor->isScholarshipOperator()
            || $actor->hasEffectivePermission('scholarship.applications.review')) {
            return;
        }

        abort(403);
    }

    /**
     * @param  array<int, int|string>  $ids
     * @param  callable(int): ?Model  $finder
     * @param  callable(Model): Model  $approver
     * @return array{requested: int, approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    private function runBulkApproval(
        array $ids,
        User $actor,
        string $workflow,
        callable $finder,
        callable $approver,
    ): array {
        $normalizedIds = $this->normalizeIds($ids);
        $approved = [];
        $skipped = [];

        foreach ($normalizedIds as $id) {
            $item = $finder($id);
            $student = $item?->user?->name ?? "Record #{$id}";

            if ($item === null) {
                $reason = 'The selected record no longer exists.';
                $skipped[] = ['id' => $id, 'student' => $student, 'reason' => $reason];
                $this->recordBulkSkip($actor, null, $workflow, $id, $reason);

                continue;
            }

            try {
                $reviewed = $approver($item);
                $approved[] = [
                    'id' => (int) $reviewed->getKey(),
                    'student' => $reviewed->user?->name ?? $student,
                ];
            } catch (ValidationException $exception) {
                $reason = (string) (collect($exception->errors())->flatten()->first()
                    ?? 'The record failed the final approval checks.');
                $skipped[] = [
                    'id' => $id,
                    'student' => $student,
                    'reason' => $reason,
                ];
                $this->recordBulkSkip($actor, $item, $workflow, $id, $reason);
            }
        }

        return [
            'requested' => $normalizedIds->count(),
            'approved' => $approved,
            'skipped' => $skipped,
        ];
    }

    /**
     * @param  array<int, int|string>  $ids
     * @return Collection<int, int>
     */
    private function normalizeIds(array $ids): Collection
    {
        return collect($ids)
            ->filter(fn (mixed $id): bool => is_numeric($id) && (int) $id > 0)
            ->map(fn (mixed $id): int => (int) $id)
            ->unique()
            ->values();
    }

    private function recordBulkSkip(
        User $actor,
        ?Model $item,
        string $workflow,
        int $id,
        string $reason,
    ): void {
        app(SecurityAuditService::class)->recordRequired(
            'scholarship',
            'scholarship_bulk_approval_skipped',
            $actor,
            $item,
            [
                'workflow' => $workflow,
                'requested_id' => $id,
                'reason' => $reason,
            ],
        );
    }

    private function ensurePending(?Model $model, string $label): void
    {
        if ($model === null || ! in_array($model->getAttribute('status'), ['submitted', 'pending_review'], true)) {
            throw ValidationException::withMessages([
                'application' => "This {$label} has already been finalized or does not exist.",
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    private function ensureSnapshotCanBeApproved(?array $snapshot): void
    {
        if ($snapshot === null || $snapshot === []) {
            throw ValidationException::withMessages([
                'application' => 'This application has no immutable compliance snapshot and must remain pending review.',
            ]);
        }

        if (($snapshot['policy_pending'] ?? true) || ! ($snapshot['requirements_complete'] ?? false)) {
            throw ValidationException::withMessages([
                'application' => 'This application cannot be approved while policy or requirements remain unresolved.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     */
    private function ensureSnapshotIntegrity(
        ?array $snapshot,
        ?ScholarshipRuleSet $rules,
        int $termId,
        ?string $purpose,
    ): void {
        if ($rules === null
            || $purpose === null
            || (int) $rules->academic_term_id !== $termId
            || $rules->purpose !== $purpose
            || ! is_array($snapshot)
            || (int) data_get($snapshot, 'rule_set.id') !== (int) $rules->id
            || (int) data_get($snapshot, 'term_id') !== $termId
            || data_get($snapshot, 'purpose') !== $purpose) {
            throw ValidationException::withMessages([
                'application' => 'This application does not have a valid immutable scoped compliance snapshot and must remain pending review.',
            ]);
        }
    }
}
