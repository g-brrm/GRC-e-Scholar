<?php

namespace App\Services;

use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\ScholarshipAiReview;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use Illuminate\Support\Collection;

class ScholarshipReviewDigestService
{
    /** @var array<int, string> */
    private const REVIEW_PERMISSIONS = [
        'scholarship.applications.review',
        'scholarship.applications.approve',
        'scholarship.documents.review',
        'renewal.requests.review',
        'renewal.requests.approve',
    ];

    /** @return array{updating: int, documents: int, renewals_ready: int, overdue: int, ai_failed: int, reviewers: int} */
    public function send(): array
    {
        $updating = UpdatingApplication::query()
            ->whereIn('status', ScholarshipReviewMetrics::PENDING_STATUSES)
            ->count();

        $documents = RenewalDocument::query()
            ->where('status', 'pending')
            ->whereHas('renewalRequest', fn ($query) => $query->whereIn('status', ScholarshipReviewMetrics::PENDING_STATUSES))
            ->count();

        $renewalsReady = $this->countReadyRenewals();
        $cutoff = now()->subDays(3);
        $metrics = app(ScholarshipReviewMetrics::class);
        $overdue = $metrics->overdue(UpdatingApplication::query(), $cutoff)->count()
            + $metrics->overdue(RenewalRequest::query(), $cutoff)->count();

        $aiFailed = ScholarshipAiReview::query()
            ->where('status', 'failed')
            ->count();

        $reviewers = $this->reviewers();
        $message = sprintf(
            'Pending Updating applications: %d. Renewal documents to verify: %d. Renewals ready for approval: %d. Overdue items (3+ days): %d.',
            $updating,
            $documents,
            $renewalsReady,
            $overdue,
        );

        if ($aiFailed > 0) {
            $message .= sprintf(' Failed AI triage reviews: %d.', $aiFailed);
        }

        foreach ($reviewers as $reviewer) {
            $url = $reviewer->hasEffectivePermission('scholarship.applications.review')
                || $reviewer->hasEffectivePermission('scholarship.applications.approve')
                ? route('admin.queues.updating-approvals')
                : route('admin.queues.renewal-approvals');

            $reviewer->notify(new StudentPortalNotification(
                title: 'Daily scholarship review digest',
                message: $message,
                url: $url,
                icon: 'clipboard-document-check',
            ));
        }

        return [
            'updating' => $updating,
            'documents' => $documents,
            'renewals_ready' => $renewalsReady,
            'overdue' => $overdue,
            'ai_failed' => $aiFailed,
            'reviewers' => $reviewers->count(),
        ];
    }

    private function countReadyRenewals(): int
    {
        $count = 0;

        RenewalRequest::query()
            ->whereIn('status', ScholarshipReviewMetrics::REVIEWABLE_STATUSES)
            ->with(['user', 'academicTerm', 'scholarshipRuleSet', 'renewalDocuments', 'renewalWindow'])
            ->chunkById(100, function (Collection $requests) use (&$count): void {
                $readiness = app(ScholarshipApplicationReadinessService::class);

                foreach ($requests as $request) {
                    if ($readiness->evaluate($request)['is_ready']) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    /** @return Collection<int, User> */
    private function reviewers(): Collection
    {
        return User::query()
            ->where('status', 'active')
            ->where(function ($query): void {
                $query->where(function ($admins): void {
                    $admins->whereHas('roles', fn ($roles) => $roles->where('name', 'admin'))
                        ->whereIn('scholarship_position', ['scholar_head', 'assistant', 'scholar_assistant']);
                })->orWhereHas('roles', fn ($roles) => $roles->where('name', 'superadmin'));
            })
            ->with(['roles.permissions', 'permissions'])
            ->get()
            ->filter(fn (User $user): bool => collect(self::REVIEW_PERMISSIONS)
                ->contains(fn (string $permission): bool => $user->hasEffectivePermission($permission)))
            ->values();
    }
}
