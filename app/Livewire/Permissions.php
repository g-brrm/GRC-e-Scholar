<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Services\BulkPermissionService;
use App\Services\SecurityAuditService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Title('Permissions')]
class Permissions extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use WithPagination;

    /** Embedded inside the combined Roles & Permissions module. */
    public bool $embedded = false;

    public string $search = '';

    public int $perPage = 10;

    public bool $showPermissionModal = false;

    public bool $isEditing = false;

    public ?int $editingPermissionId = null;

    public string $name = '';

    public string $guardName = 'web';

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedPermissionIds = [];

    public bool $showDeletePermissionModal = false;

    public ?int $pendingDeletePermissionId = null;

    public bool $showDeleteSelectedPermissionsModal = false;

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
        $this->selectedPermissionIds = $value ? $this->currentPermissionIds() : [];
    }

    public function updatedSelectedPermissionIds(): void
    {
        $currentIds = $this->currentPermissionIds();

        $this->selectedPermissionIds = array_values(array_intersect($this->selectedPermissionIds, $currentIds));
        $this->selectPage = count($currentIds) > 0 && count($this->selectedPermissionIds) === count($currentIds);
    }

    public function startCreatePermission(): void
    {
        $this->openCreateModal();
    }

    public function openCreateModal(): void
    {
        $this->ensureSuperAdminAccess();
        $this->resetForm();
        $this->showOnlyModal('showPermissionModal');
        $this->isEditing = false;
    }

    public function openEditModal(int $permissionId): void
    {
        $this->ensureSuperAdminAccess();

        $permission = Permission::query()->findOrFail($permissionId);

        $this->editingPermissionId = $permission->id;
        $this->isEditing = true;
        $this->showOnlyModal('showPermissionModal');
        $this->name = (string) $permission->name;
        $this->guardName = (string) $permission->guard_name;
    }

    public function closePermissionModal(): void
    {
        $this->ensureSuperAdminAccess();
        $this->showPermissionModal = false;
        $this->resetValidation();
    }

    public function savePermission(): void
    {
        $this->ensureSuperAdminAccess();
        $validated = $this->validate($this->rules(), $this->validationMessages());

        $permission = $this->editingPermissionId !== null
            ? Permission::query()->findOrFail($this->editingPermissionId)
            : new Permission;

        $permission->name = $validated['name'];
        $permission->guard_name = $validated['guardName'];
        $permission->save();

        $this->closePermissionModal();
        $this->resetForm();
        $this->resetPage();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function savePermissionPayload(array $payload): void
    {
        $this->ensureSuperAdminAccess();

        $permissionId = (int) ($payload['id'] ?? 0);

        $this->editingPermissionId = $permissionId > 0 ? $permissionId : null;
        $this->isEditing = $this->editingPermissionId !== null;
        $this->name = (string) ($payload['name'] ?? '');
        $this->guardName = (string) ($payload['guardName'] ?? 'web');

        $this->showOnlyModal('showPermissionModal');
        $this->savePermission();
    }

    public string $pendingDeletePermissionName = '';

    public int $pendingDeletePermissionRolesCount = 0;

    public bool $showBulkAssignRoleModal = false;

    public bool $showBulkRevokeRoleModal = false;

    public string $bulkTargetRoleId = '';

    public function openBulkAssignRoleModal(): void
    {
        $this->ensureSuperAdminAccess();
        if ($this->selectedPermissionIds === []) {
            return;
        }
        $this->bulkTargetRoleId = '';
        $this->resetValidation('bulkTargetRoleId');
        $this->showOnlyModal('showBulkAssignRoleModal');
    }

    public function cancelBulkAssignRole(): void
    {
        $this->showBulkAssignRoleModal = false;
        $this->bulkTargetRoleId = '';
    }

    public function confirmBulkAssignRole(): void
    {
        $this->ensureSuperAdminAccess();
        $validated = $this->validate([
            'bulkTargetRoleId' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $role = Role::query()->findOrFail((int) $validated['bulkTargetRoleId']);
        if ($role->name === 'superadmin') {
            $this->addError('bulkTargetRoleId', 'Superadmin permissions are protected and cannot be modified.');

            return;
        }
        $permissionIds = collect($this->selectedPermissionIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $attached = app(BulkPermissionService::class)->assignBulkRolePermissions(
            (int) $role->id,
            $permissionIds,
        );

        app(SecurityAuditService::class)->record(
            'rbac',
            'permissions_bulk_assigned',
            auth()->user(),
            $role,
            ['role' => $role->name, 'attached_count' => $attached],
        );

        $this->cancelBulkAssignRole();
        $this->clearSelection();
        $this->dispatch('toast', message: "{$attached} permission(s) assigned to '{$role->name}'.", type: 'success');
    }

    public function openBulkRevokeRoleModal(): void
    {
        $this->ensureSuperAdminAccess();
        if ($this->selectedPermissionIds === []) {
            return;
        }
        $this->bulkTargetRoleId = '';
        $this->resetValidation('bulkTargetRoleId');
        $this->showOnlyModal('showBulkRevokeRoleModal');
    }

    public function cancelBulkRevokeRole(): void
    {
        $this->showBulkRevokeRoleModal = false;
        $this->bulkTargetRoleId = '';
    }

    public function confirmBulkRevokeRole(): void
    {
        $this->ensureSuperAdminAccess();
        $validated = $this->validate([
            'bulkTargetRoleId' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $role = Role::query()->findOrFail((int) $validated['bulkTargetRoleId']);
        if ($role->name === 'superadmin') {
            $this->addError('bulkTargetRoleId', 'Superadmin permissions are protected and cannot be modified.');

            return;
        }

        $permissionIds = collect($this->selectedPermissionIds)
            ->map(static fn (mixed $id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        $removed = app(BulkPermissionService::class)->removeBulkRolePermissions(
            (int) $role->id,
            $permissionIds,
        );

        app(SecurityAuditService::class)->record(
            'rbac',
            'permissions_bulk_revoked',
            auth()->user(),
            $role,
            ['role' => $role->name, 'removed_count' => $removed],
        );

        $this->cancelBulkRevokeRole();
        $this->clearSelection();
        $this->dispatch('toast', message: "{$removed} permission(s) revoked from '{$role->name}'.", type: 'success');
    }

    public function deletePermission(int $permissionId): void
    {
        $this->ensureSuperAdminAccess();

        $permission = Permission::query()->findOrFail($permissionId);
        $name = $permission->name;
        $permission->delete();
        app(SecurityAuditService::class)->record(
            'rbac',
            'permission_deleted',
            auth()->user(),
            $permission,
            ['name' => $name],
        );
        $this->clearSelection();
        $this->resetPage();
        $this->dispatch('toast', message: "Permission '{$name}' deleted.", type: 'success');
    }

    public function confirmDeletePermission(int $permissionId): void
    {
        $this->ensureSuperAdminAccess();
        $permission = Permission::query()->withCount('roles')->findOrFail($permissionId);
        $this->pendingDeletePermissionId = $permission->id;
        $this->pendingDeletePermissionName = (string) $permission->name;
        $this->pendingDeletePermissionRolesCount = (int) $permission->roles_count;
        $this->showOnlyModal('showDeletePermissionModal');
    }

    public function confirmDeleteSelectedPermissions(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->selectedPermissionIds === []) {
            return;
        }

        $this->showOnlyModal('showDeleteSelectedPermissionsModal');
    }

    public function cancelDeletePermission(): void
    {
        $this->showDeletePermissionModal = false;
        $this->pendingDeletePermissionId = null;
        $this->pendingDeletePermissionName = '';
        $this->pendingDeletePermissionRolesCount = 0;
    }

    public function cancelDeleteSelectedPermissions(): void
    {
        $this->showDeleteSelectedPermissionsModal = false;
    }

    public function proceedDeletePermission(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingDeletePermissionId !== null) {
            $this->deletePermission($this->pendingDeletePermissionId);
        }

        $this->cancelDeletePermission();
    }

    public function proceedDeleteSelectedPermissions(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->selectedPermissionIds === []) {
            $this->cancelDeleteSelectedPermissions();

            return;
        }

        $deleted = Permission::query()->whereKey($this->selectedPermissionIds)->delete();

        $this->cancelDeleteSelectedPermissions();
        $this->clearSelection();
        $this->resetPage();
        $this->dispatch('toast', message: "{$deleted} permission(s) deleted.", type: 'success');
    }

    public function render(): View
    {
        return view('livewire.permissions', [
            'permissions' => $this->permissionsQuery()->paginate($this->perPage),
            'assignableRoles' => $this->showBulkAssignRoleModal
                ? Role::query()->whereNotIn('name', ['superadmin', 'scholarship_head', 'scholarship_assistant'])->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    private function permissionsQuery(): Builder
    {
        return Permission::query()
            ->with('roles:id,name')
            ->when(
                $this->search !== '',
                fn (Builder $query): Builder => $query->where(function (Builder $inner): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('guard_name', 'like', '%'.$this->search.'%');
                })
            )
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
                Rule::unique('permissions', 'name')
                    ->where(fn ($query) => $query->where('guard_name', $this->guardName))
                    ->ignore($this->editingPermissionId),
            ],
            'guardName' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.unique' => 'Permission name already exists for this guard.',
        ];
    }

    private function resetForm(): void
    {
        $this->editingPermissionId = null;
        $this->isEditing = false;
        $this->name = '';
        $this->guardName = 'web';
    }

    /**
     * @return array<int, int>
     */
    private function currentPermissionIds(): array
    {
        return $this->permissionsQuery()
            ->simplePaginate($this->perPage)
            ->getCollection()
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();
    }

    public function clearSelection(): void
    {
        $this->selectPage = false;
        $this->selectedPermissionIds = [];
    }
}
