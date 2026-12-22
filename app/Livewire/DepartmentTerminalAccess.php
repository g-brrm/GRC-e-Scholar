<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Models\Department;
use App\Models\User;
use App\Services\DepartmentDirectory;
use App\Support\SystemSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Department Terminal Access')]
class DepartmentTerminalAccess extends Component
{
    use EnsuresSuperAdminAccess;
    use HandlesFilterDropdowns;
    use WithPagination;

    private const DEFAULT_DEPARTMENT_DELEGATE_LIMIT = 2;

    public bool $embedded = false;

    public string $search = '';

    public int $perPage = 10;

    public string $statusFilter = 'all';

    public string $departmentFilter = 'all';

    public string $accessFilter = 'all';

    public ?string $notice = null;

    public string $noticeType = 'success';

    public bool $showAccessConfirmationModal = false;

    public ?int $pendingAccessUserId = null;

    public string $pendingAccessAction = '';

    public function mount(bool $embedded = false, string $departmentFilter = ''): void
    {
        $this->embedded = $embedded;
        if ($departmentFilter !== '') {
            $this->departmentFilter = $departmentFilter;
        }
        $this->ensurePermissionAccess('attendance.terminal.assign.department');

        $departmentId = auth()->user()?->hasRole('superadmin')
            ? request()->integer('departmentFilter')
            : 0;

        if ($departmentId > 0) {
            $canonicalId = app(DepartmentDirectory::class)->canonicalDepartmentIdFor($departmentId);
            if ($canonicalId !== null) {
                $this->departmentFilter = (string) $canonicalId;
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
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
        $this->statusFilter = 'all';
        $this->departmentFilter = 'all';
        $this->accessFilter = 'all';
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['statusFilter', 'departmentFilter', 'accessFilter'];
    }

    public function dismissNotice(): void
    {
        $this->notice = null;
    }

    public function grantAccess(int $userId): void
    {
        $record = $this->resolveAssignableEmployee($userId);

        if ($record === null) {
            return;
        }

        if ($record->hasDirectPermission('attendance.terminal.use')) {
            $this->flashNotice('danger', 'Terminal access is already granted to this employee.');

            return;
        }

        $limit = $this->departmentDelegateLimit();
        $departmentId = (int) $record->department_id;
        $delegatesCount = $this->currentDepartmentDelegateCount($departmentId);

        if ($delegatesCount >= $limit) {
            $this->flashNotice('danger', "Department limit reached. Maximum {$limit} delegates per department.");

            return;
        }

        $record->givePermissionTo('attendance.terminal.use');

        $this->flashNotice(
            'success',
            "Terminal access granted to {$record->name}. Assigned delegates: ".($delegatesCount + 1)."/{$limit}."
        );
    }

    public function revokeAccess(int $userId): void
    {
        $record = $this->resolveAssignableEmployee($userId);

        if ($record === null) {
            return;
        }

        if (! $record->hasDirectPermission('attendance.terminal.use')) {
            $this->flashNotice('danger', 'This employee has no direct terminal access to revoke.');

            return;
        }

        $record->revokePermissionTo('attendance.terminal.use');

        $this->flashNotice('success', "Terminal access revoked for {$record->name}.");
    }

    public function confirmGrantAccess(int $userId): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');
        $this->pendingAccessUserId = $userId;
        $this->pendingAccessAction = 'grant';
        $this->showAccessConfirmationModal = true;
    }

    public function confirmRevokeAccess(int $userId): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');
        $this->pendingAccessUserId = $userId;
        $this->pendingAccessAction = 'revoke';
        $this->showAccessConfirmationModal = true;
    }

    public function cancelAccessConfirmation(): void
    {
        $this->showAccessConfirmationModal = false;
        $this->pendingAccessUserId = null;
        $this->pendingAccessAction = '';
    }

    public function proceedAccessConfirmation(): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');

        if ($this->pendingAccessUserId === null) {
            $this->cancelAccessConfirmation();

            return;
        }

        if ($this->pendingAccessAction === 'grant') {
            $this->grantAccess($this->pendingAccessUserId);
        } elseif ($this->pendingAccessAction === 'revoke') {
            $this->revokeAccess($this->pendingAccessUserId);
        }

