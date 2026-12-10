<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Livewire\Concerns\RevealsGeneratedPassword;
use App\Models\User;
use App\Services\BulkPermissionService;
use App\Services\DepartmentDirectory;
use App\Services\PrimaryRoleService;
use App\Services\SecurityAuditService;
use App\Services\UserPasswordResetService;
use App\Support\PermissionMatrix;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Title('User Access')]
class UserAccess extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use HandlesFilterDropdowns;
    use RevealsGeneratedPassword;
    use WithPagination;

    public bool $embedded = false;

    public string $search = '';

    public int $perPage = 10;

    public string $statusFilter = 'all';

    public string $roleFilter = 'all';

    public bool $showAccessModal = false;

    public bool $showResetUserPasswordModal = false;

    public ?int $pendingResetUserPasswordId = null;

    public bool $showAccountModal = false;

    public ?int $accountUserId = null;

    public string $accountName = '';

    public string $accountEmail = '';

    public string $accountCode = '';

    public string $accountDepartmentId = '';

    public string $accountStatus = 'active';

    public string $accountScholarshipPosition = '';

    public bool $accountIsAdmin = false;

    public bool $showDeleteUserModal = false;

    public ?int $pendingDeleteUserId = null;

    public ?int $editingUserId = null;

    public string $editingUserName = '';

    public string $editingUserCode = '';

    public string $editingUserEmail = '';

    public string $editingUserStatus = '';

    public string $editingUserDepartment = '';

    /** @var array<int, int> */
    public array $selectedRoles = [];

    /** @var array<int, int> */
    public array $selectedPermissions = [];

    /** @var array<int, int> */
    public array $inheritedPermissionIds = [];

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->ensureSuperAdminAccess();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedRoles(): void
    {
        $this->syncInheritedPermissionIds();
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->roleFilter = 'all';
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['statusFilter', 'roleFilter'];
    }

    public function openEditModal(int $userId): void
    {
        $this->ensureSuperAdminAccess();

        $user = User::query()
            ->visibleTo(auth()->user())
            ->with(['department:id,name', 'roles:id,name', 'permissions:id,name'])
            ->findOrFail($userId);

        $this->editingUserId = $user->id;
        $this->editingUserName = (string) $user->name;
        $this->editingUserCode = (string) ($user->user_code ?? '-');
        $this->editingUserEmail = (string) ($user->email ?? '-');
        $this->editingUserStatus = (string) ($user->status ?? 'active');
        $this->editingUserDepartment = (string) ($user->department?->name ?? '-');
        $this->selectedRoles = $user->roles
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->values()
            ->all();
        $this->selectedPermissions = $user->permissions
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->values()
            ->all();
        $this->syncInheritedPermissionIds();

        $this->showAccessModal = true;
    }

    public function closeAccessModal(): void
    {
        $this->ensureSuperAdminAccess();

        $this->showAccessModal = false;
        $this->resetValidation();
        $this->resetEditState();
    }

    public function confirmResetUserPassword(int $userId): void
    {
        $this->ensureSuperAdminAccess();
        User::query()->visibleTo(auth()->user())->findOrFail($userId);
        $this->pendingResetUserPasswordId = $userId;
        $this->showOnlyModal('showResetUserPasswordModal');
    }

    public function cancelResetUserPassword(): void
    {
        $this->showResetUserPasswordModal = false;
        $this->pendingResetUserPasswordId = null;
    }

    public function proceedResetUserPassword(UserPasswordResetService $passwordResetService): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingResetUserPasswordId === null) {
            $this->cancelResetUserPassword();

            return;
        }

        $user = User::query()->visibleTo(auth()->user())->findOrFail($this->pendingResetUserPasswordId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $temporaryPassword = $passwordResetService->reset($user, $actor);

        $this->cancelResetUserPassword();
        $this->revealGeneratedPassword($temporaryPassword);
    }

    public function selectAllDirectPermissions(): void
    {
        $this->ensureSuperAdminAccess();

        $this->selectedPermissions = Permission::query()
            ->orderBy('name')
            ->pluck('id')
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->reject(fn (int $permissionId): bool => in_array($permissionId, $this->inheritedPermissionIds, true))
            ->values()
            ->all();
    }

    public function clearAllDirectPermissions(): void
    {
        $this->ensureSuperAdminAccess();

        $this->selectedPermissions = [];
    }

    public function selectDirectPermissionGroup(string $groupKey): void
    {
        $this->ensureSuperAdminAccess();

        $this->selectedPermissions = collect([
            ...$this->selectedPermissions,
            ...$this->eligiblePermissionIdsForGroup($groupKey),
        ])
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->unique()
            ->values()
            ->all();
    }

    public function clearDirectPermissionGroup(string $groupKey): void
    {
        $this->ensureSuperAdminAccess();

        $groupIds = $this->eligiblePermissionIdsForGroup($groupKey);

        $this->selectedPermissions = collect($this->selectedPermissions)
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->reject(static fn (int $permissionId): bool => in_array($permissionId, $groupIds, true))
            ->values()
            ->all();
    }

    public function saveAccess(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->editingUserId === null) {
            throw ValidationException::withMessages([
                'user' => 'No user selected for access update.',
            ]);
        }

        $validated = $this->validate([
            'selectedRoles' => ['required', 'array', 'size:1'],
            'selectedRoles.*' => ['integer', Rule::exists('roles', 'id')],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ], [
            'selectedRoles.required' => 'Select one primary system role.',
            'selectedRoles.size' => 'Select exactly one primary system role.',
        ]);

        $user = User::query()->findOrFail($this->editingUserId);

        $roleNames = Role::query()
            ->whereIn('id', $validated['selectedRoles'])
            ->pluck('name')
            ->values()
            ->all();

        if ($user->isActive() && $user->hasRole('superadmin') && ! in_array('superadmin', $roleNames, true)) {
            $activeSuperAdminCount = User::query()
                ->where('status', 'active')
                ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'superadmin'))
                ->count();

            if ($activeSuperAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'selectedRoles' => 'Cannot remove the last superadmin role assignment.',
                ]);
            }
        }

        // Use batch operations for direct permissions (no N+1)
        $currentDirectPermissionIds = $user->permissions()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        $targetPermissionIds = collect($validated['selectedPermissions'])
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->diff($this->inheritedPermissionIds)
            ->values()
            ->all();

        $toAdd = array_diff($targetPermissionIds, $currentDirectPermissionIds);
        $toRemove = array_diff($currentDirectPermissionIds, $targetPermissionIds);

        app(BulkPermissionService::class)->assertUserDirectPermissionAssignmentAllowed(
            $user,
            array_values($toAdd),
            $roleNames[0],
            $roleNames[0] === 'admin' ? $user->scholarshipPosition() : null,
        );

        app(PrimaryRoleService::class)->replace($user, $roleNames[0], 'selectedRoles');

        $bulkPermissionService = app(BulkPermissionService::class);
        $userId = (int) $user->id;

        if ($toRemove !== []) {
            $bulkPermissionService->removeBulkUserDirectPermissions($userId, $toRemove);
        }

        if ($toAdd !== []) {
            $bulkPermissionService->assignBulkUserDirectPermissions($userId, $toAdd);
        }

        app(SecurityAuditService::class)->record(
            'authorization',
            'user_access_updated',
            auth()->user(),
            $user,
            [
                'roles' => $roleNames,
                'direct_permission_ids' => $targetPermissionIds,
            ],
        );

        $this->closeAccessModal();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveAccessPayload(array $payload): void
    {
        $this->ensureSuperAdminAccess();

        $this->editingUserId = (int) ($payload['id'] ?? 0);
        $this->editingUserName = (string) ($payload['name'] ?? '');
        $this->editingUserCode = (string) ($payload['userCode'] ?? '-');
        $this->editingUserEmail = (string) ($payload['email'] ?? '-');
        $this->editingUserStatus = (string) ($payload['status'] ?? 'active');
        $this->editingUserDepartment = (string) ($payload['department'] ?? '-');
        $this->selectedRoles = collect($payload['selectedRoles'] ?? [])
            ->map(static fn (mixed $value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();
        $this->selectedPermissions = collect($payload['selectedPermissions'] ?? [])
            ->map(static fn (mixed $value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();
        $this->syncInheritedPermissionIds();

        $this->showAccessModal = true;
        $this->saveAccess();
    }

    #[On('user-management-updated')]
    public function refreshDirectory(): void
    {
        $this->resetPage();
    }

    public function openAccountEditModal(int $userId): void
    {
        $this->ensureSuperAdminAccess();

        $user = User::query()
            ->visibleTo(auth()->user())
            ->with('roles:id,name')
            ->findOrFail($userId);

        $this->resetValidation();
        $this->accountUserId = $user->id;
        $this->accountName = (string) $user->name;
        $this->accountEmail = (string) ($user->email ?? '');
        $this->accountCode = (string) ($user->user_code ?? '');
        $this->accountDepartmentId = $user->department_id !== null ? (string) $user->department_id : '';
        $this->accountStatus = (string) ($user->status ?? 'active');
        $this->accountScholarshipPosition = (string) ($user->scholarship_position ?? '');
        $this->accountIsAdmin = $user->hasRole('admin');
        $this->showOnlyModal('showAccountModal');
    }

    public function closeAccountModal(): void
    {
        $this->showAccountModal = false;
        $this->accountUserId = null;
        $this->resetValidation();
    }

    public function saveAccount(): void
    {
        $this->ensureSuperAdminAccess();
        abort_unless($this->accountUserId !== null, 404);

        $user = User::query()
            ->visibleTo(auth()->user())
            ->findOrFail($this->accountUserId);

        $validated = $this->validate([
            'accountName' => ['required', 'string', 'max:255'],
            'accountEmail' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'accountCode' => ['required', 'string', 'max:50', Rule::unique('users', 'user_code')->ignore($user->id)],
            'accountDepartmentId' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'accountStatus' => ['required', Rule::in(['active', 'inactive'])],
            'accountScholarshipPosition' => ['nullable', Rule::in(['', 'scholar_head', 'scholar_assistant'])],
        ]);

        $user->update([
            'name' => trim($validated['accountName']),
            'email' => filled($validated['accountEmail']) ? trim((string) $validated['accountEmail']) : null,
            'user_code' => trim($validated['accountCode']),
            'department_id' => filled($validated['accountDepartmentId']) ? (int) $validated['accountDepartmentId'] : null,
            'status' => $validated['accountStatus'],
            'scholarship_position' => $user->hasRole('admin') && filled($validated['accountScholarshipPosition'])
                ? $validated['accountScholarshipPosition']
                : ($user->hasRole('admin') ? null : $user->scholarship_position),
        ]);

        app(SecurityAuditService::class)->record(
            category: 'admin',
            event: 'user_account_updated',
            description: "Updated account details for {$user->name}",
            actor: auth()->user(),
            subject: $user,
        );

        $this->closeAccountModal();
        $this->dispatch('toast', message: 'User account updated.', type: 'success');
    }

    public function confirmDeleteUser(int $userId): void
    {
        $this->ensureSuperAdminAccess();
        abort_if($userId === auth()->id(), 403, 'You cannot delete your own account.');

        User::query()->visibleTo(auth()->user())->findOrFail($userId);
        $this->pendingDeleteUserId = $userId;
        $this->showOnlyModal('showDeleteUserModal');
    }

    public function cancelDeleteUser(): void
    {
        $this->showDeleteUserModal = false;
        $this->pendingDeleteUserId = null;
    }

    public function proceedDeleteUser(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingDeleteUserId === null) {
            return;
        }

        abort_if($this->pendingDeleteUserId === auth()->id(), 403, 'You cannot delete your own account.');

        $user = User::query()
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', 'student'))
            ->findOrFail($this->pendingDeleteUserId);

        $name = $user->name;
        $user->delete();

        app(SecurityAuditService::class)->record(
            category: 'admin',
            event: 'user_account_deleted',
            description: "Deleted user account {$name}",
            actor: auth()->user(),
        );

        $this->cancelDeleteUser();
        $this->resetPage();
        $this->dispatch('toast', message: 'User account deleted.', type: 'success');
    }

    public function render(): View
    {
        $roles = Role::query()
            ->with('permissions:id')
            ->whereIn('name', PrimaryRoleService::PRIMARY_ROLES)
            ->orderBy('name')
            ->get(['id', 'name']);

        $permissions = Permission::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('livewire.user-access', [
            'users' => $this->usersQuery()->paginate($this->perPage),
            'roleOptions' => $roles->pluck('name', 'id')->toArray(),
            'permissionOptions' => $permissions->pluck('name', 'id')->toArray(),
            'permissionGroups' => app(PermissionMatrix::class)->groupedPermissions($permissions),
            'rolePermissionMap' => app(PermissionMatrix::class)->rolePermissionMap($roles),
            'roleFilterOptions' => $roles->reject(fn ($role): bool => $role->name === 'student')->pluck('name', 'name')->toArray(),
            'departmentOptions' => app(DepartmentDirectory::class)->options(),
        ]);
    }

    private function usersQuery(): Builder
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', 'student'))
            ->with(['department:id,name', 'roles:id,name', 'permissions:id,name'])
            ->withCount('permissions')
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->where(function (Builder $inner): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%');
                })
            )
            ->when(
                $this->statusFilter !== 'all',
                fn (Builder $query): Builder => $query->where('status', $this->statusFilter),
            )
            ->when(
                $this->roleFilter !== 'all',
                fn (Builder $query): Builder => $query->whereHas('roles', fn (Builder $roleQuery): Builder => $roleQuery->where('name', $this->roleFilter)),
            )
            ->orderBy('name');
    }

    private function resetEditState(): void
    {
        $this->editingUserId = null;
        $this->editingUserName = '';
        $this->editingUserCode = '';
        $this->editingUserEmail = '';
        $this->editingUserStatus = '';
        $this->editingUserDepartment = '';
        $this->selectedRoles = [];
        $this->selectedPermissions = [];
        $this->inheritedPermissionIds = [];
    }

    private function syncInheritedPermissionIds(): void
    {
        if ($this->selectedRoles === []) {
            $this->inheritedPermissionIds = [];

            return;
        }

        $this->inheritedPermissionIds = Role::query()
            ->with('permissions:id')
            ->whereIn('id', $this->selectedRoles)
            ->get()
            ->flatMap(fn (Role $role) => $role->permissions->pluck('id'))
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function eligiblePermissionIdsForGroup(string $groupKey): array
    {
        return Permission::query()
            ->where('name', 'like', $groupKey.'.%')
            ->pluck('id')
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->reject(fn (int $permissionId): bool => in_array($permissionId, $this->inheritedPermissionIds, true))
            ->values()
            ->all();
    }
}
