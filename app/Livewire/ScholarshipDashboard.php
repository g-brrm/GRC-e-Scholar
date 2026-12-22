<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use App\Models\DevotionNotebook;
use App\Models\FellowshipSchedule;
use App\Models\GradeSlipSubmission;
use App\Models\GratisHour;
use App\Models\RenewalDocument;
use App\Models\RenewalRequest;
use App\Models\ScholarshipBulkRun;
use App\Models\UpdatingApplication;
use App\Models\User;
use App\Services\StudentComplianceService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Scholarship Dashboard')]
class ScholarshipDashboard extends Component
{
    use EnsuresSuperAdminAccess;

    public string $termScope = 'active';

    public ?int $activeTermId = null;

    public string $selectedTermLabel = 'Current Active Term';

    /** @var array<int, array{id: int, label: string, is_active: bool}> */
    public array $academicTerms = [];

    /** @var array<int, string> */
    public array $activityLabels = [];

    /** @var array<int, int> */
    public array $activitySeries = [];

    /** @var array<int, array{id: string, recorded: string, user: string, activity_date: string, category: string, status: string, status_tone: string, term: string}> */
    public array $recentActivities = [];

    public int $totalScholars = 0;

    public int $activeScholars = 0;

    public int $inactiveScholars = 0;

    public int $pendingRenewals = 0;

    public int $pendingUpdatingApplications = 0;

    public int $pendingDocuments = 0;

    public int $unverifiedGratis = 0;

    public int $incompleteCompliance = 0;

    public int $pendingReviewCount = 0;

    public int $waitingOver3DaysCount = 0;

    public int $rejectedDocsCount = 0;

    public int $autoApprovedCount = 0;

    public int $maxActivityValue = 1;

    public function mount(): void
    {
        $this->ensurePermissionAccess('scholarship.dashboard.access');
        $this->refreshDashboard();
    }

    public function updatedTermScope(string $value): void
    {
        $this->termScope = $value;
        $this->refreshDashboard();
    }

    public function refreshDashboard(): void
    {
        $this->ensurePermissionAccess('scholarship.dashboard.access');
        $this->loadAcademicTerms();
        $this->syncTermSelection();
        $this->loadOverviewStats();
        $this->loadActivitySeries();
        $this->loadRecentActivities();
    }

    public function render(): View
    {
        $this->ensurePermissionAccess('scholarship.dashboard.access');

        return view('livewire.scholarship-dashboard', [
            'overviewRows' => $this->overviewRows(),
            'upcomingActivities' => $this->upcomingActivities($this->selectedTermId()),
            'recentBulkRuns' => ScholarshipBulkRun::query()
                ->with('actor:id,name')
                ->latest('id')
                ->limit(3)
                ->get(),
        ]);
    }

    private function loadAcademicTerms(): void
    {
        $terms = AcademicTerm::query()
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
            ->get();

        $this->activeTermId = $terms->firstWhere('is_active', true)?->id ?? $terms->first()?->id;
        $this->academicTerms = $terms
            ->map(fn (AcademicTerm $term): array => [
                'id' => (int) $term->id,
                'label' => $term->label,
                'is_active' => (bool) $term->is_active,
            ])
            ->values()
            ->all();
    }

    private function syncTermSelection(): void
    {
        if ($this->termScope === 'active') {
            $this->selectedTermLabel = 'Current Active Term';

            return;
        }

        if ($this->termScope === 'all') {
            $this->selectedTermLabel = 'Show All Academic Terms';

            return;
        }

        if (! str_starts_with($this->termScope, 'term:')) {
            $this->termScope = $this->activeTermId === null ? 'all' : 'active';
        }

        $selected = collect($this->academicTerms)->firstWhere('id', $this->selectedTermId());

        if ($selected === null) {
            $this->termScope = $this->activeTermId === null ? 'all' : 'active';
            $this->selectedTermLabel = $this->termScope === 'all'
                ? 'Show All Academic Terms'
                : 'Current Active Term';

            return;
        }

        $this->selectedTermLabel = (string) $selected['label'];
    }

