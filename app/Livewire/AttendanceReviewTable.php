<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HasBulkSelection;
use App\Models\AcademicTerm;
use App\Models\CaregroupAttendance;
use App\Models\FellowshipAttendance;
use App\Models\FellowshipSchedule;
use App\Models\ScholarshipAttendanceSession;
use App\Models\ScholarshipScannerAssignment;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\ScholarshipAttendanceService;
use App\Services\ScholarshipBulkApprovalDispatcher;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * One table for every fellowship/caregroup record: pending attendance,
 * attendance sessions, and scanner access. Context chips re-filter the
 * same table; nothing swaps the page.
 */
#[Title('Attendance Records')]
class AttendanceReviewTable extends Component
{
    use EnsuresSuperAdminAccess;
    use HasBulkSelection;
    use WithPagination;

    public bool $showRejectRecordModal = false;

    public string $pendingRejectKind = '';

    public ?int $pendingRejectId = null;

    public string $rejectReason = '';

    public const SCANNER_AREAS = [
        'SA' => 'SA',
        'Housekeeping' => 'Housekeeping',
    ];

    public string $context = 'all';

    public string $search = '';

    public int $perPage = 15;

    public bool $showSessionModal = false;

    public string $sessionContext = 'fellowship';

    public string $academicTermId = '';

    public string $fellowshipScheduleId = '';

    public string $sessionTitle = '';

    public string $meetingDate = '';

    public string $opensAt = '';

    public string $closesAt = '';

    public bool $showSessionScannerModal = false;

    public ?int $selectedSessionId = null;

    public string $scannerId = '';

    public bool $showAssignScannerModal = false;

    public string $scannerUserId = '';

    public string $assignmentArea = 'SA';

    public bool $showRevokeModal = false;

    public ?int $pendingRevokeUserId = null;

    public string $pendingRevokeArea = '';

    public string $academicTermFilter = '';

    public string $locationFilter = 'all';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $showScheduleModal = false;

    public bool $isEditingSchedule = false;

    public ?int $editingScheduleId = null;

    public string $scheduleTitle = '';

    public string $scheduleDate = '';

    public string $scheduleStartTime = '';

    public string $scheduleEndTime = '';

    public string $scheduleLocation = '';

    public string $scheduleChurch = '';

    public bool $repeatWeeklyUntilSemesterEnd = false;

    public bool $showDeleteScheduleModal = false;

    public ?int $pendingDeleteScheduleId = null;

    public bool $showScheduleAttendanceModal = false;

    public ?int $attendanceScheduleId = null;

    /** @var array<int, array<string, mixed>> */
    public array $scheduleAttendanceRecords = [];

    /** @var array<int, string> */
    private const FELLOWSHIP_PERMISSIONS = [
        'fellowship.attendance.manage',
        'requirements.verify.group',
        'requirements.verify.pastoral',
    ];

    /** @var array<int, string> */
    private const CAREGROUP_PERMISSIONS = ['caregroup.attendance.verify'];

    private const SESSION_PERMISSION = 'scholarship.attendance.sessions.manage';

    private const SCANNER_PERMISSION = 'scholarship.scanners.manage';

    private const SCHEDULE_PERMISSION = 'fellowship.schedules.manage';

    public bool $schedulesOnly = false;

