<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Services\BulkPermissionService;
use App\Support\PermissionMatrix;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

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

        $role->name = $validated['name'];
        $role->guard_name = $validated['guardName'];
        $role->save();

        app(BulkPermissionService::class)->syncRolePermissions(
            (int) $role->id,
            $validated['selectedPermissions'],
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

        if ($this->isRetiredLegacyRole($role->name)) {
            throw ValidationException::withMessages([
                'role' => 'Legacy scholarship roles are retained without assignments or permissions.',
            ]);
        }

        $role->delete();
        $this->clearSelection();
        $this->resetPage();
    }

    public function confirmDeleteRole(int $roleId): void
    {
        $this->ensureSuperAdminAccess();
        $this->pendingDeleteRoleId = $roleId;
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

        Role::query()
            ->whereKey($this->selectedRoleIds)
            ->whereNotIn('name', ['superadmin', ...self::LEGACY_SCHOLARSHIP_ROLE_NAMES])
            ->delete();

        $this->cancelDeleteSelectedRoles();
        $this->clearSelection();
        $this->resetPage();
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
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();
    }

    private function clearSelection(): void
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
