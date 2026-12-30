<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Livewire\Concerns\RevealsGeneratedPassword;
use App\Models\User;
use App\Services\DepartmentDirectory;
use App\Services\PrimaryRoleService;
use App\Services\SecurityAuditService;
use App\Services\UserEmailResetService;
use App\Services\UserPasswordResetService;
use App\Support\CsvSanitizer;
use App\Support\UserPasswordGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Administrators')]
class Administrators extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use HandlesFilterDropdowns;
    use RevealsGeneratedPassword;
    use WithPagination;

    public bool $embedded = false;

    public bool $actionsOnly = false;

    private const ADMIN_ROLES = ['superadmin', 'admin', 'department_head'];

    public string $search = '';

    public int $perPage = 10;

    public string $statusFilter = 'all';

    public string $roleFilter = 'all';

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedAdministratorIds = [];

    public bool $showAdminModal = false;

    public bool $showUserManagementModal = false;

    public string $activeUserManagementModule = '';

    public bool $isEditing = false;

    public ?int $editingUserId = null;

    public string $firstName = '';

    public string $middleName = '';

    public string $lastName = '';

    public string $email = '';

    public string $userCode = '';

    public string $departmentId = '';

    public string $status = 'active';

    /** @var array<int, int> Legacy payload compatibility only. */
    public array $selectedRoles = [];

    public string $selectedRole = '';

    public string $scholarshipPosition = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $showDeleteAdministratorModal = false;

    public ?int $pendingDeleteAdministratorId = null;

    public bool $showResetAdministratorPasswordModal = false;

    public ?int $pendingResetAdministratorPasswordId = null;

    public bool $showResetAdministratorEmailModal = false;

    public ?int $pendingResetAdministratorEmailId = null;

    public bool $showBulkDeactivateAdministratorsModal = false;

    public bool $showBulkDepartmentModal = false;

    public string $bulkDepartmentId = '';

    public bool $showDeleteSelectedAdministratorsModal = false;

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->ensurePermissionAccess('users.admins.manage');
    }

    public function openUserManagementModule(string $module): void
    {
        $this->ensureSuperAdminAccess();
        abort_unless(in_array($module, ['employees', 'user-access'], true), 404);

        $this->activeUserManagementModule = $module;
        $this->showUserManagementModal = true;
    }

    public function closeUserManagementModule(): void
    {
        $this->showUserManagementModal = false;
        $this->activeUserManagementModule = '';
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

    public function updatedSelectedRole(string $value): void
    {
        $roleId = (int) $value;
        $this->selectedRoles = $roleId > 0 ? [$roleId] : [];

        if (Role::query()->whereKey($roleId)->value('name') !== 'admin') {
            $this->scholarshipPosition = '';
        }
    }

    public function updatedSelectPage(bool $value): void
    {
        $this->selectedAdministratorIds = $value ? $this->currentAdministratorIds() : [];
    }

    public function updatedSelectedAdministratorIds(): void
    {
        $currentIds = $this->currentAdministratorIds();
        $this->selectedAdministratorIds = array_values(array_intersect($this->selectedAdministratorIds, $currentIds));
        $this->selectPage = count($currentIds) > 0 && count($this->selectedAdministratorIds) === count($currentIds);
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

    public function openCreateModal(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');
        $this->resetForm();
        $this->userCode = User::generateEmployeeCode();
        $this->showOnlyModal('showAdminModal');
        $this->isEditing = false;
    }

    public function openEditModal(int $userId): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        $user = User::query()
            ->visibleTo(auth()->user())
            ->with('roles:id,name')
            ->findOrFail($userId);

        $this->editingUserId = $user->id;
        $this->isEditing = true;
        $this->showOnlyModal('showAdminModal');
        $this->firstName = (string) $user->first_name;
        $this->middleName = (string) ($user->middle_name ?? '');
        $this->lastName = (string) $user->last_name;
        $this->email = (string) ($user->email ?? '');
        $this->userCode = (string) ($user->user_code ?? '');
        $canonicalDepartmentId = $user->department_id === null
            ? null
            : app(DepartmentDirectory::class)->canonicalDepartmentIdFor((int) $user->department_id);
        $this->departmentId = $canonicalDepartmentId === null ? '' : (string) $canonicalDepartmentId;
        $this->status = (string) ($user->status ?? 'active');
        $this->selectedRoles = $user->roles
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->values()
            ->all();
        $this->selectedRole = (string) ($this->selectedRoles[0] ?? '');
        $this->scholarshipPosition = (string) ($user->scholarship_position ?? '');
    }

    public function closeAdminModal(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');
        $this->showAdminModal = false;
        $this->resetValidation();
        $this->resetForm();
    }

    public function saveAdministrator(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');
        $validated = $this->validate($this->rules(), $this->validationMessages());

        if (filled($validated['departmentId'])) {
            $validated['departmentId'] = (string) (app(DepartmentDirectory::class)->canonicalDepartmentIdFor((int) $validated['departmentId']) ?? '');
        }

        if (count($this->selectedRoles) > 1) {
            throw ValidationException::withMessages([
                'selectedRole' => 'Select exactly one primary system role.',
            ]);
        }

        $roleNames = Role::query()
            ->whereKey((int) $validated['selectedRole'])
            ->whereIn('name', self::ADMIN_ROLES)
            ->pluck('name')
            ->values()
            ->all();

        if ($roleNames === []) {
            throw ValidationException::withMessages([
                'selectedRole' => 'Select one valid administrator role.',
            ]);
        }

        $roleName = $roleNames[0];

        if ($roleName !== 'admin' && filled($validated['scholarshipPosition'])) {
            throw ValidationException::withMessages([
                'scholarshipPosition' => 'A scholarship position can only be assigned to an Admin account.',
            ]);
        }

        $user = $this->editingUserId !== null
            ? User::query()->visibleTo(auth()->user())->findOrFail($this->editingUserId)
            : new User;

        $activeSuperAdminCount = User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'superadmin'))
            ->count();
        $currentlySuperAdmin = $this->isEditing && $user->hasRole('superadmin');
        $currentlyActiveSuperAdmin = $currentlySuperAdmin && $user->isActive();

        if ($this->isEditing && $user->isProtectedSuperAdmin() && ! in_array('superadmin', $roleNames, true)) {
            throw ValidationException::withMessages([
                'selectedRole' => 'The protected superadmin account cannot be demoted.',
            ]);
        }

        if (in_array('superadmin', $roleNames, true) && ! $currentlySuperAdmin && User::superAdminCount() >= User::MAX_SUPERADMINS) {
            throw ValidationException::withMessages([
                'selectedRole' => 'Maximum of 3 superadmin accounts allowed (1 protected + 2 promoted).',
            ]);
        }

        if ($this->isEditing && $user->isProtectedSuperAdmin() && $validated['status'] === 'inactive') {
            throw ValidationException::withMessages([
                'status' => 'The protected superadmin account cannot be deactivated.',
            ]);
        }

        if ($currentlyActiveSuperAdmin && ! in_array('superadmin', $roleNames, true) && $activeSuperAdminCount <= 1) {
            $message = 'Cannot remove the last superadmin role assignment.';

            throw ValidationException::withMessages([
                'selectedRole' => $message,
            ]);
        }

        if (
            $validated['status'] === 'inactive'
            && in_array('superadmin', $roleNames, true)
            && (($currentlyActiveSuperAdmin && $activeSuperAdminCount <= 1) || (! $currentlySuperAdmin && $activeSuperAdminCount === 0))
        ) {
            throw ValidationException::withMessages([
                'status' => 'The system must keep at least one active superadmin account.',
            ]);
        }

        $user->fill([
            'first_name' => trim($validated['firstName']),
            'middle_name' => $this->nullableString($validated['middleName']),
            'last_name' => trim($validated['lastName']),
            'name' => trim(implode(' ', array_filter([
                trim($validated['firstName']),
                $this->nullableString($validated['middleName']),
                trim($validated['lastName']),
            ]))),
            'email' => $this->nullableString($validated['email']),
            'user_code' => trim($validated['userCode']),
            'department_id' => filled($validated['departmentId']) ? (int) $validated['departmentId'] : null,
            'status' => $validated['status'],
            'scholarship_position' => $roleName === 'admin'
                ? $this->nullableString($validated['scholarshipPosition'])
                : null,
        ]);

        if (! $this->isEditing) {
            $user->email_verified_at = null;
            $user->onboarding_completed_at = null;
            if (empty($validated['password'])) {
                $validated['password'] = UserPasswordGenerator::generate($validated['lastName'], $validated['userCode']);
            }
        }

        if (filled($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $generatedPassword = ! $this->isEditing && empty($this->password) ? $validated['password'] : null;

        $user->save();

        app(PrimaryRoleService::class)->replace($user, $roleName);

        app(SecurityAuditService::class)->record(
            'user_management',
            $this->isEditing ? 'user_updated' : 'user_created',
            auth()->user(),
            $user,
            ['roles' => [$roleName], 'scholarship_position' => $user->scholarship_position],
        );

        $this->closeAdminModal();

        if ($generatedPassword !== null) {
            $this->revealGeneratedPassword($generatedPassword);
        }

        $this->resetPage();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveAdministratorPayload(array $payload): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        $userId = (int) ($payload['id'] ?? 0);

        $this->editingUserId = $userId > 0 ? $userId : null;
        $this->isEditing = $this->editingUserId !== null;
        $this->firstName = (string) ($payload['firstName'] ?? '');
        $this->middleName = (string) ($payload['middleName'] ?? '');
        $this->lastName = (string) ($payload['lastName'] ?? '');
        $this->email = (string) ($payload['email'] ?? '');
        $this->userCode = (string) ($payload['userCode'] ?? '');
        $this->departmentId = filled($payload['departmentId'] ?? null) ? (string) $payload['departmentId'] : '';
        $this->status = (string) ($payload['status'] ?? 'active');
        $payloadRoles = collect($payload['selectedRoles'] ?? [])
            ->map(static fn (mixed $value): int => (int) $value)
            ->filter(static fn (int $value): bool => $value > 0)
            ->values()
            ->all();
        $payloadRole = (int) ($payload['selectedRole'] ?? 0);
        $this->selectedRoles = $payloadRoles !== [] ? $payloadRoles : ($payloadRole > 0 ? [$payloadRole] : []);
        $this->selectedRole = count($this->selectedRoles) === 1 ? (string) $this->selectedRoles[0] : '';
        $this->scholarshipPosition = (string) ($payload['scholarshipPosition'] ?? '');
        $this->password = (string) ($payload['password'] ?? '');
        $this->password_confirmation = (string) ($payload['passwordConfirmation'] ?? '');

        $this->showOnlyModal('showAdminModal');
        $this->saveAdministrator();
    }

    public function confirmResetAdministratorPassword(int $userId): void
    {
        $this->ensurePermissionAccess('users.admins.manage');
        $this->administratorQuery()->findOrFail($userId);
        $this->pendingResetAdministratorPasswordId = $userId;
        $this->showOnlyModal('showResetAdministratorPasswordModal');
    }

    public function cancelResetAdministratorPassword(): void
    {
        $this->showResetAdministratorPasswordModal = false;
        $this->pendingResetAdministratorPasswordId = null;
    }

    public function proceedResetAdministratorPassword(UserPasswordResetService $passwordResetService): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        if ($this->pendingResetAdministratorPasswordId === null) {
            $this->cancelResetAdministratorPassword();

            return;
        }

        $administrator = $this->administratorQuery()->findOrFail($this->pendingResetAdministratorPasswordId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $temporaryPassword = $passwordResetService->reset($administrator, $actor);

        $this->cancelResetAdministratorPassword();
        $this->revealGeneratedPassword($temporaryPassword);
    }

    public function confirmResetAdministratorEmail(int $userId): void
    {
        $this->ensurePermissionAccess('users.admins.manage');
        $administrator = $this->administratorQuery()->with('roles:id,name')->findOrFail($userId);

        if ($administrator->isProtectedSuperAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'The protected superadmin email cannot be reset here.',
            ]);
        }

        $this->pendingResetAdministratorEmailId = $userId;
        $this->showOnlyModal('showResetAdministratorEmailModal');
    }

    public function cancelResetAdministratorEmail(): void
    {
        $this->showResetAdministratorEmailModal = false;
        $this->pendingResetAdministratorEmailId = null;
    }

    public function proceedResetAdministratorEmail(UserEmailResetService $emailResetService): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        if ($this->pendingResetAdministratorEmailId === null) {
            $this->cancelResetAdministratorEmail();

            return;
        }

        $administrator = $this->administratorQuery()->with('roles:id,name')->findOrFail($this->pendingResetAdministratorEmailId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $emailResetService->reset($administrator, $actor);

        $this->cancelResetAdministratorEmail();
        $this->dispatch('toast', message: "Email reset for {$administrator->name}. They will be prompted to set and verify a new email on next login.", type: 'success');
    }

    public function deleteAdministrator(int $userId): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        $user = $this->administratorForDeletion($userId);

        $user->delete();
        app(SecurityAuditService::class)->record(
            'user_management',
            'user_deleted',
            auth()->user(),
            $user,
        );
        $this->resetPage();
    }

    public function confirmDeleteAdministrator(int $userId): void
    {
        $this->ensurePermissionAccess('users.admins.manage');
        $this->administratorForDeletion($userId);
        $this->pendingDeleteAdministratorId = $userId;
        $this->showOnlyModal('showDeleteAdministratorModal');
    }

    public function cancelDeleteAdministrator(): void
    {
        $this->showDeleteAdministratorModal = false;
        $this->pendingDeleteAdministratorId = null;
    }

    public function proceedDeleteAdministrator(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        if ($this->pendingDeleteAdministratorId !== null) {
            $this->deleteAdministrator($this->pendingDeleteAdministratorId);
        }

        $this->cancelDeleteAdministrator();
    }

    public function confirmDeleteSelectedAdministrators(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        if ($this->selectedAdministratorIds === []) {
            return;
        }

        $this->showOnlyModal('showDeleteSelectedAdministratorsModal');
    }

    public function cancelDeleteSelectedAdministrators(): void
    {
        $this->showDeleteSelectedAdministratorsModal = false;
    }

    public function proceedDeleteSelectedAdministrators(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        if ($this->selectedAdministratorIds === []) {
            $this->cancelDeleteSelectedAdministrators();

            return;
        }

        $deletableIds = User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', self::ADMIN_ROLES))
            ->whereKey($this->selectedAdministratorIds)
            ->whereKeyNot(auth()->id())
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->where('name', 'superadmin'))
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($deletableIds !== []) {
            User::query()->whereKey($deletableIds)->delete();
            app(SecurityAuditService::class)->record(
                'user_management',
                'users_bulk_deleted',
                auth()->user(),
                context: ['user_ids' => $deletableIds],
            );
        }

        $this->clearSelection();
        $this->cancelDeleteSelectedAdministrators();
        $this->resetPage();
    }

    public function selectedHasActive(): bool
    {
        if ($this->selectedAdministratorIds === []) {
            return false;
        }

        return $this->administratorQuery()
            ->whereKey($this->selectedAdministratorIds)
            ->where('status', 'active')
            ->exists();
    }

    public function selectedHasInactive(): bool
    {
        if ($this->selectedAdministratorIds === []) {
            return false;
        }

        return $this->administratorQuery()
            ->whereKey($this->selectedAdministratorIds)
            ->where('status', '!=', 'active')
            ->exists();
    }

    public function confirmBulkDeactivateAdministrators(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        if ($this->selectedAdministratorIds === []) {
            $this->addError('bulk', 'Select at least one administrator.');

            return;
        }

        $this->resetValidation('bulk');
        $this->showBulkDeactivateAdministratorsModal = true;
    }

    public function cancelBulkDeactivateAdministrators(): void
    {
        $this->showBulkDeactivateAdministratorsModal = false;
    }

    public function proceedBulkDeactivateAdministrators(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');
        $this->showBulkDeactivateAdministratorsModal = false;
        $this->bulkSetAdministratorStatus('inactive');
    }

    public function bulkSetAdministratorStatus(string $status): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        if (! in_array($status, ['active', 'inactive'], true)) {
            return;
        }

        $ids = collect($this->selectedAdministratorIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one administrator.');

            return;
        }

        $users = $this->administratorQuery()
            ->whereKey($ids)
            ->with('roles:id,name')
            ->get()
            ->reject(fn (User $user): bool => $user->id === auth()->id() || $user->isProtectedSuperAdmin() || $user->hasRole('superadmin'));

        if ($users->isEmpty()) {
            $this->addError('bulk', 'No eligible administrators selected.');

            return;
        }

        DB::transaction(function () use ($users, $status): void {
            foreach ($users as $user) {
                $user->update(['status' => $status]);
                app(SecurityAuditService::class)->record(
                    'user_management',
                    'user_bulk_status_updated',
                    auth()->user(),
                    $user,
                    ['status' => $status],
                );
            }
        });

        $count = $users->count();
        $skipped = count($ids) - $count;
        $this->clearSelection();
        $this->resetValidation('bulk');
        $verb = $status === 'active' ? 'activated' : 'deactivated';
        $suffix = $skipped > 0 ? " ({$skipped} protected/ineligible skipped)" : '';
        $this->dispatch('toast', message: "{$count} administrator(s) {$verb}{$suffix}.", type: 'success');
    }

    public function openBulkDepartmentModal(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        if ($this->selectedAdministratorIds === []) {
            $this->addError('bulk', 'Select at least one administrator.');

            return;
        }

        $this->bulkDepartmentId = '';
        $this->resetValidation(['bulk', 'bulkDepartmentId']);
        $this->showBulkDepartmentModal = true;
    }

    public function cancelBulkDepartment(): void
    {
        $this->showBulkDepartmentModal = false;
        $this->bulkDepartmentId = '';
    }

    public function confirmBulkDepartment(): void
    {
        $this->ensurePermissionAccess('users.admins.manage');

        $validated = $this->validate([
            'bulkDepartmentId' => ['required', 'integer', 'exists:departments,id'],
        ]);

        $ids = collect($this->selectedAdministratorIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = $this->administratorQuery()
            ->whereKey($ids)
            ->get()
            ->reject(fn (User $user): bool => $user->isProtectedSuperAdmin());

        if ($users->isEmpty()) {
            $this->cancelBulkDepartment();
            $this->addError('bulk', 'No eligible administrators selected.');

            return;
        }

        DB::transaction(function () use ($users, $validated): void {
            foreach ($users as $user) {
                $user->update(['department_id' => (int) $validated['bulkDepartmentId']]);
            }
        });

        $count = $users->count();
        app(SecurityAuditService::class)->record(
            'user_management',
            'users_bulk_department_updated',
            auth()->user(),
            null,
            ['count' => $count, 'department_id' => (int) $validated['bulkDepartmentId'], 'scope' => 'administrators'],
        );

        $this->cancelBulkDepartment();
        $this->clearSelection();
        $this->dispatch('toast', message: "Department updated for {$count} administrator(s).", type: 'success');
    }

    public function exportSelectedAdministrators(): StreamedResponse
    {
        $this->ensurePermissionAccess('users.admins.manage');

        $ids = collect($this->selectedAdministratorIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = $this->administratorsQuery()
            ->when($ids !== [], fn (Builder $query): Builder => $query->whereKey($ids))
            ->get(['users.id', 'users.user_code', 'users.name', 'users.email', 'users.department_id', 'users.status']);

        return response()->streamDownload(function () use ($users): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['Employee ID', 'Name', 'Email', 'Department', 'Role', 'Status']);

            foreach ($users as $u) {
                fputcsv($stream, CsvSanitizer::row([
                    $u->user_code,
                    $u->name,
                    $u->email,
                    $u->department?->name ?? '',
                    $u->roles->pluck('name')->implode(', '),
                    $u->status,
                ]));
            }

            fclose($stream);
        }, 'administrators-selected.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(): View
    {
        return view('livewire.administrators', [
            'administrators' => $this->administratorsQuery()->paginate($this->perPage),
            'departmentOptions' => app(DepartmentDirectory::class)->options(),
            'roleOptions' => Role::query()
                ->whereIn('name', self::ADMIN_ROLES)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray(),
        ]);
    }

    private function administratorsQuery(): Builder
    {
        return $this->administratorQuery()
            ->with(['department:id,name', 'roles:id,name'])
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

    private function administratorForDeletion(int $userId): User
    {
        $user = $this->administratorQuery()
            ->with('roles:id,name')
            ->findOrFail($userId);

        if ($user->id === auth()->id()) {
            throw ValidationException::withMessages([
                'administrator' => 'You cannot delete your own account.',
            ]);
        }

        if ($user->hasRole('superadmin')) {
            throw ValidationException::withMessages([
                'administrator' => 'Superadmin account cannot be deleted here.',
            ]);
        }

        return $user;
    }

    private function administratorQuery(): Builder
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', fn (Builder $query): Builder => $query->whereIn('name', self::ADMIN_ROLES));
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'firstName' => ['required', 'string', 'max:255'],
            'middleName' => ['nullable', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingUserId)],
            'userCode' => ['required', 'string', 'max:255', Rule::unique('users', 'user_code')->ignore($this->editingUserId)],
            'departmentId' => [Rule::when(filled($this->departmentId), ['integer', Rule::exists('departments', 'id')])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'selectedRole' => ['required', 'integer', Rule::exists('roles', 'id')],
            'scholarshipPosition' => [
                Rule::requiredIf(fn (): bool => Role::query()->whereKey((int) $this->selectedRole)->value('name') === 'admin'),
                Rule::in(['scholar_head', 'assistant']),
            ],
            'password' => ['nullable', 'string', Password::default(), 'same:password_confirmation'],
            'password_confirmation' => ['nullable', 'string', 'min:8'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'selectedRole.required' => 'Select one primary system role.',
            'password.confirmed' => 'Password confirmation does not match.',
        ];
    }

    private function resetForm(): void
    {
        $this->editingUserId = null;
        $this->isEditing = false;
        $this->firstName = '';
        $this->middleName = '';
        $this->lastName = '';
        $this->email = '';
        $this->userCode = '';
        $this->departmentId = '';
        $this->status = 'active';
        $this->selectedRoles = [];
        $this->selectedRole = '';
        $this->scholarshipPosition = '';
        $this->password = '';
        $this->password_confirmation = '';
    }

    private function nullableString(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array<int, int>
     */
    private function currentAdministratorIds(): array
    {
        return $this->administratorsQuery()
            ->limit($this->perPage)
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();
    }

    private function clearSelection(): void
    {
        $this->selectPage = false;
        $this->selectedAdministratorIds = [];
    }
}
