<?php

namespace App\Services;

use App\Models\CaregroupAttendance;
use App\Models\DevotionNotebook;
use App\Models\FellowshipAttendance;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalRequest;
use App\Models\UpdatingApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ReviewQueueService
{
    public function pendingFellowshipAttendances(?User $actor, ?int $termId): Builder
    {
        $query = FellowshipAttendance::query()->whereNull('verified_at');

        $this->applyGroupScope($query, $actor);

        if ($termId) {
            $query->whereHas('fellowshipSchedule', function (Builder $q) use ($termId): void {
                $q->where('academic_term_id', $termId);
            });
        }

        return $query->latest('created_at');
    }

    public function pendingCaregroupAttendances(?User $actor, ?int $termId): Builder
    {
        $query = CaregroupAttendance::query()->whereNull('verified_at');

        $this->applyGroupScope($query, $actor);

        if ($termId) {
            $query->where('academic_term_id', $termId);
        }

        return $query->latest('meeting_date');
    }

    public function pendingDevotionNotebooks(?User $actor, ?int $termId): Builder
    {
        $query = DevotionNotebook::query()->where('status', 'pending');

        $this->applyGroupScope($query, $actor);

        if ($termId) {
            $query->where('academic_term_id', $termId);
        }

        return $query->latest('submission_date');
    }

    public function pendingGradeSlipSubmissions(?int $termId): Builder
    {
        $query = GradeSlipSubmission::query()->where('status', 'pending');

        if ($termId) {
            $query->where('academic_term_id', $termId);
        }

        return $query->latest('submission_date');
    }

    public function pendingAdvanceDutyApprovals(?int $termId): Builder
    {
        $query = GratisHour::query()
            ->where('duty_type', 'advance_duty')
            ->whereNull('verified_at');

        if ($termId) {
            $query->where('academic_term_id', $termId);
        }

        return $query->latest('created_at');
    }

    public function pendingBeadleCredits(?int $termId): Builder
    {
        $query = GratisHour::query()
            ->where('duty_type', 'beadle_credit')
            ->whereNull('verified_at');

        if ($termId) {
            $query->where('academic_term_id', $termId);
        }

        return $query->latest('created_at');
    }

    public function pendingRenewalRequests(?int $termId): Builder
    {
        $query = RenewalRequest::query()->whereIn('status', ['submitted', 'pending_review']);

        if ($termId) {
            $query->where('academic_term_id', $termId);
        }

        return $query->latest('created_at');
    }

    public function pendingUpdatingApplications(?int $termId): Builder
    {
        $query = UpdatingApplication::query()->whereIn('status', ['submitted', 'pending_review']);

        if ($termId) {
            $query->where('academic_term_id', $termId);
        }

        return $query->latest('created_at');
    }

    private function applyGroupScope(Builder $query, ?User $actor): void
    {
        if ($actor?->hasRole('cell_group_leader')) {
            $query->whereIn('user_id', $actor->managedStudents()->pluck('id'));

            return;
        }

        if ($actor && $actor->managedStudents()->exists()) {
            $query->whereIn('user_id', $actor->managedStudents()->pluck('id'));
        }
    }
}
