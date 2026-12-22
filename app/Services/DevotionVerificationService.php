<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\DevotionVerification;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DevotionVerificationService
{
    public function verify(
        User $student,
        AcademicTerm $term,
        int $month,
        User $cellLeader,
        ?string $note = null,
    ): DevotionVerification {
        $this->assertStudent($student);
        $this->assertVerifier($student, $cellLeader);

        if ($month < 1 || $month > 12) {
            throw ValidationException::withMessages(['month' => 'Devotion month must be between 1 and 12.']);
        }

        try {
            $verification = DB::transaction(function () use ($student, $term, $month, $cellLeader, $note): DevotionVerification {
                $verification = DevotionVerification::query()
                    ->where('user_id', $student->id)
                    ->where('academic_term_id', $term->id)
                    ->where('month_number', $month)
                    ->lockForUpdate()
                    ->first();

                if ($verification?->status === 'verified') {
                    throw ValidationException::withMessages(['month' => 'This devotion month has already been verified.']);
                }

                if ($verification?->status === 'revoked') {
                    $verification->forceFill([
                        'status' => 'verified',
                        'verified_by' => $cellLeader->id,
                        'verified_at' => now(),
                        'source' => 'cell_leader',
                        'note' => $note,
                        'revoked_by' => null,
                        'revoked_at' => null,
                        'revocation_reason' => null,
                    ])->save();
                } else {
                    $verification = DevotionVerification::query()->create([
                        'user_id' => $student->id,
                        'academic_term_id' => $term->id,
                        'month_number' => $month,
                        'status' => 'verified',
                        'verified_by' => $cellLeader->id,
                        'verified_at' => now(),
                        'source' => 'cell_leader',
                        'note' => $note,
                    ]);
                }

                app(SecurityAuditService::class)->recordRequired(
                    'scholarship',
                    'devotion_verified',
                    $cellLeader,
                    $verification,
                    ['student_id' => $student->id, 'month' => $month, 'term_id' => $term->id],
                );

                return $verification;
            });

            app(ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor($student->id, $term->id);

            return $verification;
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }

            throw ValidationException::withMessages(['month' => 'This devotion month has already been verified.']);
        }
    }

    public function revoke(DevotionVerification $verification, User $actor, ?string $reason = null): void
    {
        $this->assertVerifier($verification->user, $actor);

        if ($verification->status !== 'verified') {
            throw ValidationException::withMessages(['verification' => 'Only verified devotion records can be revoked.']);
        }

        $verification->update([
            'status' => 'revoked',
            'revoked_by' => $actor->id,
            'revoked_at' => now(),
            'revocation_reason' => $reason,
        ]);

        app(SecurityAuditService::class)->recordRequired('scholarship', 'devotion_verification_revoked', $actor, $verification, ['reason' => $reason]);
    }

    private function assertStudent(User $student): void
    {
        if (! $student->isActive() || ! $student->hasRole('student')) {
            throw ValidationException::withMessages(['student' => 'Only active students can receive devotion verification.']);
        }
    }

    private function assertVerifier(User $student, User $verifier): void
    {
        $isStaff = $verifier->isScholarshipOperator();
        $isAssignedLeader = $verifier->hasRole('cell_group_leader')
            && $verifier->managedStudents()->whereKey($student->id)->exists();

        if (! $isStaff && ! $isAssignedLeader) {
            throw ValidationException::withMessages(['cell_leader' => 'The Cell Leader is not assigned to this student.']);
        }
    }
}
