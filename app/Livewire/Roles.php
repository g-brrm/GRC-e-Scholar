<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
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
    use EnsuresSuperAdminAccess;
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public bool $showRoleModal = false;

    public bool $isEditing = false;

    public ?int $editingRoleId = null;

    public string $name = '';

    public string $guardName = 'web';

    /** @var array<int, int> */
    public array $selectedPermissions = [];

    public bool $showDeleteRoleModal = false;

    public ?int $pendingDeleteRoleId = null;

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

        $this->showRoleModal = true;
        $this->isEditing = false;
    }

    public function openEditModal(int $roleId): void
    {
        $this->ensureSuperAdminAccess();

        $role = Role::query()->with('permissions:id')->findOrFail($roleId);

        $this->editingRoleId = $role->id;
        $this->isEditing = true;
        $this->showRoleModal = true;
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

    public function saveRole(): void
    {
        $this->ensureSuperAdminAccess();

        $validated = $this->validate($this->rules(), $this->validationMessages());

        $role = $this->editingRoleId !== null
            ? Role::query()->findOrFail($this->editingRoleId)
            : new Role;

        $role->name = $validated['name'];
        $role->guard_name = $validated['guardName'];
        $role->save();
        $role->syncPermissions($validated['selectedPermissions']);

        $this->closeRoleModal();
        $this->resetForm();
        $this->resetPage();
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

        $role->delete();
        $this->resetPage();
    }

    public function confirmDeleteRole(int $roleId): void
    {
        $this->ensureSuperAdminAccess();
        $this->pendingDeleteRoleId = $roleId;
        $this->showDeleteRoleModal = true;
    }

    public function cancelDeleteRole(): void
    {
        $this->showDeleteRoleModal = false;
        $this->pendingDeleteRoleId = null;
    }

    public function proceedDeleteRole(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingDeleteRoleId !== null) {
            $this->deleteRole($this->pendingDeleteRoleId);
        }

        $this->cancelDeleteRole();
    }

    public function render(): View
    {
        return view('livewire.roles', [
            'roles' => $this->rolesQuery()->simplePaginate($this->perPage),
            'permissionOptions' => Permission::query()
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray(),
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
}