    private function loadOverviewStats(): void
    {
        $scholarQuery = $this->scholarQuery($this->selectedTermId());

        $this->totalScholars = (clone $scholarQuery)->count();
        $this->activeScholars = (clone $scholarQuery)->where('status', 'active')->count();
        $this->inactiveScholars = max(0, $this->totalScholars - $this->activeScholars);

        $scholarIds = (clone $scholarQuery)->select('users.id');
        $this->pendingRenewals = $this->applyTermFilter(
            RenewalRequest::query()->whereIn('user_id', $scholarIds),
        )->whereIn('status', ['submitted', 'pending_review'])->count();

        $this->pendingUpdatingApplications = $this->applyTermFilter(
            UpdatingApplication::query()->whereIn('user_id', $scholarIds),
        )->whereIn('status', ['submitted', 'pending_review'])->count();

        $pendingGradeSlips = $this->applyTermFilter(
            GradeSlipSubmission::query()->whereIn('user_id', $scholarIds),
        )->where('status', 'pending')->count();
        $pendingDevotionNotebooks = $this->applyTermFilter(
            DevotionNotebook::query()->whereIn('user_id', $scholarIds),
        )->where('status', 'pending')->count();
        $renewalRequestIds = $this->applyTermFilter(
            RenewalRequest::query()->whereIn('user_id', $scholarIds),
        )->select('id');
        $pendingRenewalDocuments = RenewalDocument::query()
            ->where('status', 'pending')
            ->whereIn('renewal_request_id', $renewalRequestIds)
            ->count();
        $this->pendingDocuments = $pendingGradeSlips + $pendingDevotionNotebooks + $pendingRenewalDocuments;

        $this->unverifiedGratis = $this->applyTermFilter(
            GratisHour::query()->whereIn('user_id', $scholarIds),
        )->whereNull('verified_at')->count();

        $complianceTermId = $this->selectedComplianceTermId();
        $this->incompleteCompliance = $complianceTermId === null
            ? 0
            : $this->incompleteComplianceCount($complianceTermId);
        $this->pendingReviewCount = $this->pendingRenewals
            + $this->pendingUpdatingApplications
            + $this->pendingDocuments
            + $this->unverifiedGratis;

        $staleCutoff = now()->subDays(3);
        $this->waitingOver3DaysCount =
            $this->applyTermFilter(RenewalRequest::query()->whereIn('user_id', $scholarIds))
                ->whereIn('status', ['submitted', 'pending_review'])
                ->where('submitted_at', '<=', $staleCutoff)
                ->count()
            + $this->applyTermFilter(UpdatingApplication::query()->whereIn('user_id', $scholarIds))
                ->whereIn('status', ['submitted', 'pending_review'])
                ->where('submitted_at', '<=', $staleCutoff)
                ->count();

        $this->rejectedDocsCount = RenewalDocument::query()
            ->where('status', 'rejected')
            ->whereIn('renewal_request_id', $renewalRequestIds)
            ->count()
            + $this->applyTermFilter(GradeSlipSubmission::query()->whereIn('user_id', $scholarIds))
                ->where('status', 'rejected')
                ->count()
            + $this->applyTermFilter(DevotionNotebook::query()->whereIn('user_id', $scholarIds))
                ->where('status', 'rejected')
                ->count();

        // Renewal is strictly manual-only; only Updating applications are auto-approved.
        $this->autoApprovedCount = $this->applyTermFilter(
            UpdatingApplication::query()->whereIn('user_id', $scholarIds),
        )
            ->where('status', 'approved')
            ->where('approval_source', 'system_auto')
            ->count();
    }

