<?php

namespace App\Console\Commands;

use App\Enums\ScholarshipApplicationPurpose;
use App\Models\DevotionNotebook;
use App\Models\GradeSlipSubmission;
use App\Models\RenewalRequest;
use App\Models\ScholarshipCycle;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\StudentComplianceService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Throwable;

class NudgeIncompleteScholarsCommand extends Command
{
    protected $signature = 'scholarship:nudge-incomplete';

    protected $description = 'Send idempotent reminders to scholars with incomplete requirements or rejected documents ahead of cycle close.';

    public function handle(StudentComplianceService $compliance): int
    {
        if (! (bool) config('scholarship.nudges.enabled', true)) {
            $this->info('Incomplete scholar nudges are disabled by configuration.');

            return self::SUCCESS;
        }

        $targetDays = array_map('intval', (array) config('scholarship.nudges.days_before_close', [7, 2]));
        $chunkSize = max(1, (int) config('scholarship.nudges.chunk_size', 100));
        $now = now('Asia/Manila')->startOfDay();
        $sent = 0;

        $cycles = ScholarshipCycle::query()
            ->where('is_active', true)
            ->where('opens_at', '<=', now())
            ->where('closes_at', '>', now())
            ->get();

        foreach ($cycles as $cycle) {
            $daysLeft = (int) $now->diffInDays($cycle->closes_at->copy()->timezone('Asia/Manila')->startOfDay(), false);

            if (! in_array($daysLeft, $targetDays, true)) {
                continue;
            }

            $label = $cycle->purpose === ScholarshipApplicationPurpose::Renewal->value
                ? 'Renewal'
                : 'Updating';

            User::query()
                ->where('role', 'student')
                ->where('status', 'active')
                ->orderBy('id')
                ->chunkById($chunkSize, function ($students) use ($cycle, $daysLeft, $label, $compliance, &$sent): void {
                    foreach ($students as $student) {
                        $cacheKey = "scholarship_nudge:{$cycle->id}:{$daysLeft}:{$student->id}";

                        if (Cache::has($cacheKey)) {
                            continue;
                        }

                        $missing = $this->missingItemsFor($student, $cycle, $compliance);

                        if ($missing === []) {
                            continue;
                        }

                        if (! Cache::add($cacheKey, true, now()->addDays(14))) {
                            continue;
                        }

                        $summary = implode(', ', array_slice($missing, 0, 3));
                        $more = count($missing) > 3 ? ' and more' : '';
                        $url = $cycle->isRenewal()
                            ? route('student.renewal')
                            : route('student.applications');

                        try {
                            $student->notify(new StudentPortalNotification(
                                title: "{$label} closes in {$daysLeft} days",
                                message: "Please complete before {$cycle->closes_at->timezone('Asia/Manila')->format('M d')}: {$summary}{$more}.",
                                url: $url,
                                icon: 'clock',
                            ));
                            $sent++;
                        } catch (Throwable $exception) {
                            Cache::forget($cacheKey);
                            report($exception);
                        }
                    }
                }, 'id');
        }

        $this->info("Sent {$sent} incomplete scholar reminder(s).");

        return self::SUCCESS;
    }

    /**
     * @return array<int, string>
     */
    private function missingItemsFor(User $student, ScholarshipCycle $cycle, StudentComplianceService $compliance): array
    {
        $missing = [];

        $snapshot = $compliance->evaluationSnapshot(
            $student,
            (int) $cycle->academic_term_id,
            (string) $cycle->purpose,
        );

        if (! ($snapshot['requirements_complete'] ?? false)) {
            foreach ((array) ($snapshot['requirements'] ?? []) as $requirement) {
                if (($requirement['is_complete'] ?? true) === true) {
                    continue;
                }

                $text = trim((string) ($requirement['label'] ?? 'Incomplete requirement'));

                if ($text !== '') {
                    $missing[] = $text;
                }
            }
        }

        if ($cycle->isRenewal()) {
            $hasRejectedDoc = RenewalRequest::query()
                ->where('user_id', $student->id)
                ->where('academic_term_id', $cycle->academic_term_id)
                ->whereIn('status', ['draft', 'submitted', 'pending_review'])
                ->whereHas('renewalDocuments', fn ($query) => $query->where('status', 'rejected'))
                ->exists();

            if ($hasRejectedDoc) {
                $missing[] = 'Rejected renewal document needs re-upload';
            }
        }

        $hasRejectedGradeSlip = GradeSlipSubmission::query()
            ->where('user_id', $student->id)
            ->where('academic_term_id', $cycle->academic_term_id)
            ->where('status', 'rejected')
            ->exists();

        if ($hasRejectedGradeSlip) {
            $missing[] = 'Rejected grade slip needs re-upload';
        }

        if ($cycle->isUpdating()) {
            $hasRejectedDevotion = DevotionNotebook::query()
                ->where('user_id', $student->id)
                ->where('academic_term_id', $cycle->academic_term_id)
                ->where('status', 'rejected')
                ->exists();

            if ($hasRejectedDevotion) {
                $missing[] = 'Rejected devotion notebook needs re-upload';
            }
        }

        return array_values(array_unique($missing));
    }
}
