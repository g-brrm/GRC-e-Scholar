<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

#[Title('User Access')]
class UserAccess extends Component
{
    use EnsuresSuperAdminAccess;
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public string $statusFilter = 'all';

    public string $roleFilter = 'all';

    public bool $showAccessModal = false;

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

    public function mount(): void
    {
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

    public function openEditModal(int $userId): void
    {
        $this->ensureSuperAdminAccess();

        $user = User::query()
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

        $this->showAccessModal = true;
    }

    public function closeAccessModal(): void
    {
        $this->ensureSuperAdminAccess();

        $this->showAccessModal = false;
        $this->resetValidation();
        $this->resetEditState();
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
            'selectedRoles' => ['required', 'array', 'min:1'],
            'selectedRoles.*' => ['integer', Rule::exists('roles', 'id')],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => ['integer', Rule::exists('permissions', 'id')],
        ], [
            'selectedRoles.required' => 'At least one role is required.',
        ]);

        $user = User::query()->findOrFail($this->editingUserId);

        $roleNames = Role::query()
            ->whereIn('id', $validated['selectedRoles'])
            ->pluck('name')
            ->values()
            ->all();

        if ($user->hasRole('superadmin') && ! in_array('superadmin', $roleNames, true)) {
            $superAdminCount = User::query()
                ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'superadmin'))
                ->count();

            if ($superAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'selectedRoles' => 'Cannot remove the last superadmin role assignment.',
                ]);
            }
        }

        $permissionNames = Permission::query()
            ->whereIn('id', $validated['selectedPermissions'])
            ->pluck('name')
            ->values()
            ->all();

        $user->syncRoles($roleNames);
        $user->syncPermissions($permissionNames);

        $this->closeAccessModal();
    }

    public function render(): View
    {
        return view('livewire.user-access', [
            'users' => $this->usersQuery()->simplePaginate($this->perPage),
            'roleOptions' => Role::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'permissionOptions' => Permission::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'roleFilterOptions' => Role::query()->orderBy('name')->pluck('name', 'name')->toArray(),
        ]);
    }

    private function usersQuery(): Builder
    {
        return User::query()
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
    }
}