    private function loadActivitySeries(): void
    {
        $dates = collect(range(6, 0))
            ->map(fn (int $daysAgo): CarbonInterface => now()->subDays($daysAgo)->startOfDay())
            ->values();
        $dateIndexes = $dates->mapWithKeys(fn (CarbonInterface $date, int $index): array => [
            $date->toDateString() => $index,
        ]);

        $this->activityLabels = $dates
            ->map(fn (CarbonInterface $date): string => $date->format('D'))
            ->all();
        $this->activitySeries = array_fill(0, $dates->count(), 0);

        $scholarIds = $this->scholarQuery($this->selectedTermId())->select('users.id');

        foreach ([UpdatingApplication::class, RenewalRequest::class, GradeSlipSubmission::class, DevotionNotebook::class, GratisHour::class] as $modelClass) {
            $query = $modelClass::query()
                ->whereIn('user_id', $scholarIds)
                ->whereBetween('created_at', [$dates->first(), $dates->last()->copy()->endOfDay()]);
            $this->applyTermFilter($query);

            foreach ($query
                ->selectRaw('DATE(created_at) as activity_day, COUNT(*) as activity_count')
                ->groupBy('activity_day')
                ->get() as $row) {
                $index = $dateIndexes->get((string) $row->activity_day);

                if ($index !== null) {
                    $this->activitySeries[$index] += (int) $row->activity_count;
                }
            }
        }

        $this->maxActivityValue = max(1, ...$this->activitySeries);
    }

