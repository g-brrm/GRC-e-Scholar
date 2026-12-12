<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\ScholarshipScannerAssignment;
use App\Models\User;
use App\Services\DepartmentDirectory;
use App\Services\SecurityAuditService;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Attendance Terminals')]
class AttendanceTerminals extends Component
{
    use EnsuresSuperAdminAccess;
    use WithPagination;

    private const DEFAULT_DEPARTMENT_DELEGATE_LIMIT = 2;

    public string $search = '';

    public string $departmentFilter = 'all';

    public string $terminalTypeFilter = 'all';

    public string $accessFilter = 'all';

    public int $perPage = 10;

    public bool $showAssignScannerModal = false;

    public ?int $assigningUserId = null;

    public string $assignmentArea = 'SA';

    public function mount(): void
    {
        $dept = (string) request()->query('department', '');
        if ($dept !== '' && is_numeric($dept)) {
            $canonicalId = app(DepartmentDirectory::class)->canonicalDepartmentIdFor((int) $dept);
            $this->departmentFilter = $canonicalId !== null ? (string) $canonicalId : $dept;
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

    public function updatedTerminalTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatedAccessFilter(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->departmentFilter = 'all';
        $this->terminalTypeFilter = 'all';
        $this->accessFilter = 'all';
        $this->resetPage();
    }

    public function grantGratisAccess(int $userId): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');

        $record = $this->resolveEmployee($userId);
        if ($record === null) {
            return;
        }

        if ($record->hasDirectPermission('attendance.terminal.use')) {
            $this->dispatch('toast', message: 'Gratis terminal access is already granted.', type: 'warning');

            return;
        }

        $limit = max(1, (int) SystemSettings::get('attendance_department_delegate_limit', self::DEFAULT_DEPARTMENT_DELEGATE_LIMIT));
        $delegatesCount = $this->currentDepartmentDelegateCount((int) $record->department_id);

        if ($delegatesCount >= $limit) {
            $this->addError('terminalAccess', "Department limit reached. Maximum {$limit} delegates per department.");

            return;
        }

        $record->givePermissionTo('attendance.terminal.use');

        app(SecurityAuditService::class)->record(
            'attendance',
            'department_terminal_access_granted',
            auth()->user(),
            $record,
        );

        $this->dispatch('toast', message: "Gratis terminal access granted to {$record->name}.", type: 'success');
    }

    public function revokeGratisAccess(int $userId): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');

        $record = $this->resolveEmployee($userId);
        if ($record === null) {
            return;
        }

        if (! $record->hasDirectPermission('attendance.terminal.use')) {
            return;
        }

        $record->revokePermissionTo('attendance.terminal.use');

        app(SecurityAuditService::class)->record(
            'attendance',
            'department_terminal_access_revoked',
            auth()->user(),
            $record,
        );

        $this->dispatch('toast', message: "Gratis terminal access revoked for {$record->name}.", type: 'success');
    }

