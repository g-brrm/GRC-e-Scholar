<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;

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

    public function deletePermission(int $permissionId): void
    {
        $this->ensureSuperAdminAccess();

        $permission = Permission::query()->findOrFail($permissionId);
        $permission->delete();
        $this->clearSelection();
        $this->resetPage();
    }

    public function confirmDeletePermission(int $permissionId): void
    {
        $this->ensureSuperAdminAccess();
        $this->pendingDeletePermissionId = $permissionId;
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

        Permission::query()->whereKey($this->selectedPermissionIds)->delete();

        $this->cancelDeleteSelectedPermissions();
        $this->clearSelection();
        $this->resetPage();
    }

    public function render(): View
    {
        return view('livewire.permissions', [
            'permissions' => $this->permissionsQuery()->paginate($this->perPage),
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

    private function clearSelection(): void
    {
        $this->selectPage = false;
        $this->selectedPermissionIds = [];
    }
}
