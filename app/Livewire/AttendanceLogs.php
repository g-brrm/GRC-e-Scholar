<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\EmployeeDutySchedule;
use App\Models\ScholarshipScannerAssignment;
use App\Services\DepartmentDirectory;
use App\Services\SecurityAuditService;
use App\Support\CsvSanitizer;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Attendance Logs')]
class AttendanceLogs extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public string $departmentFilter = 'all';

    public string $typeFilter = 'all';

    public string $statusFilter = 'all';

    public string $termScope = 'active';

    public string $fromDate = '';

    public string $toDate = '';

    public string $datePreset = '';

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedLogIds = [];

    public ?string $notice = null;

    public string $noticeType = 'info';

    public int $tablePollingIntervalSeconds = 10;

    public bool $showEditLogModal = false;

    public ?int $editingLogId = null;

    public string $editingLogLabel = '';

    public string $editTimeIn = '';

    public string $editTimeOut = '';

    public string $editStatus = '';

    public string $editReason = '';

    public bool $showVoidLogModal = false;

    public ?int $voidingLogId = null;

    public string $voidingLogLabel = '';

    public string $voidReason = '';

    public bool $showBulkVoidLogsModal = false;

    public string $bulkVoidReason = '';

    public function openEditLogModal(int $logId): void
    {
        $this->ensurePermissionAccess('attendance_logs.manage');
        $log = AttendanceLog::query()->with('user:id,name,user_code')->findOrFail($logId);
        $tz = $this->displayTimezone();

        $this->editingLogId = $log->id;
        $this->editingLogLabel = ($log->user?->name ?? 'Unknown').' · '.($log->log_date?->format('M d, Y') ?? '');
        $this->editTimeIn = $log->time_in?->copy()->setTimezone($tz)->format('H:i') ?? '';
        $this->editTimeOut = $log->time_out?->copy()->setTimezone($tz)->format('H:i') ?? '';
        $this->editStatus = (string) ($log->status ?? 'on_time');
        $this->editReason = '';
        $this->resetValidation(['editTimeIn', 'editTimeOut', 'editStatus', 'editReason']);
        $this->showEditLogModal = true;
    }

    public function closeEditLogModal(): void
    {
        $this->showEditLogModal = false;
        $this->editingLogId = null;
        $this->editingLogLabel = '';
        $this->editTimeIn = '';
        $this->editTimeOut = '';
        $this->editStatus = '';
        $this->editReason = '';
        $this->resetValidation(['editTimeIn', 'editTimeOut', 'editStatus', 'editReason']);
    }

    public function saveLogCorrection(): void
    {
        $this->ensurePermissionAccess('attendance_logs.manage');
        abort_unless($this->editingLogId !== null, 404);

        $validated = $this->validate([
            'editTimeIn' => ['nullable', 'date_format:H:i'],
            'editTimeOut' => ['nullable', 'date_format:H:i'],
            'editStatus' => ['required', 'string', 'max:50'],
            'editReason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $tz = $this->displayTimezone();

        DB::transaction(function () use ($validated, $tz): void {
            $log = AttendanceLog::query()->lockForUpdate()->findOrFail($this->editingLogId);
            $dateStr = $log->log_date?->toDateString() ?? now($tz)->toDateString();

            $before = [
                'time_in' => $log->time_in?->toIso8601String(),
                'time_out' => $log->time_out?->toIso8601String(),
                'status' => $log->status,
            ];

            $newTimeIn = filled($validated['editTimeIn'])
                ? Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$validated['editTimeIn']}", $tz)->utc()
                : null;
            $newTimeOut = filled($validated['editTimeOut'])
                ? Carbon::createFromFormat('Y-m-d H:i', "{$dateStr} {$validated['editTimeOut']}", $tz)->utc()
                : null;

            $log->forceFill([
                'time_in' => $newTimeIn,
                'time_out' => $newTimeOut,
                'status' => trim($validated['editStatus']),
            ])->save();

            app(SecurityAuditService::class)->recordRequired(
                'attendance',
                'attendance_log_corrected',
                auth()->user(),
                $log,
                [
                    'reason' => trim($validated['editReason']),
                    'before' => $before,
                    'after' => [
                        'time_in' => $log->time_in?->toIso8601String(),
                        'time_out' => $log->time_out?->toIso8601String(),
                        'status' => $log->status,
                    ],
                ],
            );
        });

        $this->closeEditLogModal();
        $this->dispatch('toast', message: 'Attendance log corrected and audit-logged.', type: 'success');
    }

    public function confirmVoidLog(int $logId): void
    {
        $this->ensurePermissionAccess('attendance_logs.manage');
        $log = AttendanceLog::query()->with('user:id,name')->findOrFail($logId);

        $this->voidingLogId = $log->id;
        $this->voidingLogLabel = ($log->user?->name ?? 'Unknown').' · '.($log->log_date?->format('M d, Y') ?? '');
        $this->voidReason = '';
        $this->resetValidation('voidReason');
        $this->showVoidLogModal = true;
    }

    public function cancelVoidLog(): void
    {
        $this->showVoidLogModal = false;
        $this->voidingLogId = null;
        $this->voidingLogLabel = '';
        $this->voidReason = '';
        $this->resetValidation('voidReason');
    }

    public function proceedVoidLog(): void
    {
        $this->ensurePermissionAccess('attendance_logs.manage');
        abort_unless($this->voidingLogId !== null, 404);

        $validated = $this->validate([
            'voidReason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        DB::transaction(function () use ($validated): void {
            $log = AttendanceLog::query()->lockForUpdate()->findOrFail($this->voidingLogId);
            $snapshot = [
                'user_id' => $log->user_id,
                'log_date' => $log->log_date?->toDateString(),
                'time_in' => $log->time_in?->toIso8601String(),
                'time_out' => $log->time_out?->toIso8601String(),
                'status' => $log->status,
                'reason' => trim($validated['voidReason']),
            ];

            app(SecurityAuditService::class)->recordRequired(
                'attendance',
                'attendance_log_voided',
                auth()->user(),
                $log,
                $snapshot,
            );

            $log->delete();
        });

        $this->cancelVoidLog();
        $this->resetPage();
        $this->dispatch('toast', message: 'Attendance log voided and audit-logged.', type: 'success');
    }

    public function confirmBulkVoidLogs(): void
    {
        $this->ensurePermissionAccess('attendance_logs.manage');

        $ids = collect($this->selectedLogIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one attendance log to void.');

            return;
        }

        $this->bulkVoidReason = '';
        $this->resetValidation(['bulk', 'bulkVoidReason']);
        $this->showBulkVoidLogsModal = true;
    }

    public function cancelBulkVoidLogs(): void
    {
        $this->showBulkVoidLogsModal = false;
        $this->bulkVoidReason = '';
        $this->resetValidation('bulkVoidReason');
    }

    public function proceedBulkVoidLogs(): void
    {
        $this->ensurePermissionAccess('attendance_logs.manage');

        $validated = $this->validate([
            'bulkVoidReason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $ids = collect($this->selectedLogIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->cancelBulkVoidLogs();
            $this->addError('bulk', 'Select at least one attendance log to void.');

            return;
        }

        $reason = trim($validated['bulkVoidReason']);
        $voidedCount = 0;

        DB::transaction(function () use ($ids, $reason, &$voidedCount): void {
            $logs = AttendanceLog::query()
                ->whereKey($ids)
                ->lockForUpdate()
                ->get();

            foreach ($logs as $log) {
                $snapshot = [
                    'user_id' => $log->user_id,
                    'log_date' => $log->log_date?->toDateString(),
                    'time_in' => $log->time_in?->toIso8601String(),
                    'time_out' => $log->time_out?->toIso8601String(),
                    'status' => $log->status,
                    'reason' => $reason,
                    'bulk' => true,
                ];

                app(SecurityAuditService::class)->recordRequired(
                    'attendance',
                    'attendance_log_voided',
                    auth()->user(),
                    $log,
                    $snapshot,
                );

                $log->delete();
                $voidedCount++;
            }
        });

        $skipped = count($ids) - $voidedCount;
        $this->cancelBulkVoidLogs();
        $this->selectedLogIds = [];
        $this->selectPage = false;
        $this->resetPage();

        if ($voidedCount === 0) {
            $this->addError('bulk', 'No eligible attendance logs matched your selection.');

            return;
        }

        $suffix = $skipped > 0 ? " ({$skipped} already removed)" : '';
        $this->dispatch('toast', message: "{$voidedCount} attendance log(s) voided and audit-logged{$suffix}.", type: 'success');
    }

    public function mount(): void
    {
        $this->authorizeAttendanceLogsAccess();
        $this->tablePollingIntervalSeconds = SystemSettings::integer('app.table_polling_interval_seconds', 10, 5);

        if (! $this->canViewAcademicTermFilter()) {
            $this->termScope = 'active';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTermScope(): void
    {
        if (! $this->canViewAcademicTermFilter()) {
            $this->termScope = 'active';
        }

        $this->resetPage();
    }

    public function updatedFromDate(): void
    {
        $this->datePreset = 'custom';
        $this->normalizeDateRange();
        $this->resetPage();
    }

    public function updatedToDate(): void
    {
        $this->datePreset = 'custom';
        $this->normalizeDateRange();
        $this->resetPage();
    }

    public function updatedSelectPage(bool $value): void
    {
        $this->selectPage = $value;
        $this->selectedLogIds = $value ? $this->currentLogIds() : [];
    }

    public function clearSelection(): void
    {
        $this->selectPage = false;
        $this->selectedLogIds = [];
    }

    public function updatedSelectedLogIds(): void
    {
        $currentIds = $this->currentLogIds();
        $this->selectedLogIds = array_values(array_intersect($this->selectedLogIds, $currentIds));
        $this->selectPage = count($currentIds) > 0 && count($this->selectedLogIds) === count($currentIds);
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->departmentFilter = 'all';
        $this->typeFilter = 'all';
        $this->statusFilter = 'all';
        $this->termScope = 'active';
        $this->fromDate = '';
        $this->toDate = '';
        $this->datePreset = '';
        $this->notice = null;
        $this->selectedLogIds = [];
        $this->selectPage = false;
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['departmentFilter', 'typeFilter', 'statusFilter', 'termScope'];
    }

    public function updatedDatePreset(string $value): void
    {
        if (in_array($value, ['today', '7days', '30days'], true)) {
            $this->setDateRange($value);
        } elseif ($value === 'custom') {
            $this->resetPage();
        } else {
            $this->fromDate = '';
            $this->toDate = '';
            $this->resetPage();
        }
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
        $baseQuery = $this->filteredLogsQuery();
        $logs = (clone $baseQuery)->paginate($this->perPage);

        return view('livewire.attendance-logs', [
            'logs' => $logs,
            'logStats' => [
                'total' => $logs->total(),
                'completed' => (clone $baseQuery)->whereNotNull('time_out')->count(),
                'open' => (clone $baseQuery)->whereNull('time_out')->count(),
            ],
            'canViewAcademicTermFilter' => $this->canViewAcademicTermFilter(),
            'isDepartmentScoped' => ! $this->hasGlobalLogsAccess() && $this->hasDepartmentLogsAccess(),
            'departmentOptions' => $this->departmentOptions(),
            'typeOptions' => $this->typeOptions(),
            'termOptions' => $this->academicTermOptions(),
            'statusOptions' => $this->statusOptions(),
            'printExportUrl' => route('attendance-logs.print', $this->exportFilters()),
            'selectedPrintExportUrl' => route('attendance-logs.print', $this->selectedExportFilters()),
            'tablePollingIntervalSeconds' => $this->tablePollingIntervalSeconds,
        ]);
    }

    public function exportCsv(): StreamedResponse
    {
        $this->authorizeAttendanceLogsAccess();

        $timezone = $this->displayTimezone();
        $fileName = 'attendance-logs-'.now()->format('Ymd_His').'.csv';

        app(SecurityAuditService::class)->record(
            'attendance',
            'attendance_logs_exported',
            auth()->user(),
            null,
            ['scope' => 'filtered', 'term_scope' => $this->termScope],
        );

        return response()->streamDownload(function () use ($timezone): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                return;
            }

            fputcsv($stream, [
                'Student ID',
                'Name',
                'Type',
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
                fputcsv($stream, CsvSanitizer::row([
                    (string) ($log->user?->user_code ?? '-'),
                    (string) ($log->user?->name ?? '-'),
                    $log->scannerType(),
                    (string) ($log->user?->department?->name ?? '-'),
                    (string) ($log->academicTerm?->label ?? '-'),
                    (string) ($log->log_date?->format('Y-m-d') ?? '-'),
                    (string) ($log->time_in?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '-'),
                    (string) ($log->time_out?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '-'),
                    (string) ($log->status ?? 'No Status'),
                    (string) Str::of((string) $log->method)->replace(['_', '-'], ' ')->headline(),
                    (string) ($log->recorder?->name ?? '-'),
                    (string) ($log->updated_at?->copy()->setTimezone($timezone)->format('Y-m-d h:i:s A') ?? '-'),
                ]));
            }

            fclose($stream);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportSelectedCsv(): StreamedResponse
    {
        $this->authorizeAttendanceLogsAccess();

        $timezone = $this->displayTimezone();
        $fileName = 'attendance-logs-selected-'.now()->format('Ymd_His').'.csv';

        app(SecurityAuditService::class)->record(
            'attendance',
            'attendance_logs_exported',
            auth()->user(),
            null,
            ['scope' => 'selected', 'count' => count($this->selectedLogIds)],
        );

        return response()->streamDownload(function () use ($timezone): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                return;
            }

            fputcsv($stream, [
                'Student ID',
                'Name',
                'Type',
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

            foreach ($this->selectedLogsQuery()->lazyById(500, 'attendance_logs.id') as $log) {
                fputcsv($stream, CsvSanitizer::row([
                    (string) ($log->user?->user_code ?? '-'),
                    (string) ($log->user?->name ?? '-'),
                    $log->scannerType(),
                    (string) ($log->user?->department?->name ?? '-'),
                    (string) ($log->academicTerm?->label ?? '-'),
                    (string) ($log->log_date?->format('Y-m-d') ?? '-'),
                    (string) ($log->time_in?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '-'),
                    (string) ($log->time_out?->copy()->setTimezone($timezone)->format('h:i:s A') ?? '-'),
                    (string) ($log->status ?? 'No Status'),
                    (string) Str::of((string) $log->method)->replace(['_', '-'], ' ')->headline(),
                    (string) ($log->recorder?->name ?? '-'),
                    (string) ($log->updated_at?->copy()->setTimezone($timezone)->format('Y-m-d h:i:s A') ?? '-'),
                ]));
            }

            fclose($stream);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredLogsQuery(): Builder
    {
        $query = AttendanceLog::query()
            ->with([
                'user:id,name,email,user_code,department_id',
                'user.department:id,name',
                'scanner:id,name',
                'scanner.scholarshipScannerAssignments:id,user_id,area',
                'recorder:id,name',
                'recorder.scholarshipScannerAssignments:id,user_id,area',
                'academicTerm:id,academic_year_start,academic_year_end,semester',
            ])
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
                    fn (Builder $userQuery): Builder => $userQuery->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $this->departmentFilter))
                )
            )
            ->when(
                $this->typeFilter !== 'all',
                fn (Builder $builder): Builder => $builder->forScannerType($this->typeFilter)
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

    private function selectedLogsQuery(): Builder
    {
        return $this->filteredLogsQuery()
            ->whereKey($this->selectedLogIds);
    }

    private function applyAcademicTermScope(Builder $query): void
    {
        if (! $this->canViewAcademicTermFilter()) {
            $termId = AcademicTerm::activeId();

            if ($termId === null) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where('academic_term_id', $termId);

            return;
        }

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
        $directory = app(DepartmentDirectory::class);

        if ($this->hasGlobalLogsAccess()) {
            return $directory->options();
        }

        $departmentId = auth()->user()?->department_id;

        if ($departmentId === null) {
            return [];
        }

        return $directory->optionsForDepartmentId((int) $departmentId);
    }

    /**
     * @return array<string, string>
     */
    private function typeOptions(): array
    {
        $areas = ScholarshipScannerAssignment::query()
            ->whereNotNull('area')
            ->where('area', '!=', '')
            ->select('area')
            ->distinct()
            ->orderBy('area')
            ->pluck('area', 'area')
            ->all();

        return ['all' => 'All Types', ...$areas];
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
            'type' => $this->typeFilter,
            'status' => $this->statusFilter,
            'term' => $this->termScope,
            'from' => $this->fromDate,
            'to' => $this->toDate,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function selectedExportFilters(): array
    {
        return [
            ...$this->exportFilters(),
            'selected' => implode(',', $this->selectedLogIds),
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

        $departmentIds = app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentId);
        $query
            ->whereHas('user', fn (Builder $userQuery): Builder => $userQuery->whereIn(
                'id',
                EmployeeDutySchedule::query()
                    ->select('student_id')
                    ->whereIn('department_id', $departmentIds)
                    ->where('status', '!=', 'cancelled')
            ))
            ->whereDoesntHave('scanner.scholarshipScannerAssignments')
            ->where(function (Builder $inner): void {
                $inner->whereNotNull('scanner_user_id')
                    ->orWhereDoesntHave('recorder.scholarshipScannerAssignments');
            });
    }

    /**
     * @return array<int, int>
     */
    private function currentLogIds(): array
    {
        return $this->filteredLogsQuery()
            ->forPage($this->getPage(), $this->perPage)
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();
    }

    private function canViewAcademicTermFilter(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->hasRole('superadmin') || $user->can('academic_terms.manage'));
    }
}