        $this->cancelAccessConfirmation();
    }

    public function proceedAccessPayload(int $userId, string $action): void
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');

        $this->pendingAccessUserId = $userId;
        $this->pendingAccessAction = $action;
        $this->showAccessConfirmationModal = true;
        $this->proceedAccessConfirmation();
    }

    public function render(): View
    {
        return view('livewire.department-terminal-access', [
            'records' => $this->employeesQuery()->paginate($this->perPage),
            'canViewAllDepartments' => $this->canViewAllDepartments(),
            'departmentOptions' => $this->departmentOptions(),
            'departmentDelegateLimit' => $this->departmentDelegateLimit(),
            'delegateCapLabel' => $this->delegateCapLabel(),
            'isDepartmentDelegateCapReached' => $this->isDepartmentDelegateCapReached(),
        ]);
    }

    private function employeesQuery(): Builder
    {
        $query = User::query()
            ->visibleTo(auth()->user())
            ->with(['department:id,name', 'roles:id,name', 'permissions:id,name'])
            ->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', 'employee'))
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->where(function (Builder $inner): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%');
                })
            )
            ->when(
                $this->statusFilter !== 'all',
                fn (Builder $query): Builder => $query->where('status', $this->statusFilter),
            )
            ->when(
                $this->departmentFilter !== 'all',
                fn (Builder $query): Builder => $query->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $this->departmentFilter)),
            )
            ->when(
                $this->accessFilter === 'granted',
                fn (Builder $query): Builder => $query->whereHas('permissions', fn (Builder $permissionQuery): Builder => $permissionQuery->where('name', 'attendance.terminal.use'))
            )
            ->when(
                $this->accessFilter === 'not_granted',
                fn (Builder $query): Builder => $query->whereDoesntHave('permissions', fn (Builder $permissionQuery): Builder => $permissionQuery->where('name', 'attendance.terminal.use'))
            )
            ->orderBy('name');

        if ($this->canViewAllDepartments()) {
            return $query;
        }

        $departmentId = auth()->user()?->department_id;

        if ($departmentId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentId));
    }

    private function resolveAssignableEmployee(int $userId): ?User
    {
        $this->ensurePermissionAccess('attendance.terminal.assign.department');

        $record = User::query()
            ->visibleTo(auth()->user())
            ->with(['roles:id,name', 'permissions:id,name'])
            ->find($userId);

        if ($record === null) {
            $this->flashNotice('danger', 'Employee record not found.');

            return null;
        }

        if (! $record->hasRole('employee')) {
            $this->flashNotice('danger', 'Only employee accounts can be delegated for terminal access.');

            return null;
        }

        if ($record->hasAnyRole(['superadmin', 'admin', 'department_head'])) {
            $this->flashNotice('danger', 'High-privilege accounts cannot be delegated through this module.');

            return null;
        }

        if ($record->department_id === null) {
            $this->flashNotice('danger', 'Employee must have a department before terminal access can be delegated.');

            return null;
        }

        if ((string) $record->status !== 'active') {
            $this->flashNotice('danger', 'Inactive employee accounts cannot be granted terminal access.');

            return null;
        }

        if (! $this->canViewAllDepartments()) {
            $departmentId = auth()->user()?->department_id;

            $allowedDepartmentIds = $departmentId === null
                ? []
                : app(DepartmentDirectory::class)->departmentIdsFor((int) $departmentId);
            if ($departmentId === null || ! in_array((int) $record->department_id, $allowedDepartmentIds, true)) {
                $this->flashNotice('danger', 'You can only manage terminal delegates in your department.');

                return null;
            }
        }

        return $record;
    }

    /**
     * @return array<int, string>
     */
    private function departmentOptions(): array
    {
        $directory = app(DepartmentDirectory::class);

        if ($this->canViewAllDepartments()) {
            return $directory->options();
        }

        $departmentId = auth()->user()?->department_id;

        if ($departmentId === null) {
            return [];
        }

        return $directory->optionsForDepartmentId((int) $departmentId);
    }

    private function canViewAllDepartments(): bool
    {
        $user = auth()->user();

        return $user?->can('attendance.logs.view.all')
            || $user?->hasAnyRole(['superadmin', 'admin']);
    }

    private function departmentDelegateLimit(): int
    {
        return SystemSettings::integer(
            'app.department_terminal_delegate_limit',
            self::DEFAULT_DEPARTMENT_DELEGATE_LIMIT,
            1
        );
    }

    private function currentDepartmentDelegateCount(int $departmentId): int
    {
        if ($departmentId <= 0) {
            return 0;
        }

        return User::query()
            ->visibleTo(auth()->user())
            ->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor($departmentId))
            ->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', 'employee'))
            ->whereHas('permissions', fn (Builder $permissionQuery): Builder => $permissionQuery->where('name', 'attendance.terminal.use'))
            ->count();
    }

    private function delegateCapLabel(): string
    {
        $limit = $this->departmentDelegateLimit();
        $departmentId = $this->resolveScopedDepartmentId();

        if ($departmentId === null) {
            return "Delegates: 0/{$limit}";
        }

        $currentCount = $this->currentDepartmentDelegateCount($departmentId);
        $departmentName = Department::query()->find($departmentId)?->name ?: 'Department';

        return "{$departmentName} Delegates: {$currentCount}/{$limit}";
    }

    private function isDepartmentDelegateCapReached(): bool
    {
        $departmentId = $this->resolveScopedDepartmentId();

        if ($departmentId === null) {
            return false;
        }

        return $this->currentDepartmentDelegateCount($departmentId) >= $this->departmentDelegateLimit();
    }

    private function resolveScopedDepartmentId(): ?int
    {
        $authUser = auth()->user();
        $selectedDepartmentId = (int) (($this->departmentFilter !== 'all' ? $this->departmentFilter : null) ?: 0);

        if ($selectedDepartmentId > 0 && $this->canViewAllDepartments()) {
            return app(DepartmentDirectory::class)->canonicalDepartmentIdFor($selectedDepartmentId);
        }

        if ($authUser?->department_id !== null) {
            return app(DepartmentDirectory::class)->canonicalDepartmentIdFor((int) $authUser->department_id);
        }

        return null;
    }

    private function flashNotice(string $type, string $message): void
    {
        $this->noticeType = $type;
        $this->notice = $message;
    }
}
