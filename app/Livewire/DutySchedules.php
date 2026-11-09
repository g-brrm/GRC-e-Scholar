<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\DepartmentEmployeeAssignment;
use App\Models\EmployeeDutySchedule;
use App\Models\User;
use App\Services\DutyScheduleService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Duty Schedules')]
class DutySchedules extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    public bool $showModal = false;

    public bool $showAssignmentModal = false;

    public string $employeeId = '';

    public string $studentId = '';

    public string $academicTermId = '';

    public string $startsAt = '';

    public string $endsAt = '';

    public string $notes = '';

    public string $assignmentEmployeeId = '';

    public string $assignmentDepartmentId = '';

    public function mount(): void
    {
        abort_unless($this->canUseDutySchedules(), 403);
        $this->resetScheduleForm();
        $this->resetAssignmentForm();
    }

    public function updatedAcademicTermId(): void
    {
        $this->studentId = '';

        if ($this->canAssignEmployees()) {
            $this->employeeId = '';
        }
    }

    public function updatedStudentId(): void
    {
        if ($this->canAssignEmployees()) {
            $this->employeeId = '';
        }
    }

    public function render(): View
    {
        abort_unless($this->canUseDutySchedules(), 403);

        $actor = auth()->user();
        $isStaff = $this->canManageAssignments();
        $isDepartmentManager = $this->canManageDepartmentSchedules();
        $canAssignEmployees = $isStaff || $isDepartmentManager;

        return view('livewire.duty-schedules', [
            'schedules' => $this->scheduleQuery()->paginate(15),
            'academicTerms' => AcademicTerm::query()
                ->orderByDesc('academic_year_start')
                ->orderByDesc('id')
                ->get(),
            'students' => $this->studentOptions(),
            'employees' => $canAssignEmployees ? $this->employeeOptions() : collect(),
            'assignableEmployees' => $canAssignEmployees ? $this->assignableEmployeeOptions() : collect(),
            'departments' => $isStaff
                ? Department::query()->orderBy('name')->get()
                : ($isDepartmentManager && $actor?->department_id !== null
                    ? Department::query()->whereKey($actor->department_id)->orderBy('name')->get()
                    : collect()),
            'assignments' => $canAssignEmployees
                ? DepartmentEmployeeAssignment::query()
                    ->with(['user:id,name,user_code', 'department:id,name'])
                    ->where('is_active', true)
                    ->when(
                        ! $isStaff,
                        fn (Builder $query): Builder => $actor?->department_id !== null
                            ? $query->where('department_id', $actor->department_id)
                            : $query->whereRaw('1 = 0'),
                    )
                    ->latest('updated_at')
                    ->get()
                : collect(),
            'isStaff' => $isStaff,
            'isDepartmentManager' => $isDepartmentManager,
            'canAssignEmployees' => $canAssignEmployees,
            'currentDepartmentId' => (string) ($actor?->department_id ?? ''),
            'currentEmployeeId' => (string) ($actor?->id ?? ''),
        ]);
    }

    public function openCreateModal(): void
    {
        abort_unless($this->canUseDutySchedules(), 403);
        $this->resetScheduleForm();

        if (! $this->canAssignEmployees()) {
            $this->employeeId = (string) auth()->id();
        }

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

        app(DutyScheduleService::class)->create(
            User::query()->findOrFail((int) $validated['employeeId']),
            User::query()->findOrFail((int) $validated['studentId']),
            [
                'academic_term_id' => (int) $validated['academicTermId'],
                'starts_at' => $validated['startsAt'],
                'ends_at' => $validated['endsAt'],
                'notes' => filled($validated['notes']) ? trim((string) $validated['notes']) : null,
            ],
            auth()->user(),
        );

        $this->closeModal();
        $this->resetPage();
        $this->dispatch('toast', message: 'Duty schedule created.', type: 'success');
    }

    public function openAssignmentModal(): void
    {
        abort_unless($this->canAssignEmployees(), 403);
        $this->resetAssignmentForm();

        if (! $this->canManageAssignments()) {
            $this->assignmentDepartmentId = (string) (auth()->user()?->department_id ?? '');
        }

        $this->showOnlyModal('showAssignmentModal');
    }

    public function closeAssignmentModal(): void
    {
        $this->showAssignmentModal = false;
        $this->resetValidation();
        $this->resetAssignmentForm();
    }

    public function assignEmployee(): void
    {
        abort_unless($this->canAssignEmployees(), 403);

        $validated = $this->validate([
            'assignmentEmployeeId' => ['required', Rule::exists('users', 'id')],
            'assignmentDepartmentId' => ['required', Rule::exists('departments', 'id')],
        ]);

        app(DutyScheduleService::class)->assignEmployee(
            User::query()->findOrFail((int) $validated['assignmentEmployeeId']),
            Department::query()->findOrFail((int) $validated['assignmentDepartmentId']),
            auth()->user(),
        );

        $this->closeAssignmentModal();
        $this->dispatch('toast', message: 'Employee department assignment saved.', type: 'success');
    }

    public function revokeAssignment(int $assignmentId): void
    {
        abort_unless($this->canAssignEmployees(), 403);

        $assignmentQuery = DepartmentEmployeeAssignment::query();

        if (! $this->canManageAssignments()) {
            $assignmentQuery->where('department_id', auth()->user()?->department_id ?? 0);
        }

        $assignment = $assignmentQuery->findOrFail($assignmentId);
        app(DutyScheduleService::class)->revokeAssignment($assignment, auth()->user());

        $this->dispatch('toast', message: 'Employee department assignment revoked.', type: 'success');
    }

    public function cancelSchedule(int $scheduleId): void
    {
        abort_unless($this->canUseDutySchedules(), 403);

        $schedule = $this->scheduleQuery()->findOrFail($scheduleId);
        app(DutyScheduleService::class)->cancel($schedule, auth()->user());

        $this->dispatch('toast', message: 'Duty schedule cancelled.', type: 'success');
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

    private function canAssignEmployees(): bool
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

        if ($this->canManageDepartmentSchedules() && ! $this->canManageAssignments()) {
            $departmentId = auth()->user()?->department_id;

            if ($departmentId === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('department_id', $departmentId);
            }
        } elseif (! $this->canManageAssignments()) {
            $departmentIds = DepartmentEmployeeAssignment::query()
                ->where('user_id', auth()->id())
                ->where('is_active', true)
                ->pluck('department_id');
            $query->whereIn('department_id', $departmentIds);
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

        $query->whereIn('id', DepartmentEmployeeAssignment::query()
            ->select('user_id')
            ->where('department_id', $departmentId)
            ->where('is_active', true));

        return $query->get();
    }

    private function assignableEmployeeOptions(): Collection
    {
        $query = User::query()
            ->select(['id', 'name', 'user_code', 'department_id'])
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', 'employee'))
            ->orderBy('name');

        if ($this->canManageDepartmentSchedules() && ! $this->canManageAssignments()) {
            $departmentId = auth()->user()?->department_id;

            if ($departmentId === null) {
                return collect();
            }

            $query->where('department_id', $departmentId);
        }

        return $query->get();
    }

    private function resetScheduleForm(): void
    {
        $this->employeeId = '';
        $this->studentId = '';
        $this->academicTermId = (string) (AcademicTerm::activeId() ?? '');
        $this->startsAt = '';
        $this->endsAt = '';
        $this->notes = '';
    }

    private function resetAssignmentForm(): void
    {
        $this->assignmentEmployeeId = '';
        $this->assignmentDepartmentId = '';
    }
}