    public function mount(bool $schedulesOnly = false): void
    {
        $this->schedulesOnly = $schedulesOnly;
        $this->ensureAnyPermissionAccess([
            ...self::FELLOWSHIP_PERMISSIONS,
            ...self::CAREGROUP_PERMISSIONS,
            self::SESSION_PERMISSION,
            self::SCANNER_PERMISSION,
            self::SCHEDULE_PERMISSION,
        ]);

        $this->academicTermFilter = (string) (AcademicTerm::activeId() ?? '');

        $this->resetSessionForm();
        $this->resetScannerForms();
        $this->resetScheduleForm();

        if ($this->schedulesOnly) {
            $this->context = 'schedule';

            return;
        }

        if (! $this->canReviewFellowship() && ! $this->canManageSessions()) {
            $this->context = 'caregroup';
        }

        if (! $this->canReviewCaregroup() && ! $this->canManageSessions()) {
            $this->context = 'fellowship';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setContext(string $context): void
    {
        if (! in_array($context, ['all', 'fellowship', 'caregroup', 'schedule'], true)) {
            return;
        }

        if (! $this->canUseContext($context)) {
            return;
        }

        $this->context = $context;
        $this->resetPage();
    }

    #[On('attendance-review-context')]
    public function filterContext(string $context): void
    {
        $this->setContext($context);
    }

    public function verify(string $kind, int $recordId): void
    {
        $this->decide($kind, $recordId, true);
    }

    public function reject(string $kind, int $recordId, string $reason = ''): void
    {
        $this->decide($kind, $recordId, false, $reason);
    }

    public function confirmRejectRecord(string $kind, int $recordId): void
    {
        $this->pendingRejectKind = $kind;
        $this->pendingRejectId = $recordId;
        $this->rejectReason = '';
        $this->resetValidation('rejectReason');
        $this->showRejectRecordModal = true;
    }

    public function cancelRejectRecord(): void
    {
        $this->showRejectRecordModal = false;
        $this->pendingRejectKind = '';
        $this->pendingRejectId = null;
        $this->rejectReason = '';
        $this->resetValidation('rejectReason');
    }

    public function proceedRejectRecord(): void
    {
        $this->validate([
            'rejectReason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        if ($this->pendingRejectKind !== '' && $this->pendingRejectId !== null) {
            $this->decide($this->pendingRejectKind, $this->pendingRejectId, false, $this->rejectReason);
        }

        $this->cancelRejectRecord();
    }

    public function prepareApproveAllReady(): void
    {
        abort_unless($this->canReviewFellowship() || $this->canReviewCaregroup(), 403);

        $count = $this->pendingAttendanceCount();

        if ($count === 0) {
            $this->addError('bulk', 'No pending fellowship or caregroup attendance records match.');

            return;
        }

        $this->resetValidation('bulk');
        $this->openApproveAllReadyModal($count);
    }

    public function approveAllReady(): void
    {
        abort_unless($this->canReviewFellowship() || $this->canReviewCaregroup(), 403);
        $this->cancelApproveAllReady();

        $approved = 0;
        $threshold = (int) config('scholarship.bulk.sync_threshold', 50);

        if ($this->canReviewFellowship() && in_array($this->context, ['all', 'fellowship'], true)) {
            $fellowshipIds = [];
            FellowshipAttendance::query()
                ->whereNull('verified_at')
                ->reorder('id')
                ->chunkById(200, function ($items) use (&$fellowshipIds): void {
                    foreach ($items as $item) {
                        $fellowshipIds[] = (int) $item->id;
                    }
                }, 'id');

            if (count($fellowshipIds) > $threshold) {
                $dispatch = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
                    workflow: 'fellowship_attendance',
                    recordIds: $fellowshipIds,
                    actor: auth()->user(),
                );
                $this->dispatch('toast', message: "Queued {$dispatch['requested']} fellowship record(s) for verification.", type: 'success');
            } elseif ($fellowshipIds !== []) {
                FellowshipAttendance::query()
                    ->with('user')
                    ->whereIn('id', $fellowshipIds)
                    ->orderBy('id')
                    ->chunkById(25, function ($items) use (&$approved): void {
                        DB::transaction(function () use ($items, &$approved): void {
                            foreach ($items as $item) {
                                $item->update([
                                    'verified_by' => auth()->id(),
                                    'verified_at' => now(),
                                ]);
                                app(SecurityAuditService::class)->recordRequired(
                                    'scholarship',
                                    'requirement_approved',
                                    auth()->user(),
                                    $item,
                                    ['bulk' => true],
                                );
                                $approved++;
                            }
                        });
                        $automation = app(\App\Services\ScholarshipAutomationService::class);
                        foreach ($items as $item) {
                            $termId = (int) ($item->fellowshipSchedule?->academic_term_id ?? 0);
                            if ($termId > 0) {
                                $automation->tryAutoApprovePendingUpdatingFor((int) $item->user_id, $termId);
                            }
                            $item->user?->notify(new StudentPortalNotification(
                                'Fellowship Attendance Verified',
                                'Your fellowship attendance record has been verified.',
                                route('student.fellowships'),
                                'check-circle',
                            ));
                        }
                    });
            }
        }

        if ($this->canReviewCaregroup() && in_array($this->context, ['all', 'caregroup'], true)) {
            $caregroupIds = [];
            CaregroupAttendance::query()
                ->whereNull('verified_at')
                ->reorder('id')
                ->chunkById(200, function ($items) use (&$caregroupIds): void {
                    foreach ($items as $item) {
                        $caregroupIds[] = (int) $item->id;
                    }
                }, 'id');

            if (count($caregroupIds) > $threshold) {
                $dispatch = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
                    workflow: 'caregroup_attendance',
                    recordIds: $caregroupIds,
                    actor: auth()->user(),
                );
                $this->dispatch('toast', message: "Queued {$dispatch['requested']} caregroup record(s) for verification.", type: 'success');
            } elseif ($caregroupIds !== []) {
                CaregroupAttendance::query()
                    ->with('user')
                    ->whereIn('id', $caregroupIds)
                    ->orderBy('id')
                    ->chunkById(25, function ($items) use (&$approved): void {
                        DB::transaction(function () use ($items, &$approved): void {
                            foreach ($items as $item) {
                                $item->update([
                                    'verified_by' => auth()->id(),
                                    'verified_at' => now(),
                                ]);
                                app(SecurityAuditService::class)->recordRequired(
                                    'scholarship',
                                    'requirement_approved',
                                    auth()->user(),
                                    $item,
                                    ['bulk' => true],
                                );
                                $approved++;
                            }
                        });
                        $automation = app(\App\Services\ScholarshipAutomationService::class);
                        foreach ($items as $item) {
                            $automation->tryAutoApprovePendingUpdatingFor(
                                (int) $item->user_id,
                                (int) $item->academic_term_id,
                            );
                            $item->user?->notify(new StudentPortalNotification(
                                'Caregroup Attendance Verified',
                                'Your caregroup attendance record has been verified.',
                                route('student.caregroup'),
                                'check-circle',
                            ));
                        }
                    });
            }
        }

        $this->dispatch('toast', message: "{$approved} pending attendance record(s) verified.", type: 'success');
    }

    private function pendingAttendanceCount(): int
    {
        $total = 0;

        if ($this->canReviewFellowship() && in_array($this->context, ['all', 'fellowship'], true)) {
            $total += FellowshipAttendance::query()->whereNull('verified_at')->count();
        }

        if ($this->canReviewCaregroup() && in_array($this->context, ['all', 'caregroup'], true)) {
            $total += CaregroupAttendance::query()->whereNull('verified_at')->count();
        }

        return $total;
    }

    public function render(): View
    {
        return view('livewire.attendance-review-table', [
            'records' => $this->records(),
            'canReviewFellowship' => $this->canReviewFellowship(),
            'canReviewCaregroup' => $this->canReviewCaregroup(),
            'canManageSessions' => $this->canManageSessions(),
            'canManageScanners' => $this->canManageScanners(),
            'canManageSchedules' => $this->canManageSchedules(),
            'contextLabel' => match ($this->context) {
                'fellowship' => 'Fellowship records',
                'caregroup' => 'Caregroup records',
                'schedule' => 'Scheduled activities',
                default => 'Activities, pending attendance, sessions, and scanners',
            },
            'academicTerms' => $this->canManageSessions() || $this->canManageSchedules()
                ? AcademicTerm::query()->orderByDesc('academic_year_start')->orderByDesc('id')->get()
                : collect(),
            'scheduleLocations' => $this->scheduleLocationOptions(),
            'fellowshipSchedules' => $this->canManageSessions() || $this->canManageSchedules()
                ? FellowshipSchedule::query()->with('academicTerm')->orderByDesc('scheduled_date')->limit(100)->get()
                : collect(),
            'scannerOptions' => $this->canManageSessions() ? $this->scannerUserOptions() : collect(),
            'employeeOptions' => $this->canManageScanners() ? $this->employeeOptions() : collect(),
            'assignmentAreas' => self::SCANNER_AREAS,
        ]);
    }

    // ---------------------------------------------------------------- data

    /**
     * @return \Illuminate\Contracts\Pagination\LengthAwarePaginator<int, object>
     */
    private function records()
    {
        $queries = [];
        $termFilter = is_numeric($this->academicTermFilter) ? (int) $this->academicTermFilter : null;
        $dateFrom = $this->filterDate($this->dateFrom);
        $dateTo = $this->filterDate($this->dateTo);

        if ($this->canManageSchedules() && ($this->context === 'all' || $this->context === 'schedule')) {
            $schedules = DB::table('fellowship_schedules as s')
                ->leftJoin('academic_terms as t', 't.id', '=', 's.academic_term_id')
                ->selectRaw("'schedule' as kind, s.id as record_id, 'schedule' as context")
                ->selectRaw("s.title as primary_label, COALESCE(t.semester, 'No term') as secondary_label")
                ->selectRaw("COALESCE(s.location, 'No location') as detail")
                ->selectRaw('s.scheduled_date as record_date')
                ->selectRaw("'scheduled' as state")
                ->selectRaw('(SELECT COUNT(*) FROM fellowship_attendances fa WHERE fa.fellowship_schedule_id = s.id AND fa.attended = 1) as flag')
                ->selectRaw('(SELECT COUNT(*) FROM fellowship_attendances fa WHERE fa.fellowship_schedule_id = s.id) as extra');

            if ($termFilter !== null) {
                $schedules->where('s.academic_term_id', $termFilter);
            }

            if ($this->locationFilter !== 'all') {
                $schedules->where('s.church', $this->locationFilter);
            }

            if ($dateFrom !== null) {
                $schedules->where('s.scheduled_date', '>=', $dateFrom);
            }

            if ($dateTo !== null) {
                $schedules->where('s.scheduled_date', '<=', $dateTo);
            }

            $queries[] = $schedules;
        }

        if (! $this->schedulesOnly && $this->canReviewFellowship() && $this->context !== 'caregroup' && $this->context !== 'schedule') {
            $fellowship = DB::table('fellowship_attendances as a')
                ->join('users as u', 'u.id', '=', 'a.user_id')
                ->leftJoin('fellowship_schedules as s', 's.id', '=', 'a.fellowship_schedule_id')
                ->whereNull('a.verified_at')
                ->selectRaw("'fellowship' as kind, a.id as record_id, 'fellowship' as context")
                ->selectRaw('u.name as primary_label, u.user_code as secondary_label')
                ->selectRaw("COALESCE(s.title, 'Fellowship activity') as detail")
                ->selectRaw('s.scheduled_date as record_date')
                ->selectRaw("'pending' as state, a.attended as flag, 0 as extra");

            if ($termFilter !== null) {
                $fellowship->where('s.academic_term_id', $termFilter);
            }

            if ($this->locationFilter !== 'all') {
                $fellowship->where('s.church', $this->locationFilter);
            }

            if ($dateFrom !== null) {
                $fellowship->where('s.scheduled_date', '>=', $dateFrom);
            }

            if ($dateTo !== null) {
                $fellowship->where('s.scheduled_date', '<=', $dateTo);
            }

            $queries[] = $fellowship;
        }

        if (! $this->schedulesOnly && $this->canReviewCaregroup() && $this->context !== 'fellowship' && $this->context !== 'schedule') {
            $caregroup = DB::table('caregroup_attendances as a')
                ->join('users as u', 'u.id', '=', 'a.user_id')
                ->whereNull('a.verified_at')
                ->selectRaw("'caregroup' as kind, a.id as record_id, 'caregroup' as context")
                ->selectRaw('u.name as primary_label, u.user_code as secondary_label')
                ->selectRaw("'Caregroup meeting' as detail")
                ->selectRaw('a.meeting_date as record_date')
                ->selectRaw("'pending' as state, a.attended as flag, 0 as extra");

            if ($termFilter !== null) {
                $caregroup->where('a.academic_term_id', $termFilter);
            }

            if ($dateFrom !== null) {
                $caregroup->where('a.meeting_date', '>=', $dateFrom);
            }

            if ($dateTo !== null) {
                $caregroup->where('a.meeting_date', '<=', $dateTo);
            }

            $queries[] = $caregroup;
        }

        if ($this->canManageSessions()) {
            $sessions = DB::table('scholarship_attendance_sessions as s')
                ->leftJoin('academic_terms as t', 't.id', '=', 's.academic_term_id')
                ->selectRaw("'session' as kind, s.id as record_id, s.context as context")
                ->selectRaw("s.title as primary_label, COALESCE(t.semester, 'No term') as secondary_label")
                ->selectRaw("'Attendance session' as detail")
                ->selectRaw('COALESCE(s.meeting_date, s.opens_at) as record_date')
                ->selectRaw('s.status as state')
                ->selectRaw('0 as flag')
                ->selectRaw('(SELECT COUNT(*) FROM scholarship_session_scanners ss WHERE ss.scholarship_attendance_session_id = s.id) as extra');

            if ($this->context !== 'all') {
                $sessions->where('s.context', $this->context);
            }

            if ($termFilter !== null) {
                $sessions->where('s.academic_term_id', $termFilter);
            }

            if ($dateFrom !== null) {
                $sessions->whereRaw('COALESCE(s.meeting_date, s.opens_at) >= ?', [$dateFrom]);
            }

            if ($dateTo !== null) {
                $sessions->whereRaw('COALESCE(s.meeting_date, s.opens_at) <= ?', [$dateTo.' 23:59:59']);
            }

            $queries[] = $sessions;
        }

        if ($this->canManageScanners() && $this->context === 'all' && $termFilter === null) {
            $scanners = DB::table('scholarship_scanner_assignments as sa')
                ->join('users as u', 'u.id', '=', 'sa.user_id')
                ->selectRaw("'scanner' as kind, sa.user_id as record_id, 'scanner' as context")
                ->selectRaw('u.name as primary_label, u.user_code as secondary_label')
                ->selectRaw("'Employee scanner' as detail")
                ->selectRaw('sa.created_at as record_date')
                ->selectRaw("'assigned' as state, 0 as flag, sa.area as extra");

            if ($dateFrom !== null) {
                $scanners->whereDate('sa.created_at', '>=', $dateFrom);
            }

            if ($dateTo !== null) {
                $scanners->whereDate('sa.created_at', '<=', $dateTo);
            }

            $queries[] = $scanners;
        }

        if ($queries === []) {
            return new LengthAwarePaginator([], 0, $this->perPage);
        }

        $union = array_shift($queries);

        foreach ($queries as $query) {
            $union = $union->unionAll($query);
        }

        $rows = DB::query()->fromSub($union, 'records');

        if (trim($this->search) !== '') {
            $needle = '%'.trim($this->search).'%';
            $rows->where(function ($query) use ($needle): void {
                $query->where('primary_label', 'like', $needle)
                    ->orWhere('secondary_label', 'like', $needle)
                    ->orWhere('detail', 'like', $needle);
            });
        }

        return $rows
            ->orderByDesc('record_date')
            ->orderByDesc('record_id')
            ->paginate($this->perPage);
    }

    // ------------------------------------------------------- attendance

    private function decide(string $kind, int $recordId, bool $approved, string $reason = ''): void
    {
        /** @var class-string<Model>|null $model */
        $model = match ($kind) {
            'fellowship' => FellowshipAttendance::class,
            'caregroup' => CaregroupAttendance::class,
            default => null,
        };

        if ($model === null) {
            return;
        }

        $this->ensureAnyPermissionAccess(
            $kind === 'fellowship' ? self::FELLOWSHIP_PERMISSIONS : self::CAREGROUP_PERMISSIONS,
        );

        $record = DB::transaction(function () use ($model, $recordId, $approved, $reason): ?Model {
            $payload = [
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ];

            if (! $approved) {
                $payload['attended'] = false;
            }

            $updated = $model::query()
                ->whereKey($recordId)
                ->whereNull('verified_at')
                ->update($payload);

            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'records' => 'This record has already been finalized.',
                ]);
            }

            $record = $model::query()->with('user')->find($recordId);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                $approved ? 'requirement_approved' : 'requirement_rejected',
                auth()->user(),
                $record,
                $approved ? [] : array_filter(['reason' => trim($reason)]),
            );

