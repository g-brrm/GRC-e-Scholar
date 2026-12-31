<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Services\BulkPermissionService;
use App\Services\PrimaryRoleService;
use App\Services\SecurityAuditService;
use App\Support\CsvSanitizer;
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
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Roles')]
class Roles extends Component
{
    private const LEGACY_SCHOLARSHIP_ROLE_NAMES = ['scholarship_head', 'scholarship_assistant'];

    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    /** Embedded inside the combined Roles & Permissions module. */
    public bool $embedded = false;

    public string $search = '';

    public string $typeFilter = 'all';

    public string $assignmentFilter = 'all';

    public string $permissionFilter = 'all';

    public function hasActiveFilters(): bool
    {
        return trim($this->search) !== ''
            || $this->typeFilter !== 'all'
            || $this->assignmentFilter !== 'all'
            || $this->permissionFilter !== 'all';
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->typeFilter = 'all';
        $this->assignmentFilter = 'all';
        $this->permissionFilter = 'all';
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedTypeFilter(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedAssignmentFilter(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedPermissionFilter(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    #[On('open-create-role-modal')]
    public function handleOpenCreateRoleEvent(): void
    {
        $this->openCreateModal();
    }

    #[On('export-rbac-matrix')]
    public function handleExportRbacMatrixEvent(): StreamedResponse
    {
        return $this->exportRbacMatrix();
    }

    public int $perPage = 10;

    public bool $showRoleModal = false;

    public bool $isEditing = false;

    public ?int $editingRoleId = null;

    public string $name = '';

    public string $guardName = 'web';

    /** @var array<int, int> */
    public array $selectedPermissions = [];

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedRoleIds = [];

    public bool $showDeleteRoleModal = false;

    public ?int $pendingDeleteRoleId = null;

    public bool $showDeleteSelectedRolesModal = false;

    public function mount(): void
    {
        $this->ensureSuperAdminAccess();
    }

    public function updatedSearch(): void
    {
        $this->clearSelection();
        $this->resetPage();
    }

    public function updatedSelectPage(bool $value): void
    {
        $this->selectedRoleIds = $value ? $this->currentRoleIds() : [];
    }

    public function updatedSelectedRoleIds(): void
    {
        $currentIds = $this->currentRoleIds();

        $this->selectedRoleIds = array_values(array_intersect($this->selectedRoleIds, $currentIds));
        $this->selectPage = count($currentIds) > 0 && count($this->selectedRoleIds) === count($currentIds);
    }

    public function openCreateModal(): void
    {
        $this->ensureSuperAdminAccess();
        $this->resetForm();

        $this->showOnlyModal('showRoleModal');
        $this->isEditing = false;
    }

    public function openEditModal(int $roleId): void
    {
        $this->ensureSuperAdminAccess();

        $role = Role::query()->with('permissions:id')->findOrFail($roleId);

        if ($this->isRetiredLegacyRole($role->name)) {
            throw ValidationException::withMessages([
                'role' => 'Legacy scholarship roles are retired and cannot be edited.',
            ]);
        }

        $this->editingRoleId = $role->id;
        $this->isEditing = true;
        $this->showOnlyModal('showRoleModal');
        $this->name = (string) $role->name;
        $this->guardName = (string) $role->guard_name;
        $this->selectedPermissions = $role->permissions
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->values()
            ->all();
    }

    public function closeRoleModal(): void
    {
        $this->ensureSuperAdminAccess();
        $this->showRoleModal = false;
        $this->resetValidation();
    }

    public function selectAllPermissions(): void
    {
        $this->ensureSuperAdminAccess();

        $this->selectedPermissions = Permission::query()
            ->orderBy('name')
            ->pluck('id')
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->all();
    }

    public function unselectAllPermissions(): void
    {
        $this->ensureSuperAdminAccess();

        $this->selectedPermissions = [];
    }

    public function selectPermissionGroup(string $groupKey): void
    {
        $this->ensureSuperAdminAccess();

        $this->selectedPermissions = collect([
            ...$this->selectedPermissions,
            ...$this->permissionIdsForGroup($groupKey),
        ])
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->unique()
            ->values()
            ->all();
    }

    public function unselectPermissionGroup(string $groupKey): void
    {
        $this->ensureSuperAdminAccess();

        $groupIds = $this->permissionIdsForGroup($groupKey);

        $this->selectedPermissions = collect($this->selectedPermissions)
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->reject(static fn (int $permissionId): bool => in_array($permissionId, $groupIds, true))
            ->values()
            ->all();
    }

    public function saveRole(): void
    {
        $this->ensureSuperAdminAccess();

        $validated = $this->validate($this->rules(), $this->validationMessages());

        $role = $this->editingRoleId !== null
            ? Role::query()->findOrFail($this->editingRoleId)
            : new Role;

        if ($this->editingRoleId !== null && $this->isRetiredLegacyRole($role->name)) {
            throw ValidationException::withMessages([
                'role' => 'Legacy scholarship roles are retired and cannot be edited.',
            ]);
        }

        if ($this->editingRoleId !== null && $role->name === 'superadmin') {
            throw ValidationException::withMessages([
                'role' => 'The superadmin role is protected and cannot be renamed or modified.',
            ]);
        }

        $role->name = $validated['name'];
        $role->guard_name = $validated['guardName'];
        $role->save();

        app(BulkPermissionService::class)->syncRolePermissions(
            (int) $role->id,
            $validated['selectedPermissions'],
        );

        app(SecurityAuditService::class)->record(
            'rbac',
            $this->editingRoleId !== null ? 'role_updated' : 'role_created',
            auth()->user(),
            $role,
            ['name' => $role->name, 'permissions_count' => count($validated['selectedPermissions'])],
        );

        $this->closeRoleModal();
        $this->resetForm();
        $this->resetPage();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveRolePayload(array $payload): void
    {
        $this->ensureSuperAdminAccess();

        $roleId = (int) ($payload['id'] ?? 0);

        $this->editingRoleId = $roleId > 0 ? $roleId : null;
        $this->isEditing = $this->editingRoleId !== null;
        $this->name = (string) ($payload['name'] ?? '');
        $this->guardName = (string) ($payload['guardName'] ?? 'web');
        $this->selectedPermissions = collect($payload['selectedPermissions'] ?? [])
            ->map(static fn (mixed $value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();

        $this->showOnlyModal('showRoleModal');
        $this->saveRole();
    }

    public function deleteRole(int $roleId): void
    {
        $this->ensureSuperAdminAccess();

        $role = Role::query()->findOrFail($roleId);

        if ($role->name === 'superadmin') {
            throw ValidationException::withMessages([
                'role' => 'Superadmin role cannot be deleted.',
            ]);
        }

        if (in_array($role->name, PrimaryRoleService::PRIMARY_ROLES, true)) {
            throw ValidationException::withMessages([
                'role' => "Core system role '{$role->name}' cannot be deleted.",
            ]);
        }

        if ($this->isRetiredLegacyRole($role->name)) {
            throw ValidationException::withMessages([
                'role' => 'Legacy scholarship roles are retained without assignments or permissions.',
            ]);
        }

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => "Role '{$role->name}' cannot be deleted while users are still assigned to it.",
            ]);
        }

        $roleName = $role->name;
        $role->delete();
        app(SecurityAuditService::class)->record(
            'rbac',
            'role_deleted',
            auth()->user(),
            $role,
            ['name' => $roleName],
        );
        $this->clearSelection();
        $this->resetPage();
        $this->dispatch('toast', message: "Role '{$role->name}' deleted.", type: 'success');
    }

    public string $pendingDeleteRoleName = '';

    public int $pendingDeleteRoleUsersCount = 0;

    public bool $showBulkPermissionModal = false;

    public string $bulkPermissionMode = 'grant';

    public string $bulkPermissionId = '';

    public function exportSelectedRbacMatrix(): StreamedResponse
    {
        $this->ensureSuperAdminAccess();

        $ids = collect($this->selectedRoleIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $roles = Role::query()
            ->when($ids !== [], fn (Builder $query): Builder => $query->whereKey($ids))
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('name')
            ->get();

        return response()->streamDownload(function () use ($roles): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Role', 'Guard', 'Assigned Users', 'Permissions Count', 'Permissions']);

            foreach ($roles as $role) {
                fputcsv($stream, CsvSanitizer::row([
                    $role->name,
                    $role->guard_name,
                    $role->users_count,
                    $role->permissions->count(),
                    $role->permissions->pluck('name')->sort()->implode(', '),
                ]));
            }

            fclose($stream);
        }, 'rbac-matrix-selected.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function openBulkPermissionModal(string $mode = 'grant'): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->selectedRoleIds === []) {
            $this->addError('bulk', 'Select at least one role.');

            return;
        }

        $this->bulkPermissionMode = $mode === 'revoke' ? 'revoke' : 'grant';
        $this->bulkPermissionId = '';
        $this->resetValidation(['bulk', 'bulkPermissionId']);
        $this->showOnlyModal('showBulkPermissionModal');
    }

    public function cancelBulkPermission(): void
    {
        $this->showBulkPermissionModal = false;
        $this->bulkPermissionId = '';
        $this->resetValidation('bulkPermissionId');
    }

    public function confirmBulkPermission(): void
    {
        $this->ensureSuperAdminAccess();

        $validated = $this->validate([
            'bulkPermissionId' => ['required', 'integer', 'exists:permissions,id'],
        ]);

        $permission = Permission::query()->findOrFail((int) $validated['bulkPermissionId']);
        $ids = collect($this->selectedRoleIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $roles = Role::query()->whereKey($ids)->get();
        $bulkPermissionService = app(BulkPermissionService::class);
        $updated = 0;
        $skipped = 0;

        foreach ($roles as $role) {
            if ($role->name === 'superadmin' || $this->isRetiredLegacyRole($role->name)) {
                $skipped++;

                continue;
            }

            try {
                if ($this->bulkPermissionMode === 'revoke') {
                    $changed = $bulkPermissionService->removeBulkRolePermissions((int) $role->id, [(int) $permission->id]);
                } else {
                    $changed = $bulkPermissionService->assignBulkRolePermissions((int) $role->id, [(int) $permission->id]);
                }

                if ($changed > 0) {
                    $updated++;
                }
            } catch (ValidationException) {
                $skipped++;
            }
        }

        app(SecurityAuditService::class)->record(
            'rbac',
            $this->bulkPermissionMode === 'revoke' ? 'roles_bulk_permission_revoked' : 'roles_bulk_permission_granted',
            auth()->user(),
            $permission,
            [
                'permission' => $permission->name,
                'updated_count' => $updated,
                'skipped_count' => $skipped,
            ],
        );

        $verb = $this->bulkPermissionMode === 'revoke' ? 'revoked from' : 'granted to';
        $suffix = $skipped > 0 ? " ({$skipped} protected/ineligible skipped)" : '';
        $this->cancelBulkPermission();
        $this->clearSelection();
        $this->dispatch('toast', message: "Permission '{$permission->name}' {$verb} {$updated} role(s){$suffix}.", type: 'success');
    }

    public function exportRbacMatrix(): StreamedResponse
    {
        $this->ensureSuperAdminAccess();

        $roles = Role::query()
            ->with('permissions:id,name')
            ->withCount('users')
            ->orderBy('name')
            ->get();

        return response()->streamDownload(function () use ($roles): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Role', 'Guard', 'Assigned Users', 'Permissions Count', 'Permissions']);

            foreach ($roles as $role) {
                fputcsv($stream, CsvSanitizer::row([
                    $role->name,
                    $role->guard_name,
                    $role->users_count,
                    $role->permissions->count(),
                    $role->permissions->pluck('name')->sort()->implode(', '),
                ]));
            }

            fclose($stream);
        }, 'rbac-roles-matrix.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function confirmDeleteRole(int $roleId): void
    {
        $this->ensureSuperAdminAccess();
        $role = Role::query()->withCount('users')->findOrFail($roleId);
        $this->pendingDeleteRoleId = $role->id;
        $this->pendingDeleteRoleName = (string) $role->name;
        $this->pendingDeleteRoleUsersCount = (int) $role->users_count;
        $this->showOnlyModal('showDeleteRoleModal');
    }

    public function confirmDeleteSelectedRoles(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->selectedRoleIds === []) {
            return;
        }

        $this->showOnlyModal('showDeleteSelectedRolesModal');
    }

    public function cancelDeleteRole(): void
    {
        $this->showDeleteRoleModal = false;
        $this->pendingDeleteRoleId = null;
        $this->pendingDeleteRoleName = '';
        $this->pendingDeleteRoleUsersCount = 0;
    }

    public function cancelDeleteSelectedRoles(): void
    {
        $this->showDeleteSelectedRolesModal = false;
    }

    public function proceedDeleteRole(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingDeleteRoleId !== null) {
            $this->deleteRole($this->pendingDeleteRoleId);
        }

        $this->cancelDeleteRole();
    }

    public function proceedDeleteSelectedRoles(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->selectedRoleIds === []) {
            $this->cancelDeleteSelectedRoles();

            return;
        }

        $deleted = Role::query()
            ->whereKey($this->selectedRoleIds)
            ->whereNotIn('name', [...PrimaryRoleService::PRIMARY_ROLES, ...self::LEGACY_SCHOLARSHIP_ROLE_NAMES])
            ->whereDoesntHave('users')
            ->delete();

        $this->cancelDeleteSelectedRoles();
        $this->clearSelection();
        $this->resetPage();
        $this->dispatch('toast', message: "{$deleted} role(s) deleted.", type: 'success');
    }

    public function render(): View
    {
        $permissions = Permission::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('livewire.roles', [
            'roles' => $this->rolesQuery()->paginate($this->perPage),
            'permissionOptions' => $permissions->pluck('name', 'id')->toArray(),
            'permissionGroups' => app(PermissionMatrix::class)->groupedPermissions($permissions),
        ]);
    }

    private function rolesQuery(): Builder
    {
        return Role::query()
            ->with(['permissions:id,name', 'users:id,name'])
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->where(function (Builder $inner): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('guard_name', 'like', '%'.$this->search.'%');
                })
            )
            ->when($this->typeFilter === 'primary', fn (Builder $q): Builder => $q->whereIn('name', PrimaryRoleService::PRIMARY_ROLES))
            ->when($this->typeFilter === 'retired', fn (Builder $q): Builder => $q->whereIn('name', self::LEGACY_SCHOLARSHIP_ROLE_NAMES))
            ->when($this->typeFilter === 'custom', fn (Builder $q): Builder => $q->whereNotIn('name', [...PrimaryRoleService::PRIMARY_ROLES, ...self::LEGACY_SCHOLARSHIP_ROLE_NAMES]))
            ->when($this->assignmentFilter === 'assigned', fn (Builder $q): Builder => $q->has('users'))
            ->when($this->assignmentFilter === 'unassigned', fn (Builder $q): Builder => $q->doesntHave('users'))
            ->when($this->permissionFilter === 'with', fn (Builder $q): Builder => $q->has('permissions'))
            ->when($this->permissionFilter === 'without', fn (Builder $q): Builder => $q->doesntHave('permissions'))
            ->orderBy('name');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9][a-zA-Z0-9._\-\s]*$/',
                Rule::unique('roles', 'name')
                    ->where(fn ($query) => $query->where('guard_name', $this->guardName))
                    ->ignore($this->editingRoleId),
            ],
            'guardName' => ['required', 'string', 'max:255'],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.unique' => 'Role name already exists for this guard.',
            'name.regex' => 'Role name may only contain letters, numbers, spaces, dots, underscores, and hyphens.',
        ];
    }

    private function resetForm(): void
    {
        $this->editingRoleId = null;
        $this->isEditing = false;
        $this->name = '';
        $this->guardName = 'web';
        $this->selectedPermissions = [];
    }

    /**
     * @return array<int, int>
     */
    private function currentRoleIds(): array
    {
        return $this->rolesQuery()
            ->simplePaginate($this->perPage)
            ->getCollection()
            ->reject(fn (Role $role): bool => in_array($role->name, ['superadmin', ...PrimaryRoleService::PRIMARY_ROLES, ...self::LEGACY_SCHOLARSHIP_ROLE_NAMES], true))
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->values()
            ->all();
    }

    public function clearSelection(): void
    {
        $this->selectPage = false;
        $this->selectedRoleIds = [];
    }

    /**
     * @return array<int, int>
     */
    private function permissionIdsForGroup(string $groupKey): array
    {
        return Permission::query()
            ->where('name', 'like', $groupKey.'.%')
            ->pluck('id')
            ->map(static fn (mixed $permissionId): int => (int) $permissionId)
            ->all();
    }

    private function isRetiredLegacyRole(string $roleName): bool
    {
        return in_array($roleName, self::LEGACY_SCHOLARSHIP_ROLE_NAMES, true);
    }
}
