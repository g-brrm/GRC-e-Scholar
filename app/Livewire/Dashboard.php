<?php

namespace App\Livewire;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Spatie\Permission\Models\Role;

#[Title('Dashboard')]
class Dashboard extends Component
{
    /** @var array<string, bool> */
    private array $tableExistsCache = [];

    /** @var array<string, array<int, string>> */
    private array $tableColumnsCache = [];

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

    public int $pendingUpdatingCount = 0;

    public int $pendingRenewalCount = 0;

    public int $autoApprovedUpdatingCount = 0;

    public int $pendingDocsAndGratisCount = 0;

    public int $maxSeriesValue = 1;

    public bool $hasAttendanceLogs = false;

    public function mount(): void
    {
        $user = auth()->user();

        if ($user?->primaryRoleName() === 'department_head') {
            $this->redirect(route('department_head.dashboard', absolute: false), navigate: true);

            return;
        }

        if ($user?->primaryRoleName() === 'cell_group_leader') {
            $this->redirect(route('cell_leader.dashboard', absolute: false), navigate: true);

            return;
        }

        if ($user?->primaryRoleName() === 'pastor') {
            $this->redirect(route('pastor.dashboard', absolute: false), navigate: true);

            return;
        }

        $this->authorizeDashboardAccess();

        if ($user?->isSuperAdmin()) {
            return;
        }

        $this->refreshDashboardData();
    }

    public function updatedTermScope(string $value): void
    {
        $this->termScope = $value;
        $this->refreshDashboardData();
    }

    public function refreshDashboardData(): void
    {
        $this->loadAcademicTerms();
        $this->syncTermSelection();
        $this->loadOverviewStats();
        $this->loadScholarshipSummary();
        $this->loadTrendSeries();
        $this->loadRecentActivities();
    }

    public function render()
    {
        if (auth()->user()?->isSuperAdmin()) {
            return view('livewire.dashboard-superadmin');
        }

        return view('livewire.dashboard');
    }