            return $record;
        });

        if ($record !== null && $record->user !== null) {
            if ($approved) {
                $termId = $kind === 'fellowship'
                    ? (int) ($record->fellowshipSchedule?->academic_term_id ?? 0)
                    : (int) ($record->academic_term_id ?? 0);
                if ($termId > 0) {
                    app(\App\Services\ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
                        (int) $record->user_id,
                        $termId,
                    );
                }
            }
            $route = $kind === 'fellowship' ? route('student.fellowships') : route('student.caregroup');
            $label = $kind === 'fellowship' ? 'Fellowship' : 'Caregroup';
            $record->user->notify(new StudentPortalNotification(
                $approved ? "{$label} Attendance Verified" : "{$label} Attendance Flagged",
                $approved
                    ? "Your {$kind} attendance record has been verified."
                    : 'Your '.strtolower($label).' attendance record was flagged for follow-up'.(trim($reason) !== '' ? ': '.trim($reason) : '.'),
                $route,
                $approved ? 'check-circle' : 'exclamation-triangle',
            ));
        }

        $this->dispatch(
            'toast',
            message: $approved ? 'Attendance record verified.' : 'Attendance record marked for follow-up.',
            type: $approved ? 'success' : 'warning',
        );
    }

    // -------------------------------------------------------- schedules

    public function updatedAcademicTermFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->validateOnly('dateFrom', ['dateFrom' => ['nullable', 'date_format:Y-m-d']]);
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->validateOnly('dateTo', ['dateTo' => ['nullable', 'date_format:Y-m-d']]);
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->academicTermFilter = '';
        $this->locationFilter = 'all';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->search = '';
        $this->resetValidation();
        $this->resetPage();
    }

    #[On('attendance-review-open-schedule')]
    public function openScheduleForm(?int $scheduleId = null): void
    {
        $this->ensurePermissionAccess(self::SCHEDULE_PERMISSION);
        $this->resetValidation();
        $this->resetScheduleForm();

        if ($scheduleId !== null) {
            $schedule = FellowshipSchedule::query()->findOrFail($scheduleId);

            $this->editingScheduleId = $schedule->id;
            $this->isEditingSchedule = true;
            $this->scheduleTitle = $schedule->title;
            $this->scheduleDate = $schedule->scheduled_date?->format('Y-m-d') ?? '';
            $this->scheduleStartTime = $schedule->start_time?->format('H:i') ?? '';
            $this->scheduleEndTime = $schedule->end_time?->format('H:i') ?? '';
            $this->scheduleLocation = $schedule->location ?? '';
            $this->scheduleChurch = $schedule->church ?? '';
            $this->repeatWeeklyUntilSemesterEnd = false;
        }

        $this->showScheduleModal = true;
    }

    public function closeScheduleForm(): void
    {
        $this->showScheduleModal = false;
        $this->resetValidation();
        $this->resetScheduleForm();
    }

    public function saveSchedule(): void
    {
        $this->ensurePermissionAccess(self::SCHEDULE_PERMISSION);

        $validated = $this->validate([
            'scheduleTitle' => ['required', 'string', 'max:255'],
            'scheduleDate' => ['required', 'date'],
            'scheduleStartTime' => ['required', 'date_format:H:i'],
            'scheduleEndTime' => ['required', 'date_format:H:i', 'after:scheduleStartTime'],
            'scheduleChurch' => ['nullable', 'string', 'max:100'],
            'scheduleLocation' => ['required', 'string', 'max:255'],
        ]);

        $activeTermId = AcademicTerm::activeId();

        if ($activeTermId === null && $this->editingScheduleId === null) {
            $this->addError('scheduleDate', 'Set an active academic term before creating a schedule.');

            return;
        }

        $schedule = $this->editingScheduleId !== null
            ? FellowshipSchedule::query()->findOrFail($this->editingScheduleId)
            : new FellowshipSchedule;

        $title = trim($validated['scheduleTitle']);
        $location = trim($validated['scheduleLocation']);
        $church = filled($validated['scheduleChurch'] ?? null) ? trim((string) $validated['scheduleChurch']) : null;

        if ($this->editingScheduleId === null && $this->repeatWeeklyUntilSemesterEnd) {
            $term = AcademicTerm::query()->find($activeTermId);
            $startDate = Carbon::parse($validated['scheduleDate'])->startOfDay();
            $endDate = $term?->ends_on !== null
                ? Carbon::parse($term->ends_on)->startOfDay()
                : $startDate->copy()->addWeeks(16);

            if ($endDate->lt($startDate)) {
                $endDate = $startDate->copy();
            }

            $created = 0;
            DB::transaction(function () use ($startDate, $endDate, $validated, $title, $location, $church, $activeTermId, &$created): void {
                $cursor = $startDate->copy();
                while ($cursor->lte($endDate) && $created < 30) {
                    $dateString = $cursor->toDateString();
                    FellowshipSchedule::query()->create([
                        'academic_term_id' => $activeTermId,
                        'title' => $title,
                        'scheduled_date' => $dateString,
                        'start_time' => $dateString.' '.$validated['scheduleStartTime'].':00',
                        'end_time' => $dateString.' '.$validated['scheduleEndTime'].':00',
                        'location' => $location,
                        'church' => $church,
                    ]);
                    $created++;
                    $cursor->addWeek();
                }
            });

            $this->closeScheduleForm();
            $this->resetPage();
            $this->dispatch('toast', message: "{$created} weekly schedule(s) created through {$endDate->format('M d, Y')}.", type: 'success');

            return;
        }

        $schedule->fill([
            'title' => $title,
            'scheduled_date' => $validated['scheduleDate'],
            'start_time' => $validated['scheduleDate'].' '.$validated['scheduleStartTime'].':00',
            'end_time' => $validated['scheduleDate'].' '.$validated['scheduleEndTime'].':00',
            'location' => $location,
            'church' => $church,
        ]);

        if ($this->editingScheduleId === null) {
            $schedule->academic_term_id = $activeTermId;
        }

        $schedule->save();

        $this->closeScheduleForm();
        $this->resetPage();
        $this->dispatch('toast', message: 'Fellowship activity saved.', type: 'success');
    }

    public function confirmDeleteSchedule(int $scheduleId): void
    {
        $this->ensurePermissionAccess(self::SCHEDULE_PERMISSION);
        $this->resetValidation();
        $this->pendingDeleteScheduleId = $scheduleId;
        $this->showDeleteScheduleModal = true;
    }

    public function cancelDeleteSchedule(): void
    {
        $this->showDeleteScheduleModal = false;
        $this->pendingDeleteScheduleId = null;
        $this->resetValidation();
    }

    public function proceedDeleteSchedule(): void
    {
        $this->ensurePermissionAccess(self::SCHEDULE_PERMISSION);

        if ($this->pendingDeleteScheduleId !== null) {
            $schedule = FellowshipSchedule::query()->findOrFail($this->pendingDeleteScheduleId);

            if ($schedule->caregroups()->exists()) {
                $this->addError('deleteSchedule', 'Remove this fellowship’s caregroups before deleting the schedule.');

                return;
            }

            $schedule->attendances()->delete();
            $schedule->delete();
        }

        $this->cancelDeleteSchedule();
        $this->resetPage();
        $this->dispatch('toast', message: 'Fellowship activity deleted.', type: 'success');
    }

    public function openScheduleDetails(int $scheduleId): void
    {
        $this->ensurePermissionAccess(self::SCHEDULE_PERMISSION);
        FellowshipSchedule::query()->findOrFail($scheduleId);

        $this->dispatch('fellowship-schedule-details-requested', scheduleId: $scheduleId);
    }

    public function openScheduleAttendance(int $scheduleId): void
    {
        $this->ensurePermissionAccess(self::SCHEDULE_PERMISSION);
        FellowshipSchedule::query()->findOrFail($scheduleId);

        $this->attendanceScheduleId = $scheduleId;

        $attendances = FellowshipAttendance::query()
            ->where('fellowship_schedule_id', $scheduleId)
            ->get()
            ->keyBy('user_id');

        $students = User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->orderBy('name')
            ->get(['id', 'name', 'user_code']);

        $this->scheduleAttendanceRecords = $students->map(function (User $student) use ($attendances): array {
            $attendance = $attendances->get($student->id);

            return [
                'id' => $attendance?->id,
                'user_id' => $student->id,
                'student_name' => $student->name,
                'student_code' => $student->user_code,
                'attended' => (bool) ($attendance?->attended ?? false),
                'verified_by' => $attendance?->verified_by,
            ];
        })->all();

        $this->showScheduleAttendanceModal = true;
    }

    public function closeScheduleAttendance(): void
    {
        $this->showScheduleAttendanceModal = false;
        $this->attendanceScheduleId = null;
        $this->scheduleAttendanceRecords = [];
    }

    public function toggleScheduleAttendance(int $userId): void
    {
        $this->ensurePermissionAccess(self::SCHEDULE_PERMISSION);

        if ($this->attendanceScheduleId === null) {
            return;
        }

        FellowshipSchedule::query()->findOrFail($this->attendanceScheduleId);

        $isStudent = User::query()
            ->visibleTo(auth()->user())
            ->whereKey($userId)
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->exists();

        if (! $isStudent) {
            throw ValidationException::withMessages([
                'scheduleAttendance' => 'Attendance can only be recorded for student accounts.',
            ]);
        }

        $attendance = FellowshipAttendance::query()->firstOrNew([
            'user_id' => $userId,
            'fellowship_schedule_id' => $this->attendanceScheduleId,
        ]);

        $attendance->attended = ! $attendance->attended;
        if ($attendance->attended) {
            $attendance->verified_by = auth()->id();
            $attendance->verified_at = now();
        } else {
            $attendance->verified_by = null;
            $attendance->verified_at = null;
        }
        $attendance->save();

        foreach ($this->scheduleAttendanceRecords as $index => $record) {
            if ($record['user_id'] === $userId) {
                $this->scheduleAttendanceRecords[$index]['id'] = $attendance->id;
                $this->scheduleAttendanceRecords[$index]['attended'] = (bool) $attendance->attended;
                $this->scheduleAttendanceRecords[$index]['verified_by'] = $attendance->verified_by;
                break;
            }
        }
    }

    public function verifyScheduleAttendance(int $attendanceId): void
    {
        $this->ensurePermissionAccess(self::SCHEDULE_PERMISSION);

        $attendance = FellowshipAttendance::query()->findOrFail($attendanceId);

        if ($attendance->verified_by !== null) {
            return;
        }

        $attendance->update([
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        $scheduleTermId = (int) ($attendance->fellowshipSchedule?->academic_term_id ?? 0);
        if ($scheduleTermId > 0) {
            app(\App\Services\ScholarshipAutomationService::class)->tryAutoApprovePendingUpdatingFor(
                (int) $attendance->user_id,
                $scheduleTermId,
            );
        }

        foreach ($this->scheduleAttendanceRecords as $index => $record) {
            if ($record['id'] === $attendanceId) {
                $this->scheduleAttendanceRecords[$index]['verified_by'] = auth()->id();
                break;
            }
        }
    }

    // --------------------------------------------------------- sessions

    #[On('attendance-review-open-session')]
    public function openSessionModal(): void
    {
        $this->ensurePermissionAccess(self::SESSION_PERMISSION);
        $this->resetSessionForm();
        $this->showSessionModal = true;
    }

    public function closeSessionModal(): void
    {
        $this->showSessionModal = false;
        $this->resetValidation();
        $this->resetSessionForm();
    }

    public function updatedSessionContext(): void
    {
        if ($this->sessionContext === 'caregroup') {
            $this->fellowshipScheduleId = '';
        }
    }

    public function saveSession(ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensurePermissionAccess(self::SESSION_PERMISSION);

        $validated = $this->validate([
            'sessionContext' => ['required', Rule::in(['caregroup', 'fellowship'])],
            'academicTermId' => ['required', Rule::exists('academic_terms', 'id')],
            'fellowshipScheduleId' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->sessionContext === 'fellowship'),
                Rule::exists('fellowship_schedules', 'id'),
            ],
            'sessionTitle' => ['required', 'string', 'max:255'],
            'meetingDate' => ['required', 'date'],
            'opensAt' => ['required', 'date'],
            'closesAt' => ['required', 'date', 'after:opensAt'],
        ]);

        try {
            $attendanceService->createSession([
                'academic_term_id' => (int) $validated['academicTermId'],
                'context' => (string) $validated['sessionContext'],
                'fellowship_schedule_id' => filled($validated['fellowshipScheduleId'] ?? null)
                    ? (int) $validated['fellowshipScheduleId']
                    : null,
                'title' => trim((string) $validated['sessionTitle']),
                'meeting_date' => $validated['meetingDate'],
                'opens_at' => $validated['opensAt'],
                'closes_at' => $validated['closesAt'],
            ], auth()->user());
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->closeSessionModal();
        $this->resetPage();
        $this->dispatch('toast', message: 'Attendance session created.', type: 'success');
    }

    public function openSessionScannerModal(int $sessionId): void
    {
        $this->ensurePermissionAccess(self::SESSION_PERMISSION);
        ScholarshipAttendanceSession::query()->findOrFail($sessionId);
        $this->selectedSessionId = $sessionId;
        $this->resetValidation();
        $this->scannerId = '';
        $this->showSessionScannerModal = true;
    }

    public function closeSessionScannerModal(): void
    {
        $this->showSessionScannerModal = false;
        $this->resetValidation();
        $this->selectedSessionId = null;
        $this->scannerId = '';
    }

    public function assignSessionScanner(ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensurePermissionAccess(self::SESSION_PERMISSION);

        $validated = $this->validate([
            'selectedSessionId' => ['required', Rule::exists('scholarship_attendance_sessions', 'id')],
            'scannerId' => ['required', Rule::exists('users', 'id')],
        ]);

        try {
            $attendanceService->assignScanner(
                ScholarshipAttendanceSession::query()->findOrFail((int) $validated['selectedSessionId']),
                User::query()->findOrFail((int) $validated['scannerId']),
                auth()->user(),
            );
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->closeSessionScannerModal();
        $this->dispatch('toast', message: 'Scanner assigned to the session.', type: 'success');
    }

    public function closeAttendanceSession(int $sessionId, ScholarshipAttendanceService $attendanceService): void
    {
        $this->ensurePermissionAccess(self::SESSION_PERMISSION);
        $attendanceService->closeSession(
            ScholarshipAttendanceSession::query()->findOrFail($sessionId),
            auth()->user(),
        );

        $this->dispatch('toast', message: 'Attendance session closed.', type: 'success');
    }

    // --------------------------------------------------------- scanners

    #[On('attendance-review-open-scanner')]
    public function openAssignScannerModal(): void
    {
        $this->ensurePermissionAccess(self::SCANNER_PERMISSION);
        $this->resetValidation();
        $this->scannerUserId = '';
        $this->showAssignScannerModal = true;
    }

    public function closeAssignScannerModal(): void
    {
        $this->showAssignScannerModal = false;
        $this->resetValidation();
        $this->scannerUserId = '';
    }

    public function assignScannerEmployee(): void
    {
        $this->ensurePermissionAccess(self::SCANNER_PERMISSION);

        $validated = $this->validate([
            'scannerUserId' => ['required', Rule::exists('users', 'id')],
            'assignmentArea' => ['required', Rule::in(array_keys(self::SCANNER_AREAS))],
        ]);

        $assignmentArea = (string) $validated['assignmentArea'];

        DB::transaction(function () use ($validated, $assignmentArea): void {
            $employee = User::query()
                ->visibleTo(auth()->user())
                ->whereKey((int) $validated['scannerUserId'])
                ->where('status', 'active')
                ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'employee'))
                ->lockForUpdate()
                ->first();

            if ($employee === null) {
                throw ValidationException::withMessages([
                    'scannerUserId' => 'Only active employee accounts can be assigned as scanners.',
                ]);
            }

            $assignmentExists = ScholarshipScannerAssignment::query()
                ->where('user_id', $employee->id)
                ->where('area', $assignmentArea)
                ->lockForUpdate()
                ->exists();

            if ($assignmentExists) {
                throw ValidationException::withMessages([
                    'scannerUserId' => 'This employee is already assigned to that scanning area.',
                ]);
            }

            $employee->load('permissions');
            $alreadyHasTerminalAccess = $employee->hasDirectPermission('attendance.terminal.use');
            $capabilityOwnedByAssignment = ! $alreadyHasTerminalAccess
                || ScholarshipScannerAssignment::query()
                    ->where('user_id', $employee->id)
                    ->where('permission_granted_by_assignment', true)
                    ->exists();

            ScholarshipScannerAssignment::query()->create([
                'user_id' => $employee->id,
                'area' => $assignmentArea,
                'assigned_by' => auth()->id(),
                'permission_granted_by_assignment' => $capabilityOwnedByAssignment,
            ]);

            if (! $alreadyHasTerminalAccess) {
                $employee->givePermissionTo('attendance.terminal.use');
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scanner_assigned',
                auth()->user(),
                $employee,
                ['area' => $assignmentArea],
            );
        });

        $this->closeAssignScannerModal();
        $this->resetPage();
        $this->dispatch('toast', message: 'Scanner assignment added.', type: 'success');
    }

    public function confirmRevokeScanner(int $userId, string $area): void
    {
        $this->ensurePermissionAccess(self::SCANNER_PERMISSION);

        if (! in_array($area, array_keys(self::SCANNER_AREAS), true)) {
            return;
        }

        $this->pendingRevokeUserId = $userId;
        $this->pendingRevokeArea = $area;
        $this->showRevokeModal = true;
    }

    public function cancelRevokeScanner(): void
    {
        $this->showRevokeModal = false;
        $this->pendingRevokeUserId = null;
        $this->pendingRevokeArea = '';
    }

    public function proceedRevokeScanner(): void
    {
        $this->ensurePermissionAccess(self::SCANNER_PERMISSION);

        if ($this->pendingRevokeUserId === null || $this->pendingRevokeArea === '') {
            $this->cancelRevokeScanner();

            return;
        }

        try {
            $this->revokeScanner($this->pendingRevokeUserId, $this->pendingRevokeArea);
        } catch (ValidationException $exception) {
            $this->cancelRevokeScanner();
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->cancelRevokeScanner();
        $this->dispatch('toast', message: 'Scanner assignment revoked.', type: 'success');
    }

    private function revokeScanner(int $userId, string $area): void
    {
        DB::transaction(function () use ($userId, $area): void {
            $employee = User::query()
                ->visibleTo(auth()->user())
                ->whereKey($userId)
                ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'employee'))
                ->lockForUpdate()
                ->firstOrFail();

            $assignment = ScholarshipScannerAssignment::query()
                ->where('user_id', $employee->id)
                ->where('area', $area)
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                throw ValidationException::withMessages([
                    'records' => 'Scanner assignment not found.',
                ]);
            }

            $permissionOwnedByAssignment = $assignment->permission_granted_by_assignment;
            $assignment->delete();

            $remainingAssignments = ScholarshipScannerAssignment::query()
                ->where('user_id', $employee->id)
                ->lockForUpdate()
                ->get();

            $employee->load('permissions');

            if ($remainingAssignments->isNotEmpty()) {
                if (! $employee->hasDirectPermission('attendance.terminal.use')) {
                    $employee->givePermissionTo('attendance.terminal.use');
                }
            } elseif ($permissionOwnedByAssignment) {
                $employee->revokePermissionTo('attendance.terminal.use');
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scanner_revoked',
                auth()->user(),
                $employee,
                ['area' => $area],
            );
        });
    }

    // ----------------------------------------------------------- helpers

    /**
     * @return Collection<int, User>
     */
    private function scannerUserOptions(): Collection
    {
        return User::query()
            ->select(['id', 'name', 'user_code'])
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->whereIn('name', [
                'cell_group_leader',
                'pastor',
                'employee',
            ]))
            ->orderBy('name')
            ->get()
            ->filter(fn (User $user): bool => in_array($user->primaryRoleName(), [
                'cell_group_leader',
                'pastor',
                'employee',
            ], true))
            ->values();
    }

    /**
     * @return Collection<int, User>
     */
    private function employeeOptions(): Collection
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->select(['id', 'name', 'user_code'])
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'employee'))
            ->orderBy('name')
            ->limit(200)
            ->get();
    }

    private function resetSessionForm(): void
    {
        $this->sessionContext = 'fellowship';
        $this->academicTermId = (string) (AcademicTerm::activeId() ?? '');
        $this->fellowshipScheduleId = '';
        $this->sessionTitle = '';
        $this->meetingDate = '';
        $this->opensAt = '';
        $this->closesAt = '';
    }

    private function resetScannerForms(): void
    {
        $this->selectedSessionId = null;
        $this->scannerId = '';
        $this->scannerUserId = '';
        $this->assignmentArea = 'SA';
        $this->pendingRevokeUserId = null;
        $this->pendingRevokeArea = '';
    }

    private function resetScheduleForm(): void
    {
        $this->editingScheduleId = null;
        $this->isEditingSchedule = false;
        $this->scheduleTitle = '';
        $this->scheduleDate = '';
        $this->scheduleStartTime = '';
        $this->scheduleEndTime = '';
        $this->scheduleLocation = '';
    }

    private function filterDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if ($date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value) {
            return null;
        }

        return $value;
    }

    private function canUseContext(string $context): bool
    {
        return match ($context) {
            'fellowship' => $this->canReviewFellowship() || $this->canManageSessions(),
            'caregroup' => $this->canReviewCaregroup() || $this->canManageSessions(),
            'schedule' => $this->canManageSchedules(),
            default => true,
        };
    }

    private function canReviewFellowship(): bool
    {
        return Gate::forUser(auth()->user())->any(self::FELLOWSHIP_PERMISSIONS);
    }

    private function canReviewCaregroup(): bool
    {
        return Gate::forUser(auth()->user())->any(self::CAREGROUP_PERMISSIONS);
    }

    private function canManageSessions(): bool
    {
        return Gate::forUser(auth()->user())->allows(self::SESSION_PERMISSION);
    }

    private function canManageSchedules(): bool
    {
        return Gate::forUser(auth()->user())->allows(self::SCHEDULE_PERMISSION);
    }

    private function canManageScanners(): bool
    {
        return Gate::forUser(auth()->user())->allows(self::SCANNER_PERMISSION);
    }

    /**
     * @return array<int, string>
     */
    private function scheduleLocationOptions(): array
    {
        $scheduleChurches = FellowshipSchedule::query()
            ->whereNotNull('church')
            ->where('church', '!=', '')
            ->distinct()
            ->pluck('church');

        $userChurches = User::query()
            ->whereNotNull('church')
            ->where('church', '!=', '')
            ->distinct()
            ->pluck('church');

        return $scheduleChurches
            ->merge($userChurches)
            ->map(static fn (mixed $v): string => trim((string) $v))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
