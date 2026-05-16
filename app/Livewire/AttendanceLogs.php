<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Attendance Logs')]
class AttendanceLogs extends Component
{
    use EnsuresSuperAdminAccess;
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public string $departmentFilter = 'all';

    public string $roleFilter = 'all';

    public string $statusFilter = 'all';

    public string $termScope = 'active';

    public string $fromDate = '';

    public string $toDate = '';

    public ?string $notice = null;

    public string $noticeType = 'info';

    public function mount(): void
    {
        $this->authorizeAttendanceLogsAccess();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTermScope(): void
    {
        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->normalizeDateRange();
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->normalizeDateRange();
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->departmentFilter = 'all';
        $this->roleFilter = 'all';
        $this->statusFilter = 'all';
        $this->termScope = 'active';
        $this->fromDate = '';
        $this->toDate = '';
        $this->notice = null;
        $this->resetPage();
    }

    public function setDateRange(string $range): void
    {
        $today = now()->toDateString();

        if ($range === 'today') {
            $this->fromDate = $today;
            $this->toDate = $today;
            $this->notice = null;
            $this->resetPage();

            return;
        }

        if ($range === '7days') {
            $this->fromDate = now()->subDays(6)->toDateString();
            $this->toDate = $today;
            $this->notice = null;
            $this->resetPage();

            return;
        }

        if ($range === '30days') {
            $this->fromDate = now()->subDays(29)->toDateString();
            $this->toDate = $today;
            $this->notice = null;
            $this->resetPage();

            return;
        }

        if ($range === 'all') {
            $this->fromDate = '';
            $this->toDate = '';
            $this->notice = null;
            $this->resetPage();
        }
    }

    public function dismissNotice(): void
    {
        $this->notice = null;
    }

    public function render(): View
    {
        return view('livewire.attendance-logs', [
            'logs' => $this->filteredLogsQuery()->simplePaginate($this->perPage),
            'departmentOptions' => $this->departmentOptions(),
            'roleOptions' => $this->roleOptions(),
            'termOptions' => $this->academicTermOptions(),
            'statusOptions' => $this->statusOptions(),
            'printExportUrl' => route('attendance-logs.print', $this->exportFilters()),
        ]);
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorizeAttendanceLogsAccess();

        $timezone = $this->displayTimezone();
        $fileName = 'attendance-logs-'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($timezone): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                return;
            }

            fputcsv($stream, [
                'User Code',
                'Name',
                'Role',
                'Department',
                'Academic Term',
                'Log Date',
                'Time In',
                'Time Out',
                'Status',
                'Method',
                'Recorded By',
                'Updated At',
            ]);

            foreach ($this->filteredLogsQuery()->lazyById(500, 'attendance_logs.id') as $log) {
                fputcsv($stream, [
                    (string) ($log->user?->user_code ?? '-'),
                    (string) ($log->user?->name ?? '-'),
                    (string) ($log->user?->roles?->pluck('name')->join(', ') ?: '-'),
                    (string) ($log->user?->department?->name ?? '-'),
                    (string) ($log->academicTerm?->label ?? '-'),
                    (string) ($log->log_date?->format('Y-m-d') ?? '-'),
                    (string) ($log->time_in?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '-'),
                    (string) ($log->time_out?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '-'),
                    (string) ($log->status ?? 'No Status'),
                    (string) Str::of((string) $log->method)->replace(['_', '-'], ' ')->headline(),
                    (string) ($log->recorder?->name ?? '-'),
                    (string) ($log->updated_at?->copy()->setTimezone($timezone)->format('Y-m-d h:i:s A') ?? '-'),
                ]);
            }

            fclose($stream);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredLogsQuery(): Builder
    {
        $query = AttendanceLog::query()
            ->with(['user.department:id,name', 'user.roles:id,name', 'academicTerm:id,academic_year_start,academic_year_end,semester', 'recorder:id,name'])
            ->when(
                $this->search !== '',
                fn (Builder $builder): Builder => $builder->whereHas('user', function (Builder $userQuery): void {
                    $userQuery
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%');
                })
            )
            ->when(
                $this->departmentFilter !== 'all',
                fn (Builder $builder): Builder => $builder->whereHas(
                    'user',
                    fn (Builder $userQuery): Builder => $userQuery->where('department_id', (int) $this->departmentFilter)
                )
            )
            ->when(
                $this->roleFilter !== 'all',
                fn (Builder $builder): Builder => $builder->whereHas(
                    'user.roles',
                    fn (Builder $roleQuery): Builder => $roleQuery->where('name', $this->roleFilter)
                )
            )
            ->when(
                $this->statusFilter !== 'all',
                fn (Builder $builder): Builder => $builder->where('status', $this->statusFilter)
            )
            ->when(
                $this->fromDate !== '',
                fn (Builder $builder): Builder => $builder->whereDate('log_date', '>=', $this->fromDate)
            )
            ->when(
                $this->toDate !== '',
                fn (Builder $builder): Builder => $builder->whereDate('log_date', '<=', $this->toDate)
            );

        $this->applyAccessScope($query);
        $this->applyAcademicTermScope($query);

        return $query
            ->orderByDesc('log_date')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    private function applyAcademicTermScope(Builder $query): void
    {
        if ($this->termScope === 'all') {
            return;
        }

        $termId = $this->termScope === 'active'
            ? AcademicTerm::activeId()
            : $this->selectedTermId();

        if ($termId === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('academic_term_id', $termId);
    }

    /**
     * @return array<string, string>
     */
    private function academicTermOptions(): array
    {
        $options = [
            'active' => 'Current Active Term',
            'all' => 'Show All Academic Terms',
        ];

        $termOptions = AcademicTerm::query()
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(fn (AcademicTerm $term): array => [
                'term:'.$term->id => $term->label,
            ])
            ->all();

        return [...$options, ...$termOptions];
    }

    /**
     * @return array<string, string>
     */
    private function statusOptions(): array
    {
        $query = AttendanceLog::query()
            ->whereNotNull('status')
            ->where('status', '!=', '');

        $this->applyAccessScope($query);
        $this->applyAcademicTermScope($query);

        $statuses = $query
            ->select('status')
            ->distinct()
            ->orderBy('status')
            ->pluck('status')
            ->all();

        $options = ['all' => 'All Statuses'];

        foreach ($statuses as $status) {
            $options[(string) $status] = (string) $status;
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private function departmentOptions(): array
    {
        if ($this->hasGlobalLogsAccess()) {
            return Department::query()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        }

        $departmentId = auth()->user()?->department_id;

        if ($departmentId === null) {
            return [];
        }

        return Department::query()
            ->whereKey($departmentId)
            ->pluck('name', 'id')
            ->toArray();
    }

    /**
     * @return array<string, string>
     */
    private function roleOptions(): array
    {
        if ($this->hasGlobalLogsAccess()) {
            return [
                'all' => 'All Roles',
                'student' => 'student',
                'employee' => 'employee',
                'department_head' => 'department_head',
                'admin' => 'admin',
                'superadmin' => 'superadmin',
            ];
        }

        return [
            'all' => 'All Roles',
            'student' => 'student',
            'employee' => 'employee',
        ];
    }

    private function selectedTermId(): ?int
    {
        if (! str_starts_with($this->termScope, 'term:')) {
            return null;
        }

        $termId = (int) str_replace('term:', '', $this->termScope);

        return $termId > 0 ? $termId : null;
    }

    /**
     * @return array<string, string>
     */
    private function exportFilters(): array
    {
        return [
            'search' => $this->search,
            'department' => $this->departmentFilter,
            'role' => $this->roleFilter,
            'status' => $this->statusFilter,
            'term' => $this->termScope,
            'from' => $this->fromDate,
            'to' => $this->toDate,
        ];
    }

    private function displayTimezone(): string
    {
        return SystemSettings::string('app.display_timezone', 'Asia/Manila');
    }

    private function normalizeDateRange(): void
    {
        if ($this->fromDate === '' || $this->toDate === '') {
            return;
        }

        if ($this->fromDate <= $this->toDate) {
            return;
        }

        [$this->fromDate, $this->toDate] = [$this->toDate, $this->fromDate];
        $this->noticeType = 'info';
        $this->notice = 'Date range was auto-corrected because From Date was after To Date.';
    }

    private function authorizeAttendanceLogsAccess(): void
    {
        $user = auth()->user();

        abort_unless(
            $user?->can('attendance_logs.manage')
                || $user?->can('attendance.logs.view.all')
                || $user?->can('attendance.logs.view.department')
                || $user?->hasAnyRole(['superadmin', 'admin', 'department_head']),
            403
        );
    }

    private function hasGlobalLogsAccess(): bool
    {
        $user = auth()->user();

        return $user?->can('attendance_logs.manage')
            || $user?->can('attendance.logs.view.all')
            || $user?->hasAnyRole(['superadmin', 'admin']);
    }

    private function hasDepartmentLogsAccess(): bool
    {
        $user = auth()->user();

        return $user?->can('attendance.logs.view.department')
            || $user?->hasRole('department_head');
    }

    private function applyAccessScope(Builder $query): void
    {
        if ($this->hasGlobalLogsAccess()) {
            return;
        }

        if (! $this->hasDepartmentLogsAccess()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $departmentId = auth()->user()?->department_id;

        if ($departmentId === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->whereHas('user', fn (Builder $userQuery): Builder => $userQuery->where('department_id', $departmentId));
    }
}
