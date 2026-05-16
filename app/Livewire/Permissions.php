<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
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
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public bool $showPermissionModal = false;

    public bool $isEditing = false;

    public ?int $editingPermissionId = null;

    public string $name = '';

    public string $guardName = 'web';

    public bool $showDeletePermissionModal = false;

    public ?int $pendingDeletePermissionId = null;

    public function mount(): void
    {
        $this->ensureSuperAdminAccess();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->ensureSuperAdminAccess();
        $this->resetForm();
        $this->showPermissionModal = true;
        $this->isEditing = false;
    }

    public function openEditModal(int $permissionId): void
    {
        $this->ensureSuperAdminAccess();

        $permission = Permission::query()->findOrFail($permissionId);

        $this->editingPermissionId = $permission->id;
        $this->isEditing = true;
        $this->showPermissionModal = true;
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

    public function deletePermission(int $permissionId): void
    {
        $this->ensureSuperAdminAccess();

        $permission = Permission::query()->findOrFail($permissionId);
        $permission->delete();
        $this->resetPage();
    }

    public function confirmDeletePermission(int $permissionId): void
    {
        $this->ensureSuperAdminAccess();
        $this->pendingDeletePermissionId = $permissionId;
        $this->showDeletePermissionModal = true;
    }

    public function cancelDeletePermission(): void
    {
        $this->showDeletePermissionModal = false;
        $this->pendingDeletePermissionId = null;
    }

    public function proceedDeletePermission(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingDeletePermissionId !== null) {
            $this->deletePermission($this->pendingDeletePermissionId);
        }

        $this->cancelDeletePermission();
    }

    public function render(): View
    {
        return view('livewire.permissions', [
            'permissions' => $this->permissionsQuery()->simplePaginate($this->perPage),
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
}
