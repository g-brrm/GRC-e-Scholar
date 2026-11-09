<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\GratisHour;
use App\Models\StudentDutyAssignment;
use App\Models\StudentDutyBatch;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentDutyAssignmentService
{
    public function saveBatch(
        AcademicTerm $term,
        int $batchNumber,
        string $startsOn,
        string $endsOn,
        User $actor,
    ): StudentDutyBatch {
        $this->authorizeManager($actor);
        $batch = DB::transaction(fn (): StudentDutyBatch => $this->persistBatch(
            $term,
            $batchNumber,
            $startsOn,
            $endsOn,
            $actor,
        ));
        $this->recordBatchSaved($term, $batch, $actor);

        return $batch;
    }

    /**
     * @param  array<int, array{starts_on: string, ends_on: string}>  $batchDates
     * @return array<int, StudentDutyBatch>
     */
    public function saveBatches(AcademicTerm $term, array $batchDates, User $actor): array
    {
        $this->authorizeManager($actor);

        foreach ([1, 2] as $batchNumber) {
            if (! isset($batchDates[$batchNumber]['starts_on'], $batchDates[$batchNumber]['ends_on'])) {
                throw ValidationException::withMessages(['batchDates' => 'Enter start and end dates for both duty batches.']);
            }
        }

        $batches = DB::transaction(function () use ($term, $batchDates, $actor): array {
            $batches = [];

            foreach ([1, 2] as $batchNumber) {
                $batches[] = $this->persistBatch(
                    $term,
                    $batchNumber,
                    $batchDates[$batchNumber]['starts_on'],
                    $batchDates[$batchNumber]['ends_on'],
                    $actor,
                );
            }

            return $batches;
        });

        foreach ($batches as $batch) {
            $this->recordBatchSaved($term, $batch, $actor);
        }

        return $batches;
    }

    public function assign(
        User $student,
        AcademicTerm $term,
        string $dutyType,
        ?StudentDutyBatch $batch,
        ?string $paperReference,
        ?string $startsOn,
        ?string $endsOn,
        ?string $notes,
        User $actor,
    ): StudentDutyAssignment {
        $this->authorizeManager($actor);
        $this->authorizeStudentScope($student, $term, $actor);

        if (! in_array($dutyType, StudentDutyAssignment::TYPES, true)) {
            throw ValidationException::withMessages(['dutyType' => 'Choose a valid duty assignment.']);
        }

        if ($endsOn !== null && $startsOn !== null && $endsOn < $startsOn) {
            throw ValidationException::withMessages(['endsOn' => 'The end date must be on or after the start date.']);
        }

        if ($dutyType === 'regular_duty') {
            if ($batch === null || (int) $batch->academic_term_id !== (int) $term->id) {
                throw ValidationException::withMessages(['studentDutyBatchId' => 'Select a batch configured for this term.']);
            }

            $startsOn = $batch->starts_on->toDateString();
            $endsOn = $batch->ends_on->toDateString();
            $paperReference = null;
        } elseif ($dutyType === 'advance_duty') {
            $paperReference = trim((string) $paperReference);

            if ($paperReference === '') {
                throw ValidationException::withMessages(['paperReference' => 'Enter the reference number from the approved paper.']);
            }

            $batch = null;
        } else {
            $paperReference = null;
            $batch = null;
            $startsOn = null;
            $endsOn = null;
        }

        $notifyStudent = false;
        $assignment = DB::transaction(function () use (
            $student,
            $term,
            $dutyType,
            $batch,
            $paperReference,
            $startsOn,
            $endsOn,
            $notes,
            $actor,
            &$notifyStudent,
        ): StudentDutyAssignment {
            $assignment = StudentDutyAssignment::query()
                ->where('student_id', $student->id)
                ->where('academic_term_id', $term->id)
                ->lockForUpdate()
                ->first();
            $wasCreated = $assignment === null;
            $previousType = $assignment?->duty_type;

            if ($previousType === 'beadle') {
                throw ValidationException::withMessages([
                    'dutyType' => 'Historical duty assignments are read-only.',
                ]);
            }

            if ($assignment !== null && $assignment->gratisHours()->exists()) {
                $isChangingMode = $assignment->duty_type !== $dutyType;
                $isChangingBatch = (int) $assignment->student_duty_batch_id !== (int) $batch?->id;
                $isChangingReference = $assignment->paper_reference !== $paperReference;
                $isChangingDates = $assignment->starts_on?->toDateString() !== $startsOn
                    || $assignment->ends_on?->toDateString() !== $endsOn;

                if ($isChangingMode || $isChangingBatch || $isChangingReference || $isChangingDates) {
                    throw ValidationException::withMessages([
                        'dutyType' => 'This student already has duty records for the term. Contact the scholarship office before changing the assignment.',
                    ]);
                }
            }

            $assignment ??= new StudentDutyAssignment;
            $assignment->fill([
                'student_id' => $student->id,
                'academic_term_id' => $term->id,
                'duty_type' => $dutyType,
                'student_duty_batch_id' => $batch?->id,
                'paper_reference' => $paperReference,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'notes' => filled($notes) ? $notes : null,
                'assigned_by' => $actor->id,
            ]);
            $assignmentChanged = $assignment->isDirty();

            if ($assignmentChanged) {
                $assignment->save();
            }
            $notifyStudent = $assignmentChanged;

            GratisHour::query()
                ->where('user_id', $student->id)
                ->where('academic_term_id', $term->id)
                ->whereNull('student_duty_assignment_id')
                ->where('duty_type', $assignment->hourEntryType())
                ->update(['student_duty_assignment_id' => $assignment->id]);

            if ($assignmentChanged) {
                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    $wasCreated ? 'student_duty_assigned' : 'student_duty_assignment_updated',
                    $actor,
                    $assignment,
                    [
                        'student_id' => $student->id,
                        'academic_term_id' => $term->id,
                        'previous_duty_type' => $previousType,
                        'duty_type' => $dutyType,
                        'batch_id' => $batch?->id,
                        'paper_reference' => $paperReference,
                    ],
                );
            }

            return $assignment->fresh(['batch']);
        });

        if ($notifyStudent) {
            $student->notify(new StudentPortalNotification(
                title: 'Duty assignment updated',
                message: 'Your '.$assignment->label().' assignment is set for '.$term->label.'.',
                url: route('student.gratis-hours'),
                icon: 'clipboard-document-check',
            ));
        }

        return $assignment;
    }

    private function authorizeManager(User $actor): void
    {
        abort_unless(
            $actor->hasEffectivePermission('duty.schedules.manage.department')
                || $actor->hasEffectivePermission('renewal.window.manage'),
            403,
        );
    }

    private function persistBatch(
        AcademicTerm $term,
        int $batchNumber,
        string $startsOn,
        string $endsOn,
        User $actor,
    ): StudentDutyBatch {
        if (! in_array($batchNumber, [1, 2], true)) {
            throw ValidationException::withMessages(['batchNumber' => 'Choose Batch 1 or Batch 2.']);
        }

        if ($endsOn < $startsOn) {
            throw ValidationException::withMessages(['endsOn' => 'The end date must be on or after the start date.']);
        }

        $batch = StudentDutyBatch::query()
            ->where('academic_term_id', $term->id)
            ->where('batch_number', $batchNumber)
            ->lockForUpdate()
            ->first();

        if ($batch !== null && $batch->assignments()->whereHas('gratisHours')->exists()
            && ($batch->starts_on->toDateString() !== $startsOn || $batch->ends_on->toDateString() !== $endsOn)) {
            throw ValidationException::withMessages([
                'batchDates' => 'Batch dates cannot change after hours have been recorded for an assigned student.',
            ]);
        }

        $batch ??= new StudentDutyBatch;

        $batch->fill([
            'academic_term_id' => $term->id,
            'batch_number' => $batchNumber,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'created_by' => $actor->id,
        ])->save();

        return $batch;
    }

    private function recordBatchSaved(AcademicTerm $term, StudentDutyBatch $batch, User $actor): void
    {
        app(SecurityAuditService::class)->record(
            'scholarship',
            'student_duty_batch_saved',
            $actor,
            $batch,
            ['academic_term_id' => $term->id, 'batch_number' => $batch->batch_number],
        );
    }

    private function authorizeStudentScope(User $student, AcademicTerm $term, User $actor): void
    {
        $isStudent = $student->hasRole('student')
            && $student->status === 'active'
            && $student->academicTerms()->whereKey($term->id)->exists();

        if (! $isStudent) {
            throw ValidationException::withMessages(['studentId' => 'Select an active student enrolled in this academic term.']);
        }

        if ($actor->hasEffectivePermission('renewal.window.manage')) {
            return;
        }

        if ($actor->department_id === null || (int) $student->department_id !== (int) $actor->department_id) {
            abort(404);
        }
    }
}