    private function loadRecentActivities(): void
    {
        $scholarIds = $this->scholarQuery($this->selectedTermId())->select('users.id');
        $activities = collect();

        $activities = $activities->merge(
            $this->applyTermFilter(UpdatingApplication::query()->whereIn('user_id', $scholarIds))
                ->with(['user:id,name', 'academicTerm:id,academic_year_start,academic_year_end,semester'])
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->map(fn (UpdatingApplication $application): array => $this->activityEntry(
                    'updating-'.$application->id,
                    $application->created_at,
                    $application->user?->name ?? 'Unknown scholar',
                    'Updating',
                    $application->approval_source === 'system_auto'
                        ? 'Auto-approved'
                        : str_replace('_', ' ', ucfirst((string) $application->status)),
                    $application->academicTerm?->label ?? 'No term',
                    route('admin.queues.updating-approvals', $application->approval_source === 'system_auto' ? ['applicationFilter' => 'auto_approved'] : []),
                )),
        );

        $activities = $activities->merge(
            $this->applyTermFilter(RenewalRequest::query()->whereIn('user_id', $scholarIds))
                ->with(['user:id,name', 'academicTerm:id,academic_year_start,academic_year_end,semester'])
                ->latest('created_at')
                ->limit(5)
                ->get()
                ->map(fn (RenewalRequest $request): array => $this->activityEntry(
                    'renewal-'.$request->id,
                    $request->created_at,
                    $request->user?->name ?? 'Unknown scholar',
                    'Renewal',
                    $request->statusLabel(),
                    $request->academicTerm?->label ?? 'No term',
                    route('admin.queues.renewal-approvals'),
                )),
        );

        foreach ([
            [GradeSlipSubmission::class, 'Grade Slip', route('admin.queues.grade-slips')],
            [DevotionNotebook::class, 'Devotion Notebook', route('admin.queues.devotion-notebooks')],
            [GratisHour::class, 'Gratis Hours', route('duty-schedules', ['panel' => 'attendance-records'])],
        ] as [$modelClass, $category, $url]) {
            $activities = $activities->merge(
                $this->applyTermFilter($modelClass::query()->whereIn('user_id', $scholarIds))
                    ->with(['user:id,name', 'academicTerm:id,academic_year_start,academic_year_end,semester'])
                    ->latest('created_at')
                    ->limit(5)
                    ->get()
                    ->map(fn ($record): array => $this->activityEntry(
                        strtolower(str_replace(' ', '-', $category)).'-'.$record->id,
                        $record->created_at,
                        $record->user?->name ?? 'Unknown scholar',
                        $category,
                        $this->recordStatus($record),
                        $record->academicTerm?->label ?? 'No term',
                        $url,
                    )),
            );
        }

        $this->recentActivities = $activities
            ->sortByDesc('sort_at')
            ->take(5)
            ->map(fn (array $activity): array => collect($activity)->except('sort_at')->all())
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{name: string, percent: int, icon_bg: string, icon_color: string, bar: string}>
     */
    private function overviewRows(): array
    {
        $activeBase = max(1, $this->activeScholars);
        $renewalReady = max(0, $this->activeScholars - $this->incompleteCompliance);

        return [
            [
                'name' => 'Active Scholars',
                'percent' => $this->totalScholars > 0 ? (int) round(($this->activeScholars / $this->totalScholars) * 100) : 0,
                'icon_bg' => '#3b82f61a',
                'icon_color' => '#60a5fa',
                'bar' => '#3b82f6',
            ],
            [
                'name' => 'Renewal Ready',
                'percent' => (int) round(($renewalReady / $activeBase) * 100),
                'icon_bg' => '#10b9811a',
                'icon_color' => '#34d399',
                'bar' => '#10b981',
            ],
            [
                'name' => 'Pending Review Load',
                'percent' => min(100, (int) round(($this->pendingReviewCount / $activeBase) * 100)),
                'icon_bg' => '#f59e0b1a',
                'icon_color' => '#fbbf24',
                'bar' => '#f59e0b',
            ],
        ];
    }

    /**
     * @return Builder<User>
     */
    private function scholarQuery(?int $termId = null): Builder
    {
        $query = User::query()
            ->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', 'student'));

        if ($termId !== null) {
            $query->whereHas('academicTerms', fn (Builder $termQuery): Builder => $termQuery->whereKey($termId));
        }

        return $query;
    }

    private function applyTermFilter(Builder $query): Builder
    {
        if ($this->termScope === 'all') {
            return $query;
        }

        $termId = $this->selectedTermId();

        return $termId === null
            ? $query->whereRaw('1 = 0')
            : $query->where('academic_term_id', $termId);
    }

    private function selectedTermId(): ?int
    {
        if ($this->termScope === 'active') {
            return $this->activeTermId;
        }

        if (! str_starts_with($this->termScope, 'term:')) {
            return null;
        }

        $termId = (int) str_replace('term:', '', $this->termScope);

        return $termId > 0 ? $termId : null;
    }

    private function selectedComplianceTermId(): ?int
    {
        return $this->selectedTermId() ?? $this->activeTermId;
    }

    private function incompleteComplianceCount(int $termId): int
    {
        $scholarIds = $this->scholarQuery($termId)
            ->where('status', 'active')
            ->pluck('users.id')
            ->all();

        return app(StudentComplianceService::class)->incompleteUpdatingComplianceCount(
            $scholarIds,
            $termId,
        );
    }

    /**
     * @return Collection<int, FellowshipSchedule>
     */
    private function upcomingActivities(?int $termId): Collection
    {
        if ($termId === null) {
            return new Collection;
        }

        return FellowshipSchedule::query()
            ->where('academic_term_id', $termId)
            ->whereDate('scheduled_date', '>=', today())
            ->orderBy('scheduled_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();
    }

    /**
     * @return array{id: string, recorded: string, user: string, activity_date: string, category: string, status: string, status_tone: string, term: string, url: string|null, sort_at: CarbonInterface}
     */
    private function activityEntry(
        string $id,
        CarbonInterface $createdAt,
        string $studentName,
        string $category,
        string $status,
        string $term,
        ?string $url = null,
    ): array {
        return [
            'id' => $id,
            'recorded' => $createdAt->diffForHumans(),
            'user' => $studentName,
            'activity_date' => $createdAt->format('M d, Y'),
            'category' => $category,
            'status' => $status,
            'status_tone' => $this->statusTone($status),
            'term' => $term,
            'url' => $url,
            'sort_at' => $createdAt,
        ];
    }

    private function recordStatus(mixed $record): string
    {
        if ($record instanceof GratisHour) {
            return $record->verified_at === null ? 'Pending Verification' : 'Verified';
        }

        return Str::of((string) $record->status)->replace(['_', '-'], ' ')->headline()->toString();
    }

    private function statusTone(string $status): string
    {
        $normalized = Str::lower($status);

        if (str_contains($normalized, 'reject') || str_contains($normalized, 'correction')) {
            return 'danger';
        }

        if (str_contains($normalized, 'approved') || str_contains($normalized, 'verified')) {
            return 'success';
        }

        return 'info';
    }
}
