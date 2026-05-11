<?php

namespace App\Livewire;

use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public string $termScope = 'active';

    public ?int $activeTermId = null;

    public string $selectedTermLabel = 'Current Active Term';

    /** @var array<int, array{id: int, label: string, is_active: bool}> */
    public array $academicTerms = [];

    /** @var array<int, string> */
    public array $trendLabels = [];

    /** @var array<int, int> */
    public array $totalLogsSeries = [];

    /** @var array<int, int> */
    public array $completedLogsSeries = [];

    /** @var array<int, array{id: int, recorded: string, user: string, attendance_date: string, status: string, status_tone: string, method: string, recorded_by: string}> */
    public array $recentActivities = [];

    public int $totalUsers = 0;

    public int $activeUsers = 0;

    public int $inactiveUsers = 0;

    public int $todayAttendanceLogs = 0;

    public int $maxSeriesValue = 1;

    public bool $hasAttendanceLogs = false;

    public function mount(): void
    {
        $this->refreshDashboardData();
    }

    public function updatedTermScope(string $value): void
    {
        $this->termScope = $value;
        $this->refreshDashboardData();
    }

    public function refreshDashboardData(): void
    {
        $this->totalUsers = (int) DB::table('users')->count();
        $this->activeUsers = (int) DB::table('users')->whereNotNull('email_verified_at')->count();
        $this->inactiveUsers = max($this->totalUsers - $this->activeUsers, 0);

        $this->loadAcademicTerms();
        $this->syncTermSelection();
        $this->loadTrendSeries();
        $this->loadRecentActivities();
    }

    public function render()
    {
        return view('livewire.dashboard');
    }

    private function loadAcademicTerms(): void
    {
        if (! Schema::hasTable('academic_terms')) {
            $this->academicTerms = [];
            $this->activeTermId = null;

            return;
        }

        $terms = DB::table('academic_terms')
            ->select(['id', 'academic_year_start', 'academic_year_end', 'semester', 'is_active'])
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year_start')
            ->orderByRaw("FIELD(semester, '1st Semester', '2nd Semester', 'Summer')")
            ->get();

        $this->activeTermId = $terms->firstWhere('is_active', 1)?->id ?? $terms->first()?->id;

        $this->academicTerms = $terms
            ->map(fn (object $term): array => [
                'id' => (int) $term->id,
                'label' => $this->formatAcademicTerm($term),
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
            $fallbackTermId = $this->activeTermId ?? (collect($this->academicTerms)->first()['id'] ?? null);

            if ($fallbackTermId !== null) {
                $this->termScope = 'term:'.$fallbackTermId;
            } else {
                $this->termScope = 'all';
                $this->selectedTermLabel = 'Show All Academic Terms';
            }
        }

        $selected = collect($this->academicTerms)->firstWhere('id', $this->selectedTermId());

        if ($selected === null) {
            if ($this->activeTermId !== null) {
                $this->termScope = 'active';
                $this->selectedTermLabel = 'Current Active Term';
            } else {
                $this->termScope = 'all';
                $this->selectedTermLabel = 'Show All Academic Terms';
            }

            return;
        }

        $this->selectedTermLabel = (string) $selected['label'];
    }

    private function loadTrendSeries(): void
    {
        $trendDates = collect(range(13, 0))
            ->map(fn (int $daysAgo): CarbonInterface => now()->subDays($daysAgo)->startOfDay())
            ->values();

        $this->trendLabels = $trendDates
            ->map(fn (CarbonInterface $date): string => $date->format('M d'))
            ->all();

        $this->totalLogsSeries = array_fill(0, $trendDates->count(), 0);
        $this->completedLogsSeries = array_fill(0, $trendDates->count(), 0);
        $this->hasAttendanceLogs = Schema::hasTable('attendance_logs');

        if (! $this->hasAttendanceLogs) {
            $this->todayAttendanceLogs = 0;
            $this->maxSeriesValue = 1;

            return;
        }

        $columns = Schema::getColumnListing('attendance_logs');
        $dateExpression = $this->resolveDateExpression($columns);

        if ($dateExpression === null) {
            $this->todayAttendanceLogs = 0;
            $this->maxSeriesValue = 1;

            return;
        }

        $trendStart = $trendDates->first()->toDateString();
        $hasTimeOutColumn = in_array('time_out', $columns, true);
        $completedLogsSelect = $hasTimeOutColumn
            ? 'SUM(CASE WHEN attendance_logs.time_out IS NOT NULL THEN 1 ELSE 0 END) as completed_logs'
            : '0 as completed_logs';

        $query = DB::table('attendance_logs')
            ->selectRaw(
                "DATE({$dateExpression}) as day,
                COUNT(*) as total_logs,
                {$completedLogsSelect}"
            )
            ->whereDate(DB::raw($dateExpression), '>=', $trendStart)
            ->groupBy('day');

        $this->applyTermFilter($query, $columns);

        $attendanceRows = $query->get()->keyBy('day');

        foreach ($trendDates as $index => $trendDate) {
            $dayKey = $trendDate->toDateString();
            $row = $attendanceRows->get($dayKey);

            if ($row === null) {
                continue;
            }

            $this->totalLogsSeries[$index] = (int) ($row->total_logs ?? 0);
            $this->completedLogsSeries[$index] = (int) ($row->completed_logs ?? 0);
        }

        $this->todayAttendanceLogs = (int) end($this->totalLogsSeries);
        $this->maxSeriesValue = max(1, max($this->totalLogsSeries), max($this->completedLogsSeries));
    }

    private function loadRecentActivities(): void
    {
        if (! Schema::hasTable('attendance_logs')) {
            $this->recentActivities = [];
            $this->hasAttendanceLogs = false;

            return;
        }

        $this->hasAttendanceLogs = true;
        $columns = Schema::getColumnListing('attendance_logs');

        $selects = [
            'attendance_logs.id',
            'attendance_user.name as user_name',
            'recorder_user.name as recorded_by_name',
        ];

        if (in_array('log_date', $columns, true)) {
            $selects[] = 'attendance_logs.log_date as attendance_day';
        } elseif (in_array('attendance_date', $columns, true)) {
            $selects[] = 'attendance_logs.attendance_date as attendance_day';
        } else {
            $selects[] = DB::raw('NULL as attendance_day');
        }

        if (in_array('created_at', $columns, true)) {
            $selects[] = 'attendance_logs.created_at as recorded_at';
        } else {
            $selects[] = DB::raw('NULL as recorded_at');
        }

        if (in_array('status', $columns, true)) {
            $selects[] = 'attendance_logs.status';
        } else {
            $selects[] = DB::raw('NULL as status');
        }

        if (in_array('method', $columns, true)) {
            $selects[] = 'attendance_logs.method';
        } else {
            $selects[] = DB::raw('NULL as method');
        }

        if (in_array('time_out', $columns, true)) {
            $selects[] = 'attendance_logs.time_out';
        } else {
            $selects[] = DB::raw('NULL as time_out');
        }

        $query = DB::table('attendance_logs')
            ->leftJoin('users as attendance_user', 'attendance_logs.user_id', '=', 'attendance_user.id')
            ->leftJoin('users as recorder_user', 'attendance_logs.recorded_by', '=', 'recorder_user.id')
            ->select($selects)
            ->orderByDesc('attendance_logs.id')
            ->limit(5);

        $this->applyTermFilter($query, $columns);

        $this->recentActivities = $query
            ->get()
            ->map(fn (object $row): array => [
                'id' => (int) $row->id,
                'recorded' => $this->humanizeTimestamp($row->recorded_at),
                'user' => $row->user_name ?: 'Unknown User',
                'attendance_date' => $this->formatAttendanceDate($row->attendance_day, $row->recorded_at),
                'status' => $this->resolveStatusLabel($row->status, $row->time_out),
                'status_tone' => $this->resolveStatusTone($row->status, $row->time_out),
                'method' => $this->formatMethod($row->method),
                'recorded_by' => $row->recorded_by_name ?: 'System',
            ])
            ->all();
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function resolveDateExpression(array $columns): ?string
    {
        if (in_array('log_date', $columns, true)) {
            return 'attendance_logs.log_date';
        }

        $hasAttendanceDate = in_array('attendance_date', $columns, true);
        $hasCreatedAt = in_array('created_at', $columns, true);

        if ($hasAttendanceDate && $hasCreatedAt) {
            return 'COALESCE(attendance_logs.attendance_date, attendance_logs.created_at)';
        }

        if ($hasAttendanceDate) {
            return 'attendance_logs.attendance_date';
        }

        if ($hasCreatedAt) {
            return 'attendance_logs.created_at';
        }

        return null;
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function applyTermFilter(Builder $query, array $columns): void
    {
        if (! in_array('academic_term_id', $columns, true)) {
            return;
        }

        if ($this->termScope === 'all') {
            return;
        }

        $termId = $this->termScope === 'active'
            ? $this->activeTermId
            : $this->selectedTermId();

        if ($termId === null) {
            return;
        }

        $query->where('attendance_logs.academic_term_id', $termId);
    }

    private function formatAcademicTerm(object $term): string
    {
        return sprintf(
            'AY %d-%d - %s',
            (int) $term->academic_year_start,
            (int) $term->academic_year_end,
            (string) $term->semester
        );
    }

    private function humanizeTimestamp(mixed $timestamp): string
    {
        if (empty($timestamp)) {
            return 'N/A';
        }

        try {
            return Carbon::parse($timestamp)->diffForHumans();
        } catch (\Throwable) {
            return 'N/A';
        }
    }

    private function formatAttendanceDate(mixed $attendanceDay, mixed $recordedAt): string
    {
        $value = $attendanceDay ?: $recordedAt;

        if (empty($value)) {
            return 'N/A';
        }

        try {
            return Carbon::parse($value)->format('M d, Y');
        } catch (\Throwable) {
            return 'N/A';
        }
    }

    private function resolveStatusLabel(mixed $status, mixed $timeOut): string
    {
        if (! empty($status)) {
            return Str::of((string) $status)
                ->replace(['_', '-'], ' ')
                ->headline()
                ->toString();
        }

        return empty($timeOut) ? 'In Progress' : 'Completed';
    }

    private function resolveStatusTone(mixed $status, mixed $timeOut): string
    {
        $normalized = Str::of((string) ($status ?? ''))->lower()->trim()->toString();

        if ($normalized !== '') {
            if (str_contains($normalized, 'invalid') || str_contains($normalized, 'no work') || str_contains($normalized, 'absent')) {
                return 'danger';
            }

            if (str_contains($normalized, 'complete') || str_contains($normalized, 'present') || str_contains($normalized, 'valid')) {
                return 'success';
            }

            if (str_contains($normalized, 'progress') || str_contains($normalized, 'pending')) {
                return 'info';
            }
        }

        return empty($timeOut) ? 'info' : 'success';
    }

    private function formatMethod(mixed $method): string
    {
        if (empty($method)) {
            return 'N/A';
        }

        return Str::of((string) $method)
            ->replace(['_', '-'], ' ')
            ->headline()
            ->toString();
    }

    private function selectedTermId(): ?int
    {
        if (! str_starts_with($this->termScope, 'term:')) {
            return null;
        }

        $termId = (int) str_replace('term:', '', $this->termScope);

        return $termId > 0 ? $termId : null;
    }
}