    private function loadAcademicTerms(): void
    {
        if (! $this->tableExists('academic_terms')) {
            $this->academicTerms = [];
            $this->activeTermId = null;

            return;
        }

        $terms = DB::table('academic_terms')
            ->select(['id', 'academic_year_start', 'academic_year_end', 'semester', 'is_active'])
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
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

    private function loadOverviewStats(): void
    {
        if (! $this->tableExists('users')) {
            $this->totalUsers = 0;
            $this->activeUsers = 0;
            $this->inactiveUsers = 0;
            $this->todayAttendanceLogs = 0;

            return;
        }

        $userQuery = $this->getScopedUsersQuery();
        $usersColumns = $this->tableColumns('users');
        $hasStatus = in_array('status', $usersColumns, true);

        $this->totalUsers = (clone $userQuery)->count();
        $this->activeUsers = $hasStatus
            ? (clone $userQuery)->where('status', 'active')->count()
            : (clone $userQuery)->whereNotNull('email_verified_at')->count();
        $this->inactiveUsers = $hasStatus
            ? (clone $userQuery)->where('status', 'inactive')->count()
            : max($this->totalUsers - $this->activeUsers, 0);

        if (! $this->tableExists('attendance_logs')) {
            $this->todayAttendanceLogs = 0;

            return;
        }

        $attendanceColumns = $this->tableColumns('attendance_logs');
        $dateExpression = $this->resolveDateExpression($attendanceColumns);

        if ($dateExpression === null) {
            $this->todayAttendanceLogs = 0;

            return;
        }

        $attendanceQuery = $this->getScopedAttendanceQuery();

        $this->todayAttendanceLogs = (clone $attendanceQuery)
            ->whereDate(DB::raw($dateExpression), now()->toDateString())
            ->count();
    }

    private function loadScholarshipSummary(): void
    {
        $termId = $this->resolveScopedTermId();

        $this->pendingUpdatingCount = $this->tableExists('updating_applications')
            ? DB::table('updating_applications')
                ->when($termId !== null, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
                ->whereIn('status', ['submitted', 'pending_review'])
                ->count()
            : 0;

        $this->autoApprovedUpdatingCount = $this->tableExists('updating_applications')
            ? DB::table('updating_applications')
                ->when($termId !== null, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
                ->where('status', 'approved')
                ->where('approval_source', 'system_auto')
                ->count()
            : 0;

        $this->pendingRenewalCount = $this->tableExists('renewal_requests')
            ? DB::table('renewal_requests')
                ->when($termId !== null, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
                ->whereIn('status', ['submitted', 'pending_review'])
                ->count()
            : 0;

        $pendingDocs = ($this->tableExists('grade_slip_submissions')
            ? DB::table('grade_slip_submissions')
                ->when($termId !== null, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
                ->where('status', 'pending')
                ->count()
            : 0)
            + ($this->tableExists('devotion_notebooks')
                ? DB::table('devotion_notebooks')
                    ->when($termId !== null, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
                    ->where('status', 'pending')
                    ->count()
                : 0)
            + ($this->tableExists('gratis_hours')
                ? DB::table('gratis_hours')
                    ->when($termId !== null, fn (Builder $query): Builder => $query->where('academic_term_id', $termId))
                    ->whereNull('verified_at')
                    ->count()
                : 0);

        $this->pendingDocsAndGratisCount = $pendingDocs;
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
        $this->hasAttendanceLogs = $this->tableExists('attendance_logs');

        if (! $this->hasAttendanceLogs) {
            $this->maxSeriesValue = 1;

            return;
        }

        $columns = $this->tableColumns('attendance_logs');
        $dateExpression = $this->resolveDateExpression($columns);

        if ($dateExpression === null) {
            $this->maxSeriesValue = 1;

            return;
        }

        $trendStart = $trendDates->first()->toDateString();
        $hasTimeOutColumn = in_array('time_out', $columns, true);
        $completedLogsSelect = $hasTimeOutColumn
            ? 'SUM(CASE WHEN attendance_logs.time_out IS NOT NULL THEN 1 ELSE 0 END) as completed_logs'
            : '0 as completed_logs';

        $query = $this->getScopedAttendanceQuery()
            ->selectRaw(
                "DATE({$dateExpression}) as day,
                COUNT(*) as total_logs,
                {$completedLogsSelect}"
            )
            ->whereDate(DB::raw($dateExpression), '>=', $trendStart)
            ->groupBy('day')
            ->orderBy('day');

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

        $this->maxSeriesValue = max(1, max($this->totalLogsSeries), max($this->completedLogsSeries));
    }

    private function loadRecentActivities(): void
    {
        if (! $this->tableExists('attendance_logs')) {
            $this->recentActivities = [];
            $this->hasAttendanceLogs = false;

            return;
        }

        $this->hasAttendanceLogs = true;
        $columns = $this->tableColumns('attendance_logs');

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

        $query = $this->getScopedAttendanceQuery()
            ->leftJoin('users as attendance_user', 'attendance_logs.user_id', '=', 'attendance_user.id')
            ->leftJoin('users as recorder_user', 'attendance_logs.recorded_by', '=', 'recorder_user.id')
            ->select($selects)
            ->orderByDesc('attendance_logs.created_at')
            ->limit(5);

        $this->excludeSuperadmins($query, 'recorder_user.id');

        if (! in_array('created_at', $columns, true)) {
            $query->reorder()->orderByDesc('attendance_logs.id');
        }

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

    private function getScopedUsersQuery(): Builder
    {
        $query = DB::table('users');
        $this->excludeSuperadmins($query, 'users.id');

        if ($this->termScope === 'all') {
            return $query;
        }

        $termId = $this->resolveScopedTermId();

        if ($termId === null || ! $this->tableExists('academic_term_user')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereExists(function (Builder $subQuery) use ($termId): void {
            $subQuery
                ->selectRaw('1')
                ->from('academic_term_user')
                ->whereColumn('academic_term_user.user_id', 'users.id')
                ->where('academic_term_user.academic_term_id', $termId);
        });
    }

    private function getScopedAttendanceQuery(): Builder
    {
        $query = DB::table('attendance_logs');
        $this->excludeSuperadmins($query, 'attendance_logs.user_id');

        if ($this->termScope === 'all') {
            return $query;
        }

        $columns = $this->tableExists('attendance_logs')
            ? $this->tableColumns('attendance_logs')
            : [];

        if (! in_array('academic_term_id', $columns, true)) {
            return $query->whereRaw('1 = 0');
        }

        $termId = $this->resolveScopedTermId();

        if ($termId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('attendance_logs.academic_term_id', $termId);
    }

    private function excludeSuperadmins(Builder $query, string $userIdColumn): void
    {
        if (auth()->user()?->hasRole('superadmin')) {
            return;
        }

        $modelHasRolesTable = (string) config('permission.table_names.model_has_roles', 'model_has_roles');
        $rolesTable = (new Role)->getTable();

        $query->whereNotExists(function (Builder $roleQuery) use ($modelHasRolesTable, $rolesTable, $userIdColumn): void {
            $roleQuery
                ->selectRaw('1')
                ->from($modelHasRolesTable)
                ->join($rolesTable, $rolesTable.'.id', '=', $modelHasRolesTable.'.role_id')
                ->whereColumn($modelHasRolesTable.'.model_id', $userIdColumn)
                ->where($modelHasRolesTable.'.model_type', (new User)->getMorphClass())
                ->where($rolesTable.'.name', 'superadmin')
                ->where($rolesTable.'.guard_name', 'web');
        });
    }

    private function resolveScopedTermId(): ?int
    {
        if ($this->termScope === 'active') {
            return $this->activeTermId;
        }

        return $this->selectedTermId();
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

    private function tableExists(string $table): bool
    {
        if (! array_key_exists($table, $this->tableExistsCache)) {
            $this->tableExistsCache[$table] = Schema::hasTable($table);
        }

        return $this->tableExistsCache[$table];
    }

    /**
     * @return array<int, string>
     */
    private function tableColumns(string $table): array
    {
        if (! array_key_exists($table, $this->tableColumnsCache)) {
            $this->tableColumnsCache[$table] = $this->tableExists($table)
                ? Schema::getColumnListing($table)
                : [];
        }

        return $this->tableColumnsCache[$table];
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

        if ($normalized === '') {
            return empty($timeOut) ? 'info' : 'success';
        }

        if (
            str_contains($normalized, 'invalid')
            || str_contains($normalized, 'missing')
            || str_contains($normalized, 'no time in')
            || str_contains($normalized, 'no time out')
            || str_contains($normalized, 'no work')
            || str_contains($normalized, 'absent')
        ) {
            return 'danger';
        }

        if (str_contains($normalized, 'late') && str_contains($normalized, 'undertime')) {
            return 'danger';
        }

        if (str_contains($normalized, 'late') || str_contains($normalized, 'undertime')) {
            return 'danger';
        }

        if (str_contains($normalized, 'progress')) {
            return 'info';
        }

        if (
            str_contains($normalized, 'on-time')
            || str_contains($normalized, 'on time')
            || str_contains($normalized, 'complete')
            || str_contains($normalized, 'present')
        ) {
            return 'success';
        }

        if (str_contains($normalized, 'valid')) {
            return 'success';
        }

        if (str_contains($normalized, 'pending')) {
            return 'info';
        }

        if (str_contains($normalized, 'error')) {
            return 'danger';
        }

        return 'info';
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

    private function authorizeDashboardAccess(): void
    {
        $user = auth()->user();

        abort_unless(
            $user?->can('admin.panel.access')
                || $user?->hasAnyRole(['superadmin', 'admin', 'department_head']),
            403
        );
    }
}
