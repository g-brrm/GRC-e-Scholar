<?php

namespace App\Services;

use App\Contracts\PrivateDocumentStorage;
use App\Enums\ScholarshipApplicationPurpose;
use App\Events\RenewalDocumentRejected;
use App\Models\AcademicTerm;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\RenewalWindow;
use App\Models\ScholarshipCycle;
use App\Models\ScholarshipRuleSet;
use App\Models\UpdatingApplication;
use App\Models\UpdatingApplicationAttempt;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ScholarshipApplicationService
{
    public function __construct(private readonly StudentComplianceService $complianceService) {}

    public function attachRenewalDocument(
        RenewalRequest $request,
        string $type,
        UploadedFile $file,
        User $actor,
    ): RenewalDocument {
        if (! in_array($type, ['old_cor', 'gradeslip'], true)) {
            throw ValidationException::withMessages(['type' => 'Only Old COR and Gradeslip documents are accepted.']);
        }

        $isOwner = (int) $request->user_id === (int) $actor->id;
        $isReviewer = $actor->hasEffectivePermission('scholarship.documents.review');

        if (! $isOwner && ! $isReviewer) {
            abort(403);
        }

        if (! in_array($request->status, ['draft', 'submitted', 'pending_review'], true)) {
            throw ValidationException::withMessages([
                'document' => 'Documents can only be changed while the Renewal request is under review.',
            ]);
        }

        validator(['file' => $file], [
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
        ])->validate();

        $objectName = 'renewal-documents/'.$request->id.'/'.$type.'/'.Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
        $storage = app(PrivateDocumentStorage::class);
        $stored = $storage->put($file, $objectName);
        $oldProviderKey = null;

        try {
            $document = DB::transaction(function () use ($request, $type, $actor, $stored, &$oldProviderKey): RenewalDocument {
                $document = $request->renewalDocuments()
                    ->where('type', $type)
                    ->lockForUpdate()
                    ->first();

                if ($document === null) {
                    $document = new RenewalDocument;
                } else {
                    $oldProviderKey = $document->provider_key;
                }

                $document->fill([
                    'renewal_request_id' => $request->id,
                    'type' => $type,
                    'original_name' => $stored->originalName,
                    'mime_type' => $stored->mimeType,
                    'size_bytes' => $stored->sizeBytes,
                    'checksum' => $stored->checksum,
                    'provider' => $stored->provider,
                    'provider_key' => $stored->providerKey,
                    'provider_metadata' => $stored->metadata,
                    'status' => 'pending',
                    'submitted_by' => $actor->id,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_notes' => null,
                ]);
                $document->save();

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'renewal_document_uploaded',
                    $actor,
                    $document,
                    ['type' => $type, 'provider' => $stored->provider],
                );

                return $document;
            });
        } catch (\Throwable $exception) {
            $storage->delete($stored->providerKey);
            throw $exception;
        }

        if (filled($oldProviderKey) && $oldProviderKey !== $stored->providerKey) {
            // The old provider object is intentionally deleted only after the new metadata is committed.
            $storage->delete((string) $oldProviderKey);
        }

        return $document;
    }

    public function verifyRenewalDocument(
        RenewalDocument $document,
        User $actor,
        string $status = 'verified',
        ?string $reviewNotes = null,
    ): RenewalDocument {
        if (! $actor->hasEffectivePermission('scholarship.documents.review')) {
            abort(403);
        }

        if (! in_array($status, ['verified', 'rejected'], true)) {
            throw ValidationException::withMessages(['status' => 'Select a valid document decision.']);
        }

        $reviewNotes = filled($reviewNotes) ? trim((string) $reviewNotes) : null;

        if ($status === 'rejected' && blank($reviewNotes)) {
            throw ValidationException::withMessages(['reviewNotes' => 'A rejection reason is required.']);
        }

        if ($status === 'verified') {
            try {
                $documentExists = filled($document->provider_key)
                    && app(PrivateDocumentStorage::class)->exists($document->provider_key);
            } catch (\Throwable) {
                $documentExists = false;
            }

            if (! $documentExists) {
                throw ValidationException::withMessages([
                    'document' => 'The private document is unavailable and cannot be verified.',
                ]);
            }
        }

        $reviewedDocument = DB::transaction(function () use ($document, $actor, $status, $reviewNotes): RenewalDocument {
            $locked = RenewalDocument::query()
                ->with('renewalRequest')
                ->whereKey($document->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null || ! in_array($locked->renewalRequest?->status, ['draft', 'submitted', 'pending_review'], true)) {
                throw ValidationException::withMessages([
                    'document' => 'This Renewal document is no longer available for review.',
                ]);
            }

            $locked->forceFill([
                'status' => $status,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes,
            ])->save();

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $status === 'verified' ? 'renewal_document_verified' : 'renewal_document_rejected',
                $actor,
                $locked,
                ['type' => $locked->type, 'reason' => $reviewNotes],
            );

            return $locked->fresh(['renewalRequest.user']);
        });

        if ($status === 'rejected' && $reviewedDocument->renewalRequest?->user !== null) {
            event(new RenewalDocumentRejected(
                $reviewedDocument,
                $reviewedDocument->renewalRequest->user,
                (string) $reviewNotes,
            ));
        }

        return $reviewedDocument;
    }

    /**
     * @param  array{academic_term_id: int, purpose: string, opens_at: mixed, closes_at: mixed, is_active?: bool, auto_approve_updating?: bool}  $attributes
     */
    public function createCycle(array $attributes, User $actor): ScholarshipCycle
    {
        if (! $actor->isScholarshipOperator()
            && ! $actor->hasEffectivePermission('renewal.window.manage')) {
            abort(403);
        }

        $purpose = ScholarshipApplicationPurpose::tryFrom((string) $attributes['purpose']);

        if ($purpose === null) {
            throw ValidationException::withMessages(['purpose' => 'Select a valid scholarship application purpose.']);
        }

        $term = AcademicTerm::query()->find($attributes['academic_term_id']);

        if ($term === null) {
            throw ValidationException::withMessages(['academic_term_id' => 'The academic term does not exist.']);
        }

        $opensAt = CarbonImmutable::parse($attributes['opens_at'], 'Asia/Manila');
        $closesAt = CarbonImmutable::parse($attributes['closes_at'], 'Asia/Manila');

        if ($closesAt->lessThanOrEqualTo($opensAt)) {
            throw ValidationException::withMessages(['closes_at' => 'The cycle must close after it opens.']);
        }

        if ($purpose !== ScholarshipApplicationPurpose::Renewal
            && $closesAt->toDateString() !== $opensAt->addDays(6)->toDateString()) {
            throw ValidationException::withMessages([
                'closes_at' => 'Updating cycles must cover exactly seven calendar dates in Asia/Manila.',
            ]);
        }

        return DB::transaction(function () use ($term, $purpose, $opensAt, $closesAt, $attributes, $actor): ScholarshipCycle {
            $cycle = ScholarshipCycle::query()->create([
                'academic_term_id' => $term->id,
                'purpose' => $purpose->value,
                'opens_at' => $opensAt->utc(),
                'closes_at' => $closesAt->utc(),
                'is_active' => $attributes['is_active'] ?? true,
                'auto_approve_updating' => $purpose !== ScholarshipApplicationPurpose::Renewal
                    && (bool) ($attributes['auto_approve_updating'] ?? false),
                'created_by' => $actor->id,
            ]);

            if ($purpose === ScholarshipApplicationPurpose::Renewal) {
                $window = RenewalWindow::query()->create([
                    'academic_term_id' => $term->id,
                    'opens_at' => $opensAt->utc(),
                    'closes_at' => $closesAt->utc(),
                    'is_active' => $attributes['is_active'] ?? true,
                ]);

                $cycle->forceFill(['renewal_window_id' => $window->id])->save();
            }

            return $cycle->fresh(['renewalWindow']);
        });
    }

    public function cycleForRenewalWindow(RenewalWindow $window): ScholarshipCycle
    {
        return DB::transaction(function () use ($window): ScholarshipCycle {
            $lockedWindow = RenewalWindow::query()->whereKey($window->getKey())->lockForUpdate()->firstOrFail();
            $cycle = ScholarshipCycle::query()
                ->where('renewal_window_id', $lockedWindow->id)
                ->first();

            if ($cycle !== null) {
                $hasSubmittedRequest = RenewalRequest::query()
                    ->where('scholarship_cycle_id', $cycle->id)
                    ->where('status', '!=', 'draft')
                    ->exists();

                if (! $hasSubmittedRequest) {
                    $cycle->forceFill([
                        'opens_at' => $lockedWindow->opens_at,
                        'closes_at' => $lockedWindow->closes_at,
                        'is_active' => $lockedWindow->is_active,
                    ])->save();
                }

                return $cycle->fresh(['renewalWindow']);
            }

            return ScholarshipCycle::query()->create([
                'academic_term_id' => $lockedWindow->academic_term_id,
                'renewal_window_id' => $lockedWindow->id,
                'purpose' => ScholarshipApplicationPurpose::Renewal->value,
                'opens_at' => $lockedWindow->opens_at,
                'closes_at' => $lockedWindow->closes_at,
                'is_active' => $lockedWindow->is_active,
                'created_by' => null,
            ]);
        });
    }

    public function startRenewal(User $student, ScholarshipCycle $cycle, ?string $selectedDate = null): RenewalRequest
    {
        if ($cycle->purpose !== ScholarshipApplicationPurpose::Renewal->value) {
            throw ValidationException::withMessages(['cycle' => 'This cycle is not a Renewal period.']);
        }

        return DB::transaction(function () use ($student, $cycle, $selectedDate): RenewalRequest {
            $this->assertCycleOpen($cycle);
            $this->assertCycleTerm($student, $cycle);
            $rules = $this->scopedRules($cycle);

            if (RenewalRequest::query()
                ->where('user_id', $student->id)
                ->where('academic_term_id', $cycle->academic_term_id)
                ->lockForUpdate()
                ->exists()) {
                throw ValidationException::withMessages(['application' => 'You already have a Renewal application for this term.']);
            }

            return RenewalRequest::query()->create([
                'user_id' => $student->id,
                'academic_term_id' => $cycle->academic_term_id,
                'renewal_window_id' => $cycle->renewal_window_id,
                'scholarship_cycle_id' => $cycle->id,
                'scholarship_rule_set_id' => $rules->id,
                'status' => 'draft',
                'selected_renewal_date' => $selectedDate,
            ]);
        });
    }

    public function submitUpdating(User $student, ScholarshipCycle $cycle): UpdatingApplication
    {
        if (! $cycle->isUpdating()) {
            throw ValidationException::withMessages(['cycle' => 'This cycle is not an Updating period.']);
        }

        return DB::transaction(function () use ($student, $cycle): UpdatingApplication {
            $lockedCycle = ScholarshipCycle::query()->whereKey($cycle->getKey())->lockForUpdate()->firstOrFail();
            $this->assertCycleOpen($lockedCycle);
            $this->assertCycleTerm($student, $lockedCycle);
            $rules = $this->scopedRules($lockedCycle);
            $snapshot = $this->complianceService->evaluationSnapshot(
                $student,
                $lockedCycle->academic_term_id,
                $lockedCycle->purpose,
                $rules,
            );
            $existing = UpdatingApplication::query()
                ->where('user_id', $student->id)
                ->where('scholarship_cycle_id', $lockedCycle->id)
                ->lockForUpdate()
                ->first();

            try {
                if ($existing !== null && $existing->status !== 'rejected') {
                    throw ValidationException::withMessages([
                        'application' => 'You already have an Updating application for this cycle.',
                    ]);
                }

                $attemptNumber = ($existing?->attempt_number ?? 0) + 1;
                $attributes = [
                    'user_id' => $student->id,
                    'academic_term_id' => $lockedCycle->academic_term_id,
                    'scholarship_cycle_id' => $lockedCycle->id,
                    'scholarship_rule_set_id' => $rules->id,
                    'status' => $this->submissionStatus($snapshot),
                    'rule_snapshot' => $rules->snapshot(),
                    'evaluation_snapshot' => $snapshot,
                    'submitted_at' => now(),
                    'attempt_number' => $attemptNumber,
                    'approval_source' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                    'review_notes' => null,
                ];

                if ($existing === null) {
                    $application = UpdatingApplication::query()->create($attributes);
                } else {
                    $existing->forceFill($attributes)->save();
                    $application = $existing->fresh();
                }

                UpdatingApplicationAttempt::query()->create([
                    'updating_application_id' => $application->id,
                    'attempt_number' => $attemptNumber,
                    'status' => $application->status,
                    'submitted_at' => $application->submitted_at,
                    'rule_snapshot' => $application->rule_snapshot,
                    'compliance_snapshot' => $application->evaluation_snapshot,
                ]);

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    $attemptNumber === 1 ? 'updating_submitted' : 'updating_resubmitted',
                    $student,
                    $application,
                    [
                        'purpose' => $lockedCycle->purpose,
                        'rule_version' => $rules->version,
                        'attempt_number' => $attemptNumber,
                        'resubmission' => $attemptNumber > 1,
                    ],
                );

                if ($lockedCycle->auto_approve_updating
                    && ! ($snapshot['policy_pending'] ?? true)
                    && ($snapshot['requirements_complete'] ?? false)) {
                    return app(ScholarshipReviewService::class)->autoApproveUpdating($application);
                }

                return $application->fresh();
            } catch (QueryException $exception) {
                if ($exception->getCode() !== '23000') {
                    throw $exception;
                }

                throw ValidationException::withMessages(['application' => 'You already submitted an application for this cycle.']);
            }
        });
    }

    public function submitRenewal(User $student, ScholarshipCycle $cycle, ?string $selectedDate = null): RenewalRequest
    {
        if ($cycle->purpose !== ScholarshipApplicationPurpose::Renewal->value) {
            throw ValidationException::withMessages(['cycle' => 'This cycle is not a Renewal period.']);
        }

        return DB::transaction(function () use ($student, $cycle, $selectedDate): RenewalRequest {
            $this->assertCycleOpen($cycle);
            $this->assertCycleTerm($student, $cycle);
            $rules = $this->scopedRules($cycle);

            $existing = RenewalRequest::query()
                ->where('user_id', $student->id)
                ->where('academic_term_id', $cycle->academic_term_id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->status !== 'draft') {
                throw ValidationException::withMessages(['application' => 'You already submitted an application for this term.']);
            }

            if ($selectedDate !== null) {
                CarbonImmutable::parse($selectedDate, 'Asia/Manila');
            }

            $snapshot = $this->complianceService->evaluationSnapshot(
                $student,
                $cycle->academic_term_id,
                $cycle->purpose,
                $rules,
            );

            $attributes = [
                'user_id' => $student->id,
                'academic_term_id' => $cycle->academic_term_id,
                'renewal_window_id' => $cycle->renewal_window_id,
                'scholarship_cycle_id' => $cycle->id,
                'scholarship_rule_set_id' => $rules->id,
                'status' => $this->submissionStatus($snapshot),
                'selected_renewal_date' => $selectedDate,
                'rule_snapshot' => $rules->snapshot(),
                'compliance_snapshot' => $snapshot,
                'submitted_at' => now(),
            ];

            if ($existing !== null) {
                $existing->forceFill($attributes)->save();

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'renewal_submitted',
                    $student,
                    $existing,
                    ['rule_version' => $rules->version, 'resubmission' => true],
                );

                return $existing->fresh();
            }

            $request = RenewalRequest::query()->create($attributes);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'renewal_submitted',
                $student,
                $request,
                ['rule_version' => $rules->version, 'resubmission' => false],
            );

            return $request;
        });
    }

    private function assertCycleOpen(ScholarshipCycle $cycle): void
    {
        if (! $cycle->isOpen(now('Asia/Manila'))) {
            throw ValidationException::withMessages(['cycle' => 'This scholarship application cycle is closed.']);
        }
    }

    private function assertCycleTerm(User $student, ScholarshipCycle $cycle): void
    {
        if ($student->academicTerms()->whereKey($cycle->academic_term_id)->doesntExist()) {
            throw ValidationException::withMessages(['academic_term_id' => 'The student is not enrolled in this academic term.']);
        }
    }

    private function scopedRules(ScholarshipCycle $cycle): ScholarshipRuleSet
    {
        $rules = ScholarshipRuleSet::forTermAndPurpose($cycle->academic_term_id, $cycle->purpose);

        if ($rules === null) {
            throw ValidationException::withMessages(['rule_set' => 'No published rules exist for this term and application purpose.']);
        }

        return $rules;
    }

    /**
     * @param  array{policy_pending: bool, requirements_complete: bool}  $snapshot
     */
    private function submissionStatus(array $snapshot): string
    {
        return $snapshot['policy_pending'] || ! $snapshot['requirements_complete']
            ? 'pending_review'
            : 'submitted';
    }
}
