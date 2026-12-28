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
        $user = auth()->user();
        if (
            $user?->hasRole('department_head')
            && ! $user->hasAnyRole(['superadmin', 'admin'])
            && ! $user->can('attendance_terminal.manage')
            && ! $user->can('attendance.terminal.assign.department')
            && ! $user->can('scholarship.scanners.manage')
        ) {
            $this->redirectRoute('attendance-terminal', navigate: true);

            return;
        }

        $scopedDepartmentIds = $this->scopedDepartmentIds();
        if ($scopedDepartmentIds !== null) {
            $ownDepartmentId = (int) (auth()->user()?->department_id ?? 0);
            $canonicalId = $ownDepartmentId > 0
                ? app(DepartmentDirectory::class)->canonicalDepartmentIdFor($ownDepartmentId)
                : null;
            $this->departmentFilter = $canonicalId !== null ? (string) $canonicalId : '';

            return;
        }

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
        $scopedDepartmentIds = $this->scopedDepartmentIds();
        $this->search = '';
        if ($scopedDepartmentIds !== null) {
            $ownDepartmentId = (int) (auth()->user()?->department_id ?? 0);
            $canonicalId = $ownDepartmentId > 0
                ? app(DepartmentDirectory::class)->canonicalDepartmentIdFor($ownDepartmentId)
                : null;
            $this->departmentFilter = $canonicalId !== null ? (string) $canonicalId : '';
        } else {
            $this->departmentFilter = 'all';
        }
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

        $limit = max(1, SystemSettings::integer('app.department_terminal_delegate_limit', self::DEFAULT_DEPARTMENT_DELEGATE_LIMIT));
        $limitReached = false;

        DB::transaction(function () use ($record, $limit, &$limitReached): void {
            $delegatesCount = $this->currentDepartmentDelegateCount((int) $record->department_id);

            if ($delegatesCount >= $limit) {
                $limitReached = true;

                return;
            }

            $record->givePermissionTo('attendance.terminal.use');

            app(SecurityAuditService::class)->record(
                'attendance',
                'department_terminal_access_granted',
                auth()->user(),
                $record,
            );
        });

        if ($limitReached) {
            $this->addError('terminalAccess', "Department limit reached. Maximum {$limit} delegates per department.");

            return;
        }

        $this->dispatch('toast', message: "Gratis terminal access granted to {$record->name}.", type: 'success');
    }

    public bool $showRevokeModal = false;

    public string $pendingRevokeType = '';

    public ?int $pendingRevokeUserId = null;

    public string $pendingRevokeArea = '';

    public string $pendingRevokeName = '';

    public function confirmRevokeGratisAccess(int $userId, string $name = ''): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');
        abort_if($userId === (int) auth()->id(), 403, 'You cannot revoke your own Gratis terminal access.');
        $this->pendingRevokeType = 'gratis';
        $this->pendingRevokeUserId = $userId;
        $this->pendingRevokeArea = '';
        $this->pendingRevokeName = $name;
        $this->showRevokeModal = true;
    }

    public function confirmRevokeScanner(int $userId, string $area, string $name = ''): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');
        $this->pendingRevokeType = 'scanner';
        $this->pendingRevokeUserId = $userId;
        $this->pendingRevokeArea = $area;
        $this->pendingRevokeName = $name;
        $this->showRevokeModal = true;
    }

    public function cancelRevoke(): void
    {
        $this->showRevokeModal = false;
        $this->pendingRevokeType = '';
        $this->pendingRevokeUserId = null;
        $this->pendingRevokeArea = '';
        $this->pendingRevokeName = '';
    }

    public function proceedRevoke(): void
    {
        if ($this->pendingRevokeUserId !== null) {
            if ($this->pendingRevokeType === 'gratis') {
                $this->revokeGratisAccess($this->pendingRevokeUserId);
            } elseif ($this->pendingRevokeType === 'scanner' && $this->pendingRevokeArea !== '') {
                $this->revokeScannerArea($this->pendingRevokeUserId, $this->pendingRevokeArea);
            }
        }

        $this->cancelRevoke();
    }

    public function revokeGratisAccess(int $userId): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');
        abort_if($userId === (int) auth()->id(), 403, 'You cannot revoke your own Gratis terminal access.');

        $record = User::query()
            ->visibleTo(auth()->user())
            ->whereKey($userId)
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', self::ELIGIBLE_ROLES))
            ->with(['permissions:id,name'])
            ->firstOrFail();

        if (! $record->hasDirectPermission('attendance.terminal.use')) {
            return;
        }

        $this->ensureWithinScopedDepartment($record);

        $record->revokePermissionTo('attendance.terminal.use');

        app(SecurityAuditService::class)->record(
            'attendance',
            'department_terminal_access_revoked',
            auth()->user(),
            $record,
        );

        $this->dispatch('toast', message: "Gratis terminal access revoked for {$record->name}.", type: 'success');
    }

    /** @var array<int, string> */
    private const ELIGIBLE_ROLES = ['employee', 'department_head', 'cell_group_leader', 'pastor'];

    /** @var array<int, string> */
    private const SCANNER_AREAS = ['Fellowship', 'Caregroup'];

    public function grantScannerArea(int $userId, string $area): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');
        abort_unless(in_array($area, self::SCANNER_AREAS, true), 422);

        $record = User::query()
            ->visibleTo(auth()->user())
            ->whereKey($userId)
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', self::ELIGIBLE_ROLES))
            ->first();

        if ($record === null) {
            $this->addError('terminalAccess', 'Only active staff, department heads, cell group leaders, and pastors can receive scanner access.');

            return;
        }

        DB::transaction(function () use ($record, $area): void {
            ScholarshipScannerAssignment::query()->firstOrCreate(
                ['user_id' => $record->id, 'area' => $area],
                [
                    'assigned_by' => auth()->id(),
                    'permission_granted_by_assignment' => false,
                ],
            );

            if (! $record->hasPermissionTo('scholarship.attendance.scan')) {
                $record->givePermissionTo('scholarship.attendance.scan');
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scanner_assigned',
                auth()->user(),
                $record,
                ['area' => $area],
            );
        });

        $this->dispatch('toast', message: "{$area} scanner access granted to {$record->name}.", type: 'success');
    }

    public function revokeScannerArea(int $userId, string $area): void
    {
        $this->ensurePermissionAccess('scholarship.scanners.manage');

        DB::transaction(function () use ($userId, $area): void {
            $record = User::query()->visibleTo(auth()->user())->whereKey($userId)->firstOrFail();

            ScholarshipScannerAssignment::query()
                ->where('user_id', $record->id)
                ->where('area', $area)
                ->delete();

            $stillHasAnyScanner = ScholarshipScannerAssignment::query()
                ->where('user_id', $record->id)
                ->exists();

            if (! $stillHasAnyScanner && $record->hasDirectPermission('scholarship.attendance.scan')) {
                $record->revokePermissionTo('scholarship.attendance.scan');
            }

            app(SecurityAuditService::class)->recordRequired(
                'scholarship',
                'scanner_revoked',
                auth()->user(),
                $record,
                ['area' => $area],
            );
        });

        $this->dispatch('toast', message: "{$area} scanner access revoked.", type: 'success');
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

    public function render(): View
    {
        $canManageGratis = auth()->user()?->hasRole('superadmin') || auth()->user()?->can('attendance.terminal.assign.department');
        $canManageScanners = auth()->user()?->hasRole('superadmin') || auth()->user()?->can('scholarship.scanners.manage');
        $scopedDepartmentIds = $this->scopedDepartmentIds();
        $isDepartmentScoped = $scopedDepartmentIds !== null;
        $directory = app(DepartmentDirectory::class);
        $departmentOptions = $isDepartmentScoped
            ? $directory->optionsForDepartmentId((int) (auth()->user()?->department_id ?? 0))
            : $directory->options();

        return view('livewire.attendance-terminals', [
            'staffRecords' => ($canManageGratis || $canManageScanners)
                ? $this->staffQuery()->paginate($this->perPage)
                : null,
            'canManageGratis' => $canManageGratis,
            'canManageScanners' => $canManageScanners,
            'isDepartmentScoped' => $isDepartmentScoped,
            'departmentOptions' => $departmentOptions,
            'scannerAreas' => ScholarshipScannerAssignments::AREAS,
        ]);
    }

    private function staffQuery(): Builder
    {
        $search = trim($this->search);
        $scopedDepartmentIds = $this->scopedDepartmentIds();

        return User::query()
            ->visibleTo(auth()->user())
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', self::ELIGIBLE_ROLES))
            ->with(['department:id,name', 'roles:id,name', 'permissions:id,name', 'scholarshipScannerAssignments:id,user_id,area'])
            ->when($scopedDepartmentIds !== null, function (Builder $query) use ($scopedDepartmentIds): void {
                if ($scopedDepartmentIds === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('department_id', $scopedDepartmentIds);
                }
            })
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('user_code', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($scopedDepartmentIds === null && $this->departmentFilter !== 'all' && is_numeric($this->departmentFilter), function (Builder $query): void {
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
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', self::ELIGIBLE_ROLES))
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

        $this->ensureWithinScopedDepartment($record);

        return $record;
    }

    /**
     * Returns allowed department IDs when actor is restricted to their own department,
     * or null when actor has global terminal management access.
     *
     * @return array<int, int>|null
     */
    private function scopedDepartmentIds(): ?array
    {
        $user = auth()->user();
        if ($user === null) {
            return [];
        }

        if (
            $user->isSuperAdmin()
            || $user->hasRole('admin')
            || $user->can('attendance_terminal.manage')
            || $user->can('departments.manage')
            || $user->can('scholarship.scanners.manage')
        ) {
            return null;
        }

        if ($user->department_id === null) {
            return [];
        }

        return app(DepartmentDirectory::class)->departmentIdsFor((int) $user->department_id);
    }

    private function ensureWithinScopedDepartment(User $record): void
    {
        $scopedDepartmentIds = $this->scopedDepartmentIds();
        if ($scopedDepartmentIds === null) {
            return;
        }

        abort_unless(
            $record->department_id !== null && in_array((int) $record->department_id, $scopedDepartmentIds, true),
            403,
            'You can only manage terminal access for your own department.',
        );
    }

    private function currentDepartmentDelegateCount(int $departmentId): int
    {
        $departmentIds = app(DepartmentDirectory::class)->departmentIdsFor($departmentId);

        return User::query()
            ->whereIn('department_id', $departmentIds)
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', self::ELIGIBLE_ROLES))
            ->whereHas('permissions', fn (Builder $q): Builder => $q->where('name', 'attendance.terminal.use'))
            ->count();
    }
}
