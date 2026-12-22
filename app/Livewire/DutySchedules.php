<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HasBulkSelection;
use App\Models\AcademicTerm;
use App\Models\EmployeeDutySchedule;
use App\Models\GratisHour;
use App\Models\ScholarshipRuleSet;
use App\Models\StudentDutyBatch;
use App\Models\User;
use App\Notifications\StudentPortalNotification;
use App\Services\DutyScheduleService;
use App\Services\ScholarshipBulkApprovalDispatcher;
use App\Services\SecurityAuditService;
use App\Services\StudentDutyAssignmentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Gratis Duty')]
class DutySchedules extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use HasBulkSelection;
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'all';

    public string $filterTermId = '';

    public int $perPage = 15;

    public bool $showModal = false;

    public bool $showDetailsModal = false;

    public bool $showScholarDrawer = false;

    public bool $showTrackModal = false;

    public ?int $selectedScholarId = null;

    public ?int $trackStudentId = null;

    public string $trackDutyType = 'regular_duty';

    public string $trackBatchId = '';

    public string $trackPaperReference = '';

    public string $trackStartsOn = '';

    public string $trackEndsOn = '';

    public string $trackNotes = '';

    public string $employeeId = '';

    public string $studentId = '';

    public string $academicTermId = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public string $notes = '';

    public ?int $editingScheduleId = null;

    public ?int $viewingScheduleId = null;

    public function mount(): void
    {
        abort_unless($this->canUseDutySchedules(), 403);
        $this->filterTermId = (string) (AcademicTerm::activeId()
            ?? AcademicTerm::query()->orderByDesc('academic_year_start')->orderByDesc('id')->value('id')
            ?? '');
        $this->resetScheduleForm();

        if (request()->query('panel') === 'advance-duty') {
            $this->statusFilter = 'needs_action';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->resetBulkSelectionAfterFilterChange();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
        $this->resetBulkSelectionAfterFilterChange();
    }

    public function updatedFilterTermId(): void
    {
        $this->resetPage();
        $this->resetBulkSelectionAfterFilterChange();
        $this->closeScholarDrawer();
    }

    public function updatedSelectPage(bool $selected): void
    {
        $pageIds = $this->scholarIdsForCurrentPage();

        if (! $selected || $pageIds === []) {
            $this->selectPage = false;
            $this->selectedItemIds = [];

            return;
        }

        $this->applySelectPageForIds(true, $pageIds);
    }

    public function updatedSelectedItemIds(): void
    {
        $this->syncSelectPageForIds($this->scholarIdsForCurrentPage());
    }

    public function updatedAcademicTermId(): void
    {
        $this->studentId = '';

        if ($this->canSelectEmployee()) {
            $this->employeeId = '';
        }
    }

    public function updatedStudentId(): void
    {
        if ($this->canSelectEmployee()) {
            $this->employeeId = '';
        }
    }

    public function updatedTrackDutyType(): void
    {
        $this->trackBatchId = '';
        $this->trackPaperReference = '';
        $this->trackStartsOn = '';
        $this->trackEndsOn = '';
    }

    public function render(): View
    {
        abort_unless($this->canUseDutySchedules(), 403);

        $actor = auth()->user();
        $isStaff = $this->canManageAssignments();
        $isDepartmentManager = $this->canManageDepartmentSchedules();
        $canSelectEmployee = $isStaff || $isDepartmentManager;
        $termId = $this->resolvedFilterTermId();
        $requiredHours = (int) (ScholarshipRuleSet::current()?->gratis_required_hours ?? 60);
        $canReviewAdvanceDuty = $actor?->hasEffectivePermission('duty.advance.approve') ?? false;
        $canVerifyGratisHours = ($actor?->hasEffectivePermission('gratis.hours.verify') ?? false)
            || ($actor?->hasEffectivePermission('gratis.hours.manage') ?? false);

        $scholars = $this->scholarTableQuery($termId)->paginate($this->perPage);
        $selectableScholarIds = ($canReviewAdvanceDuty || $canVerifyGratisHours)
            ? $this->scholarIdsForCurrentPage($scholars->getCollection())
            : [];
        $needsActionCount = $this->needsActionCount($termId);
        $scheduledCount = $this->scheduledScholarCount($termId);

        return view('livewire.duty-schedules', [
            'scholars' => $scholars,
            'dutyStats' => [
                'total' => $scholars->total(),
                'scheduled' => $scheduledCount,
                'needs_action' => $needsActionCount,
            ],
            'selectedScholar' => $this->selectedScholarId === null
                ? null
                : $this->scholarTableQuery($termId)->whereKey($this->selectedScholarId)->first(),
            'viewingSchedule' => $this->viewingScheduleId === null
                ? null
                : $this->scheduleQuery()->find($this->viewingScheduleId),
            'academicTerms' => AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByDesc('id')
                ->get(),
            'batches' => $termId === null
                ? collect()
                : StudentDutyBatch::query()->where('academic_term_id', $termId)->orderBy('batch_number')->get(),
            'students' => $this->studentOptions(),
            'employees' => $canSelectEmployee ? $this->employeeOptions() : collect(),
            'requiredHours' => $requiredHours,
            'needsActionCount' => $this->needsActionCount($termId),
            'isStaff' => $isStaff,
            'isDepartmentManager' => $isDepartmentManager,
            'canSelectEmployee' => $canSelectEmployee,
            'canEditSchedules' => $isStaff || $isDepartmentManager,
            'canManageTrack' => $isStaff || $isDepartmentManager,
            'canReviewAdvanceDuty' => $canReviewAdvanceDuty,
            'canVerifyGratisHours' => $canVerifyGratisHours,
            'selectableScholarIds' => $selectableScholarIds,
            'selectableScholarIdLookup' => array_fill_keys($selectableScholarIds, true),
            'currentDepartmentId' => (string) ($actor?->department_id ?? ''),
        ]);
    }

    public function openScholarDrawer(int $scholarId): void
    {
        abort_unless($this->canUseDutySchedules(), 403);

        $this->scholarTableQuery($this->resolvedFilterTermId())->findOrFail($scholarId);
        $this->selectedScholarId = $scholarId;
        $this->showScholarDrawer = true;
    }

    public function closeScholarDrawer(): void
    {
        $this->showScholarDrawer = false;
        $this->selectedScholarId = null;
    }

    public function openCreateModal(): void
    {
        abort_unless($this->canUseDutySchedules(), 403);
        $this->resetScheduleForm();

        if (! $this->canSelectEmployee()) {
            $this->employeeId = (string) auth()->id();
        }

        $this->showOnlyModal('showModal');
    }

    public function openCreateShiftForStudent(int $studentId): void
    {
        abort_unless($this->canUseDutySchedules(), 403);
        $this->resetScheduleForm();

        if ($this->resolvedFilterTermId() !== null) {
            $this->academicTermId = (string) $this->resolvedFilterTermId();
        }

        $this->studentId = (string) $studentId;

        if (! $this->canSelectEmployee()) {
            $this->employeeId = (string) auth()->id();
        }

        $this->showOnlyModal('showModal');
    }

    public function openViewModal(int $scheduleId): void
    {
        abort_unless($this->canUseDutySchedules(), 403);

        $this->scheduleQuery()->findOrFail($scheduleId);
        $this->viewingScheduleId = $scheduleId;
        $this->showOnlyModal('showDetailsModal');
    }

    public function closeDetailsModal(): void
    {
        $this->showDetailsModal = false;
        $this->viewingScheduleId = null;
    }

    public function openEditModal(int $scheduleId): void
    {
        abort_unless($this->canEditSchedules(), 403);

        $schedule = $this->scheduleQuery()->findOrFail($scheduleId);
        abort_unless($schedule->status === 'scheduled', 404);

        $this->resetScheduleForm();
        $this->editingScheduleId = $schedule->id;
        $this->employeeId = (string) $schedule->employee_id;
        $this->studentId = (string) $schedule->student_id;
        $this->academicTermId = (string) $schedule->academic_term_id;
        $this->startsAt = $schedule->starts_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d\\TH:i') ?? '';
        $this->endsAt = $schedule->ends_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d\\TH:i') ?? '';
        $this->notes = (string) ($schedule->notes ?? '');
        $this->showOnlyModal('showModal');
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
        $this->resetScheduleForm();
    }

    public function save(): void
    {
        abort_unless($this->canUseDutySchedules(), 403);

        $validated = $this->validate([
            'employeeId' => ['required', Rule::exists('users', 'id')],
            'studentId' => ['required', Rule::exists('users', 'id')],
            'academicTermId' => ['required', Rule::exists('academic_terms', 'id')],
            'startsAt' => ['required', 'date'],
            'endsAt' => ['required', 'date', 'after:startsAt'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $employee = User::query()->findOrFail((int) $validated['employeeId']);
        $student = User::query()->findOrFail((int) $validated['studentId']);
        $attributes = [
            'academic_term_id' => (int) $validated['academicTermId'],
            'starts_at' => $validated['startsAt'],
            'ends_at' => $validated['endsAt'],
            'notes' => filled($validated['notes']) ? trim((string) $validated['notes']) : null,
        ];

        if ($this->editingScheduleId !== null) {
            abort_unless($this->canEditSchedules(), 403);

            app(DutyScheduleService::class)->update(
                $this->scheduleQuery()->findOrFail($this->editingScheduleId),
                $employee,
                $student,
                $attributes,
                auth()->user(),
            );
        } else {
            app(DutyScheduleService::class)->create($employee, $student, $attributes, auth()->user());
        }

        $wasEditing = $this->editingScheduleId !== null;
        $this->closeModal();
        $this->resetPage();
        $this->dispatch('toast', message: $wasEditing ? 'Duty schedule updated.' : 'Duty schedule created.', type: 'success');
    }

    public bool $showConfirmDutyActionModal = false;

    public string $pendingDutyActionType = '';

    public ?int $pendingDutyActionId = null;

    public string $rejectAdvanceReason = '';

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->resetPage();
        $this->resetBulkSelectionAfterFilterChange();
    }

    public function confirmCancelSchedule(int $scheduleId): void
    {
        abort_unless($this->canEditSchedules(), 403);
        $this->pendingDutyActionType = 'cancel_shift';
        $this->pendingDutyActionId = $scheduleId;
        $this->showConfirmDutyActionModal = true;
    }

    public function confirmRejectAdvanceDuty(int $gratisHourId): void
    {
        abort_unless(auth()->user()?->hasEffectivePermission('duty.advance.approve') ?? false, 403);
        $this->pendingDutyActionType = 'reject_advance';
        $this->pendingDutyActionId = $gratisHourId;
        $this->rejectAdvanceReason = '';
        $this->resetValidation('rejectAdvanceReason');
        $this->showConfirmDutyActionModal = true;
    }

    public function cancelPendingDutyAction(): void
    {
        $this->showConfirmDutyActionModal = false;
        $this->pendingDutyActionType = '';
        $this->pendingDutyActionId = null;
        $this->rejectAdvanceReason = '';
        $this->resetValidation('rejectAdvanceReason');
    }

    public function proceedPendingDutyAction(): void
    {
        if ($this->pendingDutyActionId !== null) {
            if ($this->pendingDutyActionType === 'cancel_shift') {
                $this->cancelSchedule($this->pendingDutyActionId);
            } elseif ($this->pendingDutyActionType === 'reject_advance') {
                $this->validate([
                    'rejectAdvanceReason' => ['required', 'string', 'min:3', 'max:500'],
                ]);
                $this->rejectAdvanceDuty($this->pendingDutyActionId, $this->rejectAdvanceReason);
            }
        }

        $this->cancelPendingDutyAction();
    }

    public function cancelSchedule(int $scheduleId): void
    {
        abort_unless($this->canUseDutySchedules(), 403);

        $schedule = $this->scheduleQuery()->findOrFail($scheduleId);
        app(DutyScheduleService::class)->cancel($schedule, auth()->user());

        $this->dispatch('toast', message: 'Duty schedule cancelled.', type: 'success');
    }

    public function approveAdvanceDuty(int $gratisHourId): void
    {
        abort_unless(auth()->user()?->hasEffectivePermission('duty.advance.approve') ?? false, 403);

        $entry = DB::transaction(function () use ($gratisHourId): GratisHour {
            $entry = GratisHour::query()
                ->with('user')
                ->where('duty_type', 'advance_duty')
                ->whereNull('verified_at')
                ->lockForUpdate()
                ->findOrFail($gratisHourId);

            $entry->update([
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'advance_duty_approved',
                auth()->user(),
                $entry,
                ['user_id' => $entry->user_id, 'hours' => (float) $entry->hours],
            );

            return $entry;
        });

        $entry->user?->notify(new StudentPortalNotification(
            'Advance Duty Approved',
            'Your advance duty request ('.number_format((float) $entry->hours, 1).' hrs) has been approved.',
            route('student.gratis-hours'),
            'check-circle',
        ));

        $this->dispatch('toast', message: 'Advance duty approved.', type: 'success');
    }

    public function rejectAdvanceDuty(int $gratisHourId, string $reason = ''): void
    {
        abort_unless(auth()->user()?->hasEffectivePermission('duty.advance.approve') ?? false, 403);

        $reason = trim($reason) !== '' ? trim($reason) : 'Rejected by Scholarship Office.';

        $student = DB::transaction(function () use ($gratisHourId, $reason): ?User {
            $entry = GratisHour::query()
                ->with('user')
                ->where('duty_type', 'advance_duty')
                ->whereNull('verified_at')
                ->lockForUpdate()
                ->findOrFail($gratisHourId);

            $student = $entry->user;

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'advance_duty_rejected',
                auth()->user(),
                $entry,
                [
                    'user_id' => $entry->user_id,
                    'duty_date' => $entry->duty_date?->toDateString(),
                    'hours' => (float) $entry->hours,
                    'reason' => $reason,
                ],
            );

            $entry->delete();

            return $student;
        });

        $student?->notify(new StudentPortalNotification(
            'Advance Duty Rejected',
            "Your advance duty request was rejected: {$reason}",
            route('student.gratis-hours'),
            'exclamation-triangle',
        ));

        $this->dispatch('toast', message: 'Advance duty request rejected.', type: 'warning');
    }

    public function verifyGratisHour(int $gratisHourId): void
    {
        $actor = auth()->user();
        abort_unless(
            ($actor?->hasEffectivePermission('gratis.hours.verify') ?? false)
            || ($actor?->hasEffectivePermission('gratis.hours.manage') ?? false),
            403
        );

        $entry = DB::transaction(function () use ($gratisHourId): GratisHour {
            $entry = GratisHour::query()
                ->with('user')
                ->whereNull('verified_at')
                ->lockForUpdate()
                ->findOrFail($gratisHourId);

            $entry->update([
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'gratis_hours_verified',
                auth()->user(),
                $entry,
                ['user_id' => $entry->user_id, 'hours' => (float) $entry->hours],
            );

            return $entry;
        });

        $entry->user?->notify(new StudentPortalNotification(
            'Gratis Hours Verified',
            number_format((float) $entry->hours, 1).' gratis hour(s) have been verified.',
            route('student.gratis-hours'),
            'check-circle',
        ));

        $this->dispatch('toast', message: 'Gratis hours verified.', type: 'success');
    }

    public function bulkVerifySelected(): void
    {
        $actor = auth()->user();
        $canAdvance = $actor?->hasEffectivePermission('duty.advance.approve') ?? false;
        $canGratis = ($actor?->hasEffectivePermission('gratis.hours.verify') ?? false)
            || ($actor?->hasEffectivePermission('gratis.hours.manage') ?? false);
        abort_unless($canAdvance || $canGratis, 403);

        $scholarIds = collect($this->selectedItemIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($scholarIds === []) {
            $this->addError('bulk', 'Select at least one scholar with pending duty entries.');

            return;
        }

        $scholarIds = $this->scholarTableQuery($this->resolvedFilterTermId())
            ->whereKey($scholarIds)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($scholarIds === []) {
            $this->addError('bulk', 'The selected scholars are not available in the current duty scope.');

            return;
        }

        $ids = $this->pendingGratisQuery()
            ->whereIn('user_id', $scholarIds)
            ->reorder('id')
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $this->clearBulkSelection();

        if ($ids === []) {
            $this->addError('bulk', 'No pending duty entries belong to the selected scholars.');

            return;
        }

        $this->verifyPendingGratisEntries($ids, $actor, $canAdvance, $canGratis);
    }

    public function prepareApproveAllReady(): void
    {
        $actor = auth()->user();
        abort_unless(
            ($actor?->hasEffectivePermission('duty.advance.approve') ?? false)
            || ($actor?->hasEffectivePermission('gratis.hours.verify') ?? false)
            || ($actor?->hasEffectivePermission('gratis.hours.manage') ?? false),
            403
        );

        $count = $this->pendingGratisQuery()->count();

        if ($count === 0) {
            $this->addError('bulk', 'No pending gratis or advance duty entries match the current filters.');

            return;
        }

        $this->resetValidation('bulk');
        $this->openApproveAllReadyModal($count);
    }

    public function approveAllReady(): void
    {
        $actor = auth()->user();
        $canAdvance = $actor?->hasEffectivePermission('duty.advance.approve') ?? false;
        $canGratis = ($actor?->hasEffectivePermission('gratis.hours.verify') ?? false)
            || ($actor?->hasEffectivePermission('gratis.hours.manage') ?? false);
        abort_unless($canAdvance || $canGratis, 403);

        $ids = [];
        $this->pendingGratisQuery()
            ->reorder('id')
            ->chunkById(200, function ($items) use (&$ids): void {
                foreach ($items as $item) {
                    $ids[] = (int) $item->id;
                }
            }, 'id');

        $this->cancelApproveAllReady();
        $this->clearBulkSelection();

        if ($ids === []) {
            $this->addError('bulk', 'No pending gratis or advance duty entries match the current filters.');

            return;
        }

        $this->verifyPendingGratisEntries($ids, $actor, $canAdvance, $canGratis);
    }

    /**
     * @param  array<int, int>  $ids
     */
    private function verifyPendingGratisEntries(array $ids, User $actor, bool $canAdvance, bool $canGratis): void
    {
        if (count($ids) > (int) config('scholarship.bulk.sync_threshold', 50)) {
            $dispatch = app(ScholarshipBulkApprovalDispatcher::class)->dispatch(
                workflow: 'gratis_hour',
                recordIds: $ids,
                actor: $actor,
                termId: $this->resolvedFilterTermId(),
            );
            $this->dispatch('toast', message: "Queued {$dispatch['requested']} pending duty entry(ies) for verification.", type: 'success');

            return;
        }

        $approved = 0;
        foreach (array_chunk($ids, 25) as $chunk) {
            $entries = GratisHour::query()->with('user')->whereIn('id', $chunk)->whereNull('verified_at')->get();
            DB::transaction(function () use ($entries, $actor, $canAdvance, $canGratis, &$approved): void {
                foreach ($entries as $entry) {
                    if ($entry->duty_type === 'advance_duty' && ! $canAdvance) {
                        continue;
                    }
                    if ($entry->duty_type !== 'advance_duty' && ! $canGratis) {
                        continue;
                    }

                    $entry->update([
                        'verified_by' => $actor->id,
                        'verified_at' => now(),
                    ]);

                    app(SecurityAuditService::class)->recordRequired(
                        'scholarship',
                        $entry->duty_type === 'advance_duty' ? 'advance_duty_approved' : 'gratis_hours_verified',
                        $actor,
                        $entry,
                        ['user_id' => $entry->user_id, 'hours' => (float) $entry->hours, 'bulk' => true],
                    );

                    $approved++;
                }
            });

            foreach ($entries as $entry) {
                if ($entry->verified_at !== null) {
                    $entry->user?->notify(new StudentPortalNotification(
                        $entry->duty_type === 'advance_duty' ? 'Advance Duty Approved' : 'Gratis Hours Verified',
                        number_format((float) $entry->hours, 1).' duty hour(s) have been verified.',
                        route('student.gratis-hours'),
                        'check-circle',
                    ));
                }
            }
        }

        $this->dispatch('toast', message: "{$approved} pending duty entry(ies) verified.", type: 'success');
    }

    private function pendingGratisQuery(): Builder
    {
        $termId = $this->resolvedFilterTermId();
        $actor = auth()->user();
        $canAdvance = $actor?->hasEffectivePermission('duty.advance.approve') ?? false;
        $canGratis = ($actor?->hasEffectivePermission('gratis.hours.verify') ?? false)
            || ($actor?->hasEffectivePermission('gratis.hours.manage') ?? false);

        return GratisHour::query()
            ->whereNull('verified_at')
            ->when($termId !== null, fn (Builder $q): Builder => $q->where('academic_term_id', $termId))
            ->when(! $canAdvance, fn (Builder $q): Builder => $q->where('duty_type', '!=', 'advance_duty'))
            ->when(! $canGratis, fn (Builder $q): Builder => $q->where('duty_type', 'advance_duty'));
    }

    /**
     * @return array<int, int>
     */
    private function scholarIdsForCurrentPage(?Collection $scholars = null): array
    {
        $pageIds = ($scholars ?? $this->scholarTableQuery($this->resolvedFilterTermId())->paginate($this->perPage)->getCollection())
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return array_values(array_unique($pageIds));
    }

    public function openTrackModal(int $studentId): void
    {
        abort_unless($this->canManageAssignments() || $this->canManageDepartmentSchedules(), 403);

        $termId = $this->resolvedFilterTermId();
        $student = $this->scholarTableQuery($termId)->findOrFail($studentId);
        $existing = $student->studentDutyAssignments->first();

        $this->resetValidation();
        $this->trackStudentId = $student->id;
        $this->trackDutyType = $existing?->duty_type ?? 'regular_duty';
        $this->trackBatchId = (string) ($existing?->student_duty_batch_id ?? '');
        $this->trackPaperReference = (string) ($existing?->paper_reference ?? '');
        $this->trackStartsOn = $existing?->starts_on?->toDateString() ?? '';
        $this->trackEndsOn = $existing?->ends_on?->toDateString() ?? '';
        $this->trackNotes = (string) ($existing?->notes ?? '');
        $this->showOnlyModal('showTrackModal');
    }

    public function closeTrackModal(): void
    {
        $this->showTrackModal = false;
        $this->trackStudentId = null;
        $this->resetValidation();
    }

    public function saveTrack(): void
    {
        abort_unless($this->canManageAssignments() || $this->canManageDepartmentSchedules(), 403);

        $termId = $this->resolvedFilterTermId() ?? AcademicTerm::activeId();
        abort_unless($termId !== null && $this->trackStudentId !== null, 422);

        $validated = $this->validate([
            'trackDutyType' => ['required', Rule::in(['regular_duty', 'advance_duty'])],
            'trackBatchId' => [
                Rule::requiredIf($this->trackDutyType === 'regular_duty'),
                'nullable',
                'integer',
                Rule::exists('student_duty_batches', 'id')
                    ->where(fn ($query) => $query->where('academic_term_id', $termId)),
            ],
            'trackPaperReference' => [
                Rule::requiredIf($this->trackDutyType === 'advance_duty'),
                'nullable',
                'string',
                'max:150',
            ],
            'trackStartsOn' => ['nullable', 'date'],
            'trackEndsOn' => ['nullable', 'date', 'after_or_equal:trackStartsOn'],
            'trackNotes' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = User::query()->findOrFail($this->trackStudentId);
        $term = AcademicTerm::query()->findOrFail($termId);
        $batch = filled($validated['trackBatchId'] ?? null)
            ? StudentDutyBatch::query()->find((int) $validated['trackBatchId'])
            : null;

        try {
            app(StudentDutyAssignmentService::class)->assign(
                $student,
                $term,
                (string) $validated['trackDutyType'],
                $batch,
                filled($validated['trackPaperReference'] ?? null)
                    ? trim((string) $validated['trackPaperReference'])
                    : null,
                filled($validated['trackStartsOn'] ?? null) ? (string) $validated['trackStartsOn'] : null,
                filled($validated['trackEndsOn'] ?? null) ? (string) $validated['trackEndsOn'] : null,
                filled($validated['trackNotes'] ?? null) ? trim((string) $validated['trackNotes']) : null,
                auth()->user(),
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $field => $messages) {
                $target = match ($field) {
                    'dutyType' => 'trackDutyType',
                    'studentDutyBatchId' => 'trackBatchId',
                    'paperReference' => 'trackPaperReference',
                    'endsOn' => 'trackEndsOn',
                    default => $field,
                };

                foreach ($messages as $message) {
                    $this->addError($target, $message);
                }
            }

            return;
        }

        $this->closeTrackModal();
        $this->dispatch('toast', message: 'Duty track saved.', type: 'success');
    }

    private function resolvedFilterTermId(): ?int
    {
        if ($this->filterTermId !== '' && $this->filterTermId !== 'all') {
            return (int) $this->filterTermId;
        }

        return null;
    }

    private function scholarTableQuery(?int $termId): Builder
    {
        $actor = auth()->user();
        $isStaff = $this->canManageAssignments();
        $isDepartmentManager = $this->canManageDepartmentSchedules();

        $query = User::query()
            ->select(['id', 'name', 'user_code', 'department_id', 'status'])
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'student'))
            ->with([
                'department:id,name',
                'studentDutyAssignments' => function (HasMany $q) use ($termId): void {
                    if ($termId !== null) {
                        $q->where('academic_term_id', $termId);
                    }
                    $q->with('batch:id,batch_number,starts_on,ends_on')->latest('id');
                },
                'studentDutySchedules' => function (HasMany $q) use ($termId, $isStaff, $isDepartmentManager, $actor): void {
                    if ($termId !== null) {
                        $q->where('academic_term_id', $termId);
                    }
                    if (! $isStaff && ! $isDepartmentManager) {
                        $q->where('employee_id', $actor?->id);
                    }
                    $q->with([
                        'employee:id,name,user_code',
                        'department:id,name',
                        'academicTerm:id,academic_year_start,academic_year_end,semester',
                    ])->latest('starts_at');
                },
                'gratisHours' => function (HasMany $q) use ($termId): void {
                    if ($termId !== null) {
                        $q->where('academic_term_id', $termId);
                    }
                    $q->with('verifier:id,name')->latest('created_at');
                },
            ])
            ->orderBy('name');

        if ($isDepartmentManager && ! $isStaff) {
            $departmentId = $actor?->department_id;
            if ($departmentId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('department_id', $departmentId);
            }
        } elseif (! $isStaff) {
            // Regular employees see students in their department or assigned to their shifts
            $departmentId = $actor?->department_id;
            $query->where(function (Builder $q) use ($actor, $departmentId): void {
                $q->whereHas('studentDutySchedules', fn (Builder $s): Builder => $s->where('employee_id', $actor?->id));
                if ($departmentId !== null) {
                    $q->orWhere('department_id', $departmentId);
                }
            });
        }

        if ($termId !== null) {
            $query->where(function (Builder $q) use ($termId): void {
                $q->whereHas('academicTerms', fn (Builder $t): Builder => $t->whereKey($termId))
                    ->orWhereHas('studentDutySchedules', fn (Builder $s): Builder => $s->where('academic_term_id', $termId))
                    ->orWhereHas('studentDutyAssignments', fn (Builder $a): Builder => $a->where('academic_term_id', $termId))
                    ->orWhereHas('gratisHours', fn (Builder $g): Builder => $g->where('academic_term_id', $termId));
            });
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('user_code', 'like', $term);
            });
        }

        if ($this->statusFilter === 'needs_action') {
            $query->whereHas('gratisHours', function (Builder $g) use ($termId): void {
                if ($termId !== null) {
                    $g->where('academic_term_id', $termId);
                }
                $g->whereNull('verified_at');
            });
        } elseif ($this->statusFilter === 'scheduled') {
            $query->whereHas('studentDutySchedules', function (Builder $s) use ($termId): void {
                if ($termId !== null) {
                    $s->where('academic_term_id', $termId);
                }
                $s->where('status', 'scheduled');
            });
        } elseif ($this->statusFilter === 'no_shift') {
            $query->whereDoesntHave('studentDutySchedules', function (Builder $s) use ($termId): void {
                if ($termId !== null) {
                    $s->where('academic_term_id', $termId);
                }
                $s->where('status', 'scheduled');
            });
        }

        return $query;
    }

    private function needsActionCount(?int $termId): int
    {
        $actor = auth()->user();
        $isStaff = $this->canManageAssignments();
        $isDepartmentManager = $this->canManageDepartmentSchedules();

        return User::query()
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'student'))
            ->when($isDepartmentManager && ! $isStaff, function (Builder $q) use ($actor): void {
                $actor?->department_id === null
                    ? $q->whereRaw('1 = 0')
                    : $q->where('department_id', $actor->department_id);
            })
            ->whereHas('gratisHours', function (Builder $g) use ($termId): void {
                if ($termId !== null) {
                    $g->where('academic_term_id', $termId);
                }
                $g->whereNull('verified_at');
            })
            ->count();
    }

    private function scheduledScholarCount(?int $termId): int
    {
        $actor = auth()->user();
        $isStaff = $this->canManageAssignments();
        $isDepartmentManager = $this->canManageDepartmentSchedules();

        return User::query()
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'student'))
            ->when($isDepartmentManager && ! $isStaff, function (Builder $q) use ($actor): void {
                $actor?->department_id === null
                    ? $q->whereRaw('1 = 0')
                    : $q->where('department_id', $actor->department_id);
            })
            ->whereHas('studentDutySchedules', function (Builder $s) use ($termId): void {
                if ($termId !== null) {
                    $s->where('academic_term_id', $termId);
                }
                $s->where('status', 'scheduled');
            })
            ->count();
    }

    private function canUseDutySchedules(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($this->canManageAssignments()
                || $this->canManageDepartmentSchedules()
                || ($user->hasRole('employee') && $user->can('portal.employee.access')));
    }

    private function canManageAssignments(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->isScholarshipOperator()
                || $user->hasEffectivePermission('renewal.window.manage'));
    }

    private function canManageDepartmentSchedules(): bool
    {
        return auth()->user()?->hasEffectivePermission('duty.schedules.manage.department') ?? false;
    }

    private function canEditSchedules(): bool
    {
        return $this->canManageAssignments() || $this->canManageDepartmentSchedules();
    }

    private function canSelectEmployee(): bool
    {
        return $this->canManageAssignments() || $this->canManageDepartmentSchedules();
    }

    private function scheduleQuery(): Builder
    {
        $query = EmployeeDutySchedule::query()
            ->with([
                'employee:id,name,user_code',
                'student:id,name,user_code',
                'department:id,name',
                'academicTerm:id,academic_year_start,academic_year_end,semester',
            ])
            ->latest('starts_at');

        if ($this->canManageDepartmentSchedules() && ! $this->canManageAssignments()) {
            $departmentId = auth()->user()?->department_id;

            if ($departmentId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('department_id', $departmentId);
            }
        } elseif (! $this->canManageAssignments()) {
            $query->where('employee_id', auth()->id());
        }

        return $query;
    }

    private function studentOptions(): Collection
    {
        if ($this->academicTermId === '') {
            return collect();
        }

        $query = User::query()
            ->select(['id', 'name', 'user_code', 'department_id'])
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'student'))
            ->when(
                $this->academicTermId !== '',
                fn (Builder $students): Builder => $students->whereHas(
                    'academicTerms',
                    fn (Builder $terms): Builder => $terms->whereKey((int) $this->academicTermId),
                ),
            )
            ->orderBy('name');

        if (! $this->canManageAssignments()) {
            $departmentId = auth()->user()?->department_id;

            if ($departmentId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('department_id', $departmentId);
            }
        }

        return $query->get();
    }

    private function employeeOptions(): Collection
    {
        $query = User::query()
            ->select(['id', 'name', 'user_code'])
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'employee'))
            ->orderBy('name');

        if ($this->studentId === '') {
            return collect();
        }

        $departmentId = User::query()
            ->whereKey((int) $this->studentId)
            ->value('department_id');

        if ($departmentId === null) {
            return collect();
        }

        $query->where('department_id', $departmentId);

        return $query->get();
    }

    private function resetScheduleForm(): void
    {
        $this->editingScheduleId = null;
        $this->employeeId = '';
        $this->studentId = '';
        $this->academicTermId = (string) (AcademicTerm::activeId() ?? '');
        $this->startsAt = '';
        $this->endsAt = '';
        $this->notes = '';
    }
}
