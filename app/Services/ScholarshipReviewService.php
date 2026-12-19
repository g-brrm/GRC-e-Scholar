<?php

namespace App\Services;

use App\Enums\ScholarshipApplicationPurpose;
use App\Events\RenewalApproved;
use App\Events\RenewalRejected;
use App\Events\RenewalReversed;
use App\Events\UpdatingApproved;
use App\Events\UpdatingRejected;
use App\Models\AcademicTerm;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\ScholarshipOverrideDecision;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\UpdatingApplicationAttempt;
use App\Models\User;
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

        return $this->approveUpdatingForActor($application, $actor, 'manual');
    }

    public function autoApproveUpdating(UpdatingApplication $application): UpdatingApplication
    {
        return $this->approveUpdatingForActor($application, null, 'system_auto');
    }

    private function approveUpdatingForActor(
        UpdatingApplication $application,
        ?User $actor,
        string $source,
    ): UpdatingApplication {
        $approvedApplication = DB::transaction(function () use ($application, $actor, $source): UpdatingApplication {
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

            if ($source === 'system_auto') {
                if ($locked->scholarshipCycle?->auto_approve_updating !== true
                    || ! $locked->scholarshipCycle->isUpdating()) {
                    throw ValidationException::withMessages([
                        'application' => 'System approval is not enabled for this Updating cycle.',
                    ]);
                }

                if (($currentSnapshot['policy_pending'] ?? true) === true) {
                    throw ValidationException::withMessages([
                        'application' => 'The approval policy reference is missing for this rule version.',
                    ]);
                }

                if (! ($currentSnapshot['requirements_complete'] ?? false)) {
                    throw ValidationException::withMessages([
                        'application' => 'Current requirements are incomplete; this application must remain pending review.',
                    ]);
                }
            }

            $this->ensureSnapshotCanBeApproved($currentSnapshot);

            $locked->forceFill([
                'status' => 'approved',
                'reviewed_by' => $actor?->id,
                'reviewed_at' => now(),
                'approval_source' => $source,
            ])->save();

            UpdatingApplicationAttempt::query()
                ->where('updating_application_id', $locked->id)
                ->where('attempt_number', $locked->attempt_number)
                ->update([
                    'status' => 'approved',
                    'decision_source' => $source,
                    'reviewed_by' => $actor?->id,
                    'reviewed_at' => $locked->reviewed_at,
                    'review_notes' => null,
                    'updated_at' => now(),
                ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'updating_approved',
                $actor,
                $locked,
                [
                    'actor_type' => $source === 'system_auto' ? 'system' : 'user',
                    'approval_source' => $source,
                    'rule_version' => $locked->scholarshipRuleSet->version,
                    'submitted_evaluated_at' => $locked->evaluation_snapshot['evaluated_at'] ?? null,
                    'approved_evaluated_at' => $currentSnapshot['evaluated_at'],
                ],
            );

            return $locked->fresh(['user']);
        });

        event(new UpdatingApproved($approvedApplication, $approvedApplication->user));

        return $approvedApplication;
    }

    public function approveRenewal(
        RenewalRequest $request,
        User $actor,
    ): RenewalRequest {
        $this->ensureRenewalApprovalAccess($actor);

        return $this->approveRenewalForActor($request, $actor, 'manual');
    }

    public function autoApproveRenewal(RenewalRequest $request): RenewalRequest
    {
        return $this->approveRenewalForActor($request, null, 'system_auto');
    }

    private function approveRenewalForActor(
        RenewalRequest $request,
        ?User $actor,
        string $source,
    ): RenewalRequest {
        $approvedRequest = DB::transaction(function () use ($request, $actor, $source): RenewalRequest {
            $locked = RenewalRequest::query()
                ->with(['user', 'scholarshipRuleSet', 'scholarshipCycle', 'renewalDocuments'])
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

            if ($source === 'system_auto') {
                if ($locked->scholarshipCycle?->auto_approve_renewal !== true
                    || ! $locked->scholarshipCycle->isRenewal()) {
                    throw ValidationException::withMessages([
                        'renewal' => 'System auto-approval is not enabled for this Renewal cycle.',
                    ]);
                }

                if ($locked->renewalDocuments->contains(fn ($doc): bool => in_array($doc->status, ['pending', 'rejected'], true))) {
                    throw ValidationException::withMessages([
                        'renewal' => 'Pending or rejected documents require manual review before approval.',
                    ]);
                }
            }

            $currentSnapshot = $this->assertRenewalReadyForFinalization($locked);

            if ($source === 'system_auto') {
                if (($currentSnapshot['policy_pending'] ?? true) === true) {
                    throw ValidationException::withMessages([
                        'renewal' => 'The approval policy reference is missing for this rule version.',
                    ]);
                }

                if (! ($currentSnapshot['requirements_complete'] ?? false)) {
                    throw ValidationException::withMessages([
                        'renewal' => 'Current requirements are incomplete; this renewal must remain pending review.',
                    ]);
                }
            }

            $locked->forceFill([
                'status' => 'approved',
                'approval_source' => $source,
                'reviewed_by' => $actor?->id,
                'reviewed_at' => now(),
            ])->save();

            $locked->attempts()->latest('attempt_number')->first()?->forceFill([
                'status' => 'approved',
                'decision_source' => $source,
                'reviewed_by' => $actor?->id,
                'reviewed_at' => $locked->reviewed_at,
                'review_notes' => null,
            ])?->save();

            if ($source === 'system_auto') {
                app(ScholarshipVoucherService::class)->issueForSystemAuto($locked);
            } else {
                app(ScholarshipVoucherService::class)->issueFor($locked, $actor);
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'renewal_approved',
                $actor,
                $locked,
                [
                    'actor_type' => $source === 'system_auto' ? 'system' : 'user',
                    'approval_source' => $source,
                    'rule_version' => $locked->scholarshipRuleSet->version,
                    'submitted_evaluated_at' => $locked->compliance_snapshot['evaluated_at'] ?? null,
                    'approved_evaluated_at' => $currentSnapshot['evaluated_at'],
                ],
            );

            return $locked->fresh(['user']);
        });

        event(new RenewalApproved($approvedRequest, $approvedRequest->user));

        return $approvedRequest;
    }

    public function reverseRenewal(RenewalRequest $request, User $actor, string $reason): RenewalRequest
    {
        abort_unless($actor->canOverrideScholarshipDecisions(), 403);
        $reason = trim($reason);

        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages([
                'renewalReversalReason' => 'A written reason (at least 3 characters) is required.',
            ]);
        }

        $reversedRequest = DB::transaction(function () use ($request, $actor, $reason): RenewalRequest {
            $locked = RenewalRequest::query()
                ->with('user')
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'approved') {
                throw ValidationException::withMessages([
                    'renewal' => 'Only an approved Renewal request can be reversed.',
                ]);
            }

            $voucherIssue = $locked->voucherIssues()
                ->reorder('issue_number', 'desc')
                ->first();
            $legacyVoucherStatus = $voucherIssue === null
                ? $locked->scholarshipVoucher()->value('status')
                : null;
            $previousState = [
                'status' => $locked->status,
                'reviewed_by' => $locked->reviewed_by,
                'reviewed_at' => $locked->reviewed_at?->toIso8601String(),
                'voucher_status' => $voucherIssue?->status ?? $legacyVoucherStatus,
            ];

            $voidedIssue = app(ScholarshipVoucherService::class)
                ->voidForRenewalReversal($locked, $actor, $reason);

            $locked->forceFill([
                'status' => 'reversed',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ])->save();

            $locked->attempts()->latest('attempt_number')->first()?->forceFill([
                'status' => 'reversed',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => $reason,
            ])?->save();

            ScholarshipOverrideDecision::query()->create([
                'user_id' => $locked->user_id,
                'academic_term_id' => $locked->academic_term_id,
                'renewal_request_id' => $locked->id,
                'decision_type' => 'renewal_approval_reversed',
                'reason' => $reason,
                'previous_state' => $previousState,
                'new_state' => [
                    'status' => 'reversed',
                    'voucher_status' => $voidedIssue?->status,
                ],
                'approved_by' => $actor->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'renewal_approval_reversed',
                $actor,
                $locked,
                [
                    'reason' => $reason,
                    'previous_state' => $previousState,
                    'new_status' => 'reversed',
                    'voucher_issue_id' => $voidedIssue?->id,
                ],
            );

            return $locked->fresh(['user', 'scholarshipVoucher', 'voucherIssues']);
        });

        event(new RenewalReversed($reversedRequest, $reversedRequest->user, $reason));

        return $reversedRequest;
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
     * Final Renewal approval is available to Admin Head only.
     *
     * @param  array<int, int|string>  $requestIds
     * @return array{requested: int, approved: array<int, array{id: int, student: string}>, skipped: array<int, array{id: int, student: string, reason: string}>}
     */
    public function bulkApproveRenewal(
        array $requestIds,
        User $actor,
        bool $autoVerifyPendingDocuments = false,
    ): array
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
            fn (Model $request): Model => $autoVerifyPendingDocuments
                ? $this->approveRenewalWithPendingDocuments($request, $actor)
                : $this->approveRenewal($request, $actor),
        );
    }

    private function approveRenewalWithPendingDocuments(RenewalRequest $request, User $actor): RenewalRequest
    {
        return DB::transaction(function () use ($request, $actor): RenewalRequest {
            $locked = RenewalRequest::query()
                ->with('renewalDocuments')
                ->whereKey($request->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->renewalDocuments->contains(
                fn (RenewalDocument $document): bool => $document->status === 'rejected',
            )) {
                throw ValidationException::withMessages([
                    'document' => 'Rejected documents cannot be auto-verified.',
                ]);
            }

            $applicationService = app(ScholarshipApplicationService::class);
            foreach ($locked->renewalDocuments->where('status', 'pending') as $pendingDocument) {
                $applicationService->verifyRenewalDocument($pendingDocument, $actor, 'verified');
            }

            return $this->approveRenewal($locked->fresh(), $actor);
        });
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

            if ($locked instanceof UpdatingApplication) {
                UpdatingApplicationAttempt::query()
                    ->where('updating_application_id', $locked->id)
                    ->where('attempt_number', $locked->attempt_number)
                    ->update([
                        'status' => 'rejected',
                        'decision_source' => 'manual',
                        'reviewed_by' => $actor->id,
                        'reviewed_at' => $locked->reviewed_at,
                        'review_notes' => $reason,
                        'updated_at' => now(),
                    ]);
            } elseif ($locked instanceof RenewalRequest) {
                $locked->attempts()->latest('attempt_number')->first()?->forceFill([
                    'status' => 'rejected',
                    'reviewed_by' => $actor->id,
                    'reviewed_at' => $locked->reviewed_at,
                    'review_notes' => $reason,
                ])?->save();
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $locked instanceof RenewalRequest ? 'renewal_rejected' : 'scholarship_application_rejected',
                $actor,
                $locked,
                ['reason' => $reason],
            );

            return $locked->fresh(['user']);
        });

        if ($rejectedApplication instanceof RenewalRequest) {
            event(new RenewalRejected($rejectedApplication, $rejectedApplication->user, $reason));
        } elseif ($rejectedApplication instanceof UpdatingApplication) {
            event(new UpdatingRejected($rejectedApplication, $rejectedApplication->user, $reason));
        }

        return $rejectedApplication;
    }

    public function overrideUpdatingDecision(
        UpdatingApplication $application,
        User $actor,
        string $action,
        string $reason,
    ): UpdatingApplication {
        $this->ensureUpdatingOverrideAccess($actor);

        if (! in_array($action, ['reopen', 'reverse'], true)) {
            throw ValidationException::withMessages(['action' => 'Choose a valid Updating decision override.']);
        }

        $reason = trim($reason);

        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages([
                'reason' => 'A reason of at least 3 characters is required for this decision override.',
            ]);
        }

        return DB::transaction(function () use ($application, $actor, $action, $reason): UpdatingApplication {
            $locked = UpdatingApplication::query()
                ->whereKey($application->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $requiredStatus = $action === 'reopen' ? 'rejected' : 'approved';

            if ($locked->status !== $requiredStatus) {
                throw ValidationException::withMessages([
                    'application' => $action === 'reopen'
                        ? 'Only a rejected Updating application can be reopened.'
                        : 'Only an approved Updating application can be reversed.',
                ]);
            }

            $previousState = [
                'status' => $locked->status,
                'approval_source' => $locked->approval_source,
                'reviewed_by' => $locked->reviewed_by,
                'reviewed_at' => $locked->reviewed_at?->toIso8601String(),
                'review_notes' => $locked->review_notes,
                'attempt_number' => $locked->attempt_number,
            ];
            $newStatus = $action === 'reopen' ? 'pending_review' : 'reversed';

            $locked->forceFill([
                'status' => $newStatus,
                'approval_source' => $action === 'reopen' ? null : $locked->approval_source,
                'reviewed_by' => $action === 'reopen' ? null : $actor->id,
                'reviewed_at' => $action === 'reopen' ? null : now(),
                'review_notes' => $action === 'reopen' ? null : $reason,
            ])->save();

            ScholarshipOverrideDecision::query()->create([
                'user_id' => $locked->user_id,
                'academic_term_id' => $locked->academic_term_id,
                'updating_application_id' => $locked->id,
                'decision_type' => $action === 'reopen'
                    ? 'updating_reopened'
                    : 'updating_approval_reversed',
                'reason' => $reason,
                'previous_state' => $previousState,
                'new_state' => [
                    'status' => $newStatus,
                    'approval_source' => $locked->approval_source,
                    'attempt_number' => $locked->attempt_number,
                ],
                'approved_by' => $actor->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $action === 'reopen'
                    ? 'updating_application_reopened'
                    : 'updating_application_approval_reversed',
                $actor,
                $locked,
                [
                    'reason' => $reason,
                    'previous_state' => $previousState,
                    'new_status' => $newStatus,
                    'attempt_number' => $locked->attempt_number,
                ],
            );

            return $locked->fresh(['user']);
        });
    }

    public function overrideRenewalDocument(
        RenewalDocument $document,
        User $actor,
        string $reason,
    ): RenewalDocument {
        abort_unless($actor->canOverrideScholarshipDecisions(), 403);

        $reason = trim($reason);

        if (mb_strlen($reason) < 3) {
            throw ValidationException::withMessages([
                'overrideReason' => 'A written reason (at least 3 characters) is required for an override.',
            ]);
        }

        return DB::transaction(function () use ($document, $actor, $reason): RenewalDocument {
            $locked = RenewalDocument::query()
                ->with('renewalRequest')
                ->whereKey($document->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $request = $locked->renewalRequest;

            if ($request === null || ! in_array($request->status, ['draft', 'submitted', 'pending_review'], true)) {
                throw ValidationException::withMessages([
                    'document' => 'This Renewal document can no longer be overridden.',
                ]);
            }

            $previousState = [
                'status' => $locked->status,
                'reviewed_by' => $locked->reviewed_by,
                'reviewed_at' => $locked->reviewed_at?->toIso8601String(),
                'review_notes' => $locked->review_notes,
            ];

            $locked->forceFill([
                'status' => 'verified',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => 'Overridden: '.$reason,
            ])->save();

            ScholarshipOverrideDecision::query()->create([
                'user_id' => $request->user_id,
                'academic_term_id' => $request->academic_term_id,
                'renewal_request_id' => $request->id,
                'decision_type' => 'renewal_document_override',
                'requirement_key' => $locked->type,
                'reason' => $reason,
                'previous_state' => $previousState,
                'new_state' => [
                    'status' => 'verified',
                    'reviewed_by' => $actor->id,
                ],
                'approved_by' => $actor->id,
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'renewal_document_overridden',
                $actor,
                $locked,
                [
                    'type' => $locked->type,
                    'reason' => $reason,
                    'previous_state' => $previousState,
                ],
            );

            return $locked->fresh(['renewalRequest.user']);
        });
    }

    /** @return array<string, mixed> */
    public function assertRenewalReadyForFinalization(RenewalRequest $request): array
    {
        $request->loadMissing(['user', 'scholarshipRuleSet', 'renewalWindow']);

        if (AcademicTerm::activeId() !== (int) $request->academic_term_id) {
            throw ValidationException::withMessages([
                'application' => 'This Renewal request is not attached to the current active academic term.',
            ]);
        }

        $window = $request->renewalWindow;
        $submittedAt = $request->submitted_at;

        if ($window === null
            || (int) $window->academic_term_id !== (int) $request->academic_term_id
            || $submittedAt === null
            || $submittedAt->lt($window->opens_at)
            || $submittedAt->gt($window->closes_at)) {
            throw ValidationException::withMessages([
                'application' => 'This Renewal request has invalid submission dates for its academic term and application window.',
            ]);
        }

        $this->ensureSnapshotIntegrity(
            $request->compliance_snapshot,
            $request->scholarshipRuleSet,
            $request->academic_term_id,
            ScholarshipApplicationPurpose::Renewal->value,
        );

        $currentSnapshot = app(StudentComplianceService::class)->evaluationSnapshot(
            $request->user,
            $request->academic_term_id,
            ScholarshipApplicationPurpose::Renewal->value,
            $request->scholarshipRuleSet,
            $request,
        );
        $this->ensureSnapshotCanBeApproved($currentSnapshot);

        return $currentSnapshot;
    }

    private function ensureUpdatingApprovalAccess(User $actor): void
    {
        if ($actor->isScholarshipOperator()
            || $actor->hasEffectivePermission('scholarship.applications.approve')) {
            return;
        }

        abort(403);
    }

    private function ensureUpdatingOverrideAccess(User $actor): void
    {
        abort_unless($actor->isSuperAdmin() || $actor->isScholarshipOperator(), 403);
    }

    private function ensureRenewalApprovalAccess(User $actor): void
    {
        abort_unless(
            $actor->hasEffectivePermission('renewal.requests.approve'),
            403,
        );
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

        if (($snapshot['policy_pending'] ?? true)) {
            throw ValidationException::withMessages([
                'application' => 'The approval policy reference is missing for this rule version. Publish a referenced policy before approval.',
            ]);
        }

        if (! ($snapshot['requirements_complete'] ?? false)) {
            throw ValidationException::withMessages([
                'application' => 'This application cannot be approved until all current requirements are complete.',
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