    public function openAssignScannerModal(int $userId): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');
        $this->resetValidation();
        $this->assigningUserId = $userId;
        $this->assignmentArea = 'SA';
        $this->showAssignScannerModal = true;
    }

    public function closeAssignScannerModal(): void
    {
        $this->showAssignScannerModal = false;
        $this->assigningUserId = null;
        $this->resetValidation();
    }

    public function assignScanner(): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');
        abort_unless($this->assigningUserId !== null, 404);

        $validated = $this->validate([
            'assignmentArea' => ['required', Rule::in(array_keys(ScholarshipScannerAssignments::AREAS))],
        ]);

        $userId = $this->assigningUserId;
        $area = $validated['assignmentArea'];

        DB::transaction(function () use ($userId, $area): void {
            $employee = User::query()
                ->visibleTo(auth()->user())
                ->whereKey($userId)
                ->where('status', 'active')
                ->whereHas('roles', fn (Builder $q): Builder => $q->where('name', 'employee'))
                ->lockForUpdate()
                ->first();

            if ($employee === null) {
                throw ValidationException::withMessages([
                    'assignmentArea' => 'Only active employee accounts can be assigned as scanners.',
                ]);
            }

            if (ScholarshipScannerAssignment::query()->where('user_id', $employee->id)->where('area', $area)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'assignmentArea' => 'This employee is already assigned to that scanning area.',
                ]);
            }

            $employee->load('permissions');
            $alreadyHasTerminalAccess = $employee->hasDirectPermission('attendance.terminal.use');

            ScholarshipScannerAssignment::query()->create([
                'user_id' => $employee->id,
                'area' => $area,
                'assigned_by' => auth()->id(),
                'permission_granted_by_assignment' => ! $alreadyHasTerminalAccess,
            ]);

            if (! $alreadyHasTerminalAccess) {
                $employee->givePermissionTo('attendance.terminal.use');
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scanner_assigned',
                auth()->user(),
                $employee,
                ['area' => $area],
            );
        });

        $this->closeAssignScannerModal();
        $this->dispatch('toast', message: "Scanner assigned ({$area}).", type: 'success');
    }

    public function revokeScanner(int $userId, string $area): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');

        DB::transaction(function () use ($userId, $area): void {
            $employee = User::query()->visibleTo(auth()->user())->whereKey($userId)->firstOrFail();
            $assignment = ScholarshipScannerAssignment::query()
                ->where('user_id', $employee->id)
                ->where('area', $area)
                ->lockForUpdate()
                ->first();

            if ($assignment === null) {
                return;
            }

            $wasGrantedByAssignment = (bool) $assignment->permission_granted_by_assignment;
            $assignment->delete();

            if ($wasGrantedByAssignment && ! ScholarshipScannerAssignment::query()->where('user_id', $employee->id)->exists()) {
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

        $this->dispatch('toast', message: "Scanner access revoked ({$area}).", type: 'success');
    }

    public function render(): View
    {
        $canManageGratis = auth()->user()?->hasRole('superadmin') || auth()->user()?->can('attendance.terminal.assign.department');
        $canManageScanners = auth()->user()?->hasRole('superadmin') || auth()->user()?->can('scholarship.scanners.manage');

        return view('livewire.attendance-terminals', [
            'staffRecords' => ($canManageGratis || $canManageScanners)
                ? $this->staffQuery()->paginate($this->perPage)
                : null,
            'canManageGratis' => $canManageGratis,
            'canManageScanners' => $canManageScanners,
            'departmentOptions' => app(DepartmentDirectory::class)->options(),
            'scannerAreas' => ScholarshipScannerAssignments::AREAS,
        ]);
    }

    private function staffQuery(): Builder
    {
        $search = trim($this->search);

        return User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', ['employee', 'department_head']))
            ->with(['department:id,name', 'roles:id,name', 'permissions:id,name', 'scholarshipScannerAssignments:id,user_id,area'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('user_code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($this->departmentFilter !== 'all' && is_numeric($this->departmentFilter), function (Builder $query): void {
                $query->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $this->departmentFilter));
            })
            ->when($this->terminalTypeFilter === 'gratis', function (Builder $query): void {
                $query->whereHas('permissions', fn (Builder $q): Builder => $q->where('name', 'attendance.terminal.use'));
            })
            ->when($this->terminalTypeFilter === 'scanner', function (Builder $query): void {
                $query->whereHas('scholarshipScannerAssignments');
            })
            ->when($this->accessFilter === 'granted', function (Builder $query): void {
                $query->where(function (Builder $inner): void {
                    $inner->whereHas('permissions', fn (Builder $q): Builder => $q->where('name', 'attendance.terminal.use'))
                        ->orWhereHas('scholarshipScannerAssignments');
                });
            })
            ->when($this->accessFilter === 'not_granted', function (Builder $query): void {
                $query->whereDoesntHave('permissions', fn (Builder $q): Builder => $q->where('name', 'attendance.terminal.use'))
                    ->whereDoesntHave('scholarshipScannerAssignments');
            })
            ->orderBy('name');
    }

    private function resolveEmployee(int $userId): ?User
    {
        $record = User::query()
            ->visibleTo(auth()->user())
            ->whereKey($userId)
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', ['employee', 'department_head']))
            ->with(['permissions:id,name'])
            ->firstOrFail();

        if ($record->status !== 'active') {
            $this->addError('terminalAccess', 'Only active accounts can receive terminal access.');

            return null;
        }

        if ($record->department_id === null) {
            $this->addError('terminalAccess', 'Assign a department before granting Gratis terminal access.');

            return null;
        }

        return $record;
    }

    private function currentDepartmentDelegateCount(int $departmentId): int
    {
        $departmentIds = app(DepartmentDirectory::class)->departmentIdsFor($departmentId);

        return User::query()
            ->whereIn('department_id', $departmentIds)
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', ['employee', 'department_head']))
            ->whereHas('permissions', fn (Builder $q): Builder => $q->where('name', 'attendance.terminal.use'))
            ->count();
    }
}
