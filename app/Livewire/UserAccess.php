<?php

namespace App\Livewire;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Livewire\Concerns\RevealsGeneratedPassword;
use App\Models\EmailOtp;
use App\Models\User;
use App\Services\BulkPermissionService;
use App\Services\DepartmentDirectory;
use App\Services\PrimaryRoleService;
use App\Services\SecurityAuditService;
use App\Services\UserPasswordResetService;
use App\Support\PermissionMatrix;
use App\Support\UserPasswordGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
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

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedUserIds = [];

    public bool $showDeleteSelectedUsersModal = false;

    public bool $showResetUserPasswordModal = false;

    public ?int $pendingResetUserPasswordId = null;

    public bool $showResetUserEmailModal = false;

    public ?int $pendingResetUserEmailId = null;

    public bool $showCreateUserModal = false;

    public string $createFirstName = '';

    public string $createMiddleName = '';

    public string $createLastName = '';

    public string $createEmail = '';

    public string $createCode = '';

    public string $createDepartmentId = '';

    public string $createStatus = 'active';

    public string $createRole = '';

    public string $createScholarshipPosition = '';

    public string $createPassword = '';

    public string $createPasswordConfirmation = '';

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
        $this->selectedUserIds = [];
        $this->selectPage = false;
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->selectedUserIds = [];
        $this->selectPage = false;
        $this->resetPage();
    }

    public function updatedRoleFilter(): void
    {
        $this->selectedUserIds = [];
        $this->selectPage = false;
        $this->resetPage();
    }

    public function updatedSelectPage(bool $selected): void
    {
        if (! $selected) {
            $this->selectedUserIds = [];

            return;
        }

        $this->selectedUserIds = $this->usersQuery()
            ->paginate($this->perPage)
            ->getCollection()
            ->reject(fn (User $user): bool => $user->id === auth()->id() || $user->isProtectedSuperAdmin())
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }

    public function bulkSetUserStatus(string $status): void
    {
        $this->ensureSuperAdminAccess();

        if (! in_array($status, ['active', 'inactive'], true)) {
            return;
        }

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one user.');

            return;
        }

        $users = User::query()
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $q): Builder => $q->where('name', 'student'))
            ->whereIn('id', $ids)
            ->with('roles:id,name')
            ->get()
            ->reject(fn (User $user): bool => $user->id === auth()->id() || $user->isProtectedSuperAdmin());

        if ($users->isEmpty()) {
            $this->addError('bulk', 'No eligible users selected.');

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
        $this->selectedUserIds = [];
        $this->selectPage = false;
        $this->resetValidation('bulk');
        $this->dispatch('toast', message: "{$count} user(s) marked {$status}.", type: 'success');
    }

    public function confirmDeleteSelectedUsers(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->selectedUserIds === []) {
            $this->addError('bulk', 'Select at least one user to delete.');

            return;
        }

        $this->showOnlyModal('showDeleteSelectedUsersModal');
    }

    public function cancelDeleteSelectedUsers(): void
    {
        $this->showDeleteSelectedUsersModal = false;
    }

    public function proceedDeleteSelectedUsers(): void
    {
        $this->ensureSuperAdminAccess();

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->cancelDeleteSelectedUsers();

            return;
        }

        $users = User::query()
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $q): Builder => $q->where('name', 'student'))
            ->whereIn('id', $ids)
            ->with('roles:id,name')
            ->get()
            ->reject(fn (User $user): bool => $user->id === auth()->id() || $user->isProtectedSuperAdmin());

        $count = 0;
        DB::transaction(function () use ($users, &$count): void {
            foreach ($users as $user) {
                $name = $user->name;
                $user->delete();
                app(SecurityAuditService::class)->record(
                    'admin',
                    'user_account_bulk_deleted',
                    auth()->user(),
                    null,
                    ['deleted_user_name' => $name],
                );
                $count++;
            }
        });

        $this->cancelDeleteSelectedUsers();
        $this->selectedUserIds = [];
        $this->selectPage = false;
        $this->resetPage();
        $this->dispatch('toast', message: "{$count} user account(s) deleted.", type: 'success');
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

    public function confirmResetUserEmail(int $userId): void
    {
        $this->ensureSuperAdminAccess();
        $user = User::query()->visibleTo(auth()->user())->with('roles:id,name')->findOrFail($userId);

        if ($user->isProtectedSuperAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'The protected superadmin email cannot be reset here.',
            ]);
        }

        $this->pendingResetUserEmailId = $userId;
        $this->showOnlyModal('showResetUserEmailModal');
    }

    public function cancelResetUserEmail(): void
    {
        $this->showResetUserEmailModal = false;
        $this->pendingResetUserEmailId = null;
    }

    public function proceedResetUserEmail(): void
    {
        $this->ensureSuperAdminAccess();

        if ($this->pendingResetUserEmailId === null) {
            $this->cancelResetUserEmail();

            return;
        }

        $user = User::query()->visibleTo(auth()->user())->with('roles:id,name')->findOrFail($this->pendingResetUserEmailId);

        if ($user->isProtectedSuperAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'The protected superadmin email cannot be reset here.',
            ]);
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'email' => null,
                'email_verified_at' => null,
                'onboarding_completed_at' => null,
            ])->save();

            EmailOtp::query()
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->getAuthIdentifier())
                    ->delete();
            }
        });

        app(SecurityAuditService::class)->record(
            'user_management',
            'email_reset',
            auth()->user(),
            $user,
        );

        $this->cancelResetUserEmail();
        $this->dispatch('toast', message: "Email reset for {$user->name}. They will be prompted to set and verify a new email on next login.", type: 'success');
    }

    #[On('open-create-user-modal')]
    public function openCreateUserModal(): void
    {
        $this->ensureSuperAdminAccess();
        $this->resetValidation();
        $this->resetCreateForm();
        $this->createCode = User::generateEmployeeCode();
        $this->showOnlyModal('showCreateUserModal');
    }

    public function closeCreateUserModal(): void
    {
        $this->showCreateUserModal = false;
        $this->resetValidation();
        $this->resetCreateForm();
    }

    public function createUser(): void
    {
        $this->ensureSuperAdminAccess();

        $allowedRoles = array_values(array_diff(PrimaryRoleService::PRIMARY_ROLES, ['student']));

        $validated = $this->validate([
            'createFirstName' => ['required', 'string', 'max:255'],
            'createMiddleName' => ['nullable', 'string', 'max:255'],
            'createLastName' => ['required', 'string', 'max:255'],
            'createEmail' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'createCode' => [
                'required',
                'string',
                'max:50',
                'regex:/^GRC(0[1-9]|1[0-2])\d{2}-\d{3}$/i',
                Rule::unique('users', 'user_code'),
            ],
            'createDepartmentId' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'createStatus' => ['required', Rule::in(['active', 'inactive'])],
            'createRole' => ['required', Rule::in($allowedRoles)],
            'createScholarshipPosition' => ['nullable', Rule::in(['', 'scholar_head', 'scholar_assistant', 'assistant'])],
            'createPassword' => ['nullable', 'string', Password::default(), 'same:createPasswordConfirmation'],
            'createPasswordConfirmation' => ['nullable', 'string', 'min:8'],
        ], [
            'createCode.regex' => 'Invalid employee ID format. Expected: GRCMMYY-XXX (e.g., GRC1226-001).',
            'createRole.required' => 'Select a primary role.',
            'createPassword.same' => 'Password confirmation does not match.',
        ]);

        if ($validated['createRole'] === 'superadmin' && User::superAdminCount() >= User::MAX_SUPERADMINS) {
            throw ValidationException::withMessages([
                'createRole' => 'Maximum of 3 superadmin accounts allowed (1 protected + 2 promoted).',
            ]);
        }

        if ($validated['createRole'] !== 'admin' && filled($validated['createScholarshipPosition'])) {
            throw ValidationException::withMessages([
                'createScholarshipPosition' => 'A scholarship position can only be assigned to an Admin account.',
            ]);
        }

        $normalizedCode = strtoupper(trim($validated['createCode']));
        $middle = filled($validated['createMiddleName']) ? trim($validated['createMiddleName']) : null;
        $rawPassword = filled($validated['createPassword'])
            ? (string) $validated['createPassword']
            : UserPasswordGenerator::generate($validated['createLastName'], $normalizedCode);

        $user = new User;
        $user->fill([
            'first_name' => trim($validated['createFirstName']),
            'middle_name' => $middle,
            'last_name' => trim($validated['createLastName']),
            'name' => trim(implode(' ', array_filter([
                trim($validated['createFirstName']),
                $middle,
                trim($validated['createLastName']),
            ]))),
            'email' => filled($validated['createEmail']) ? trim((string) $validated['createEmail']) : null,
            'user_code' => $normalizedCode,
            'department_id' => filled($validated['createDepartmentId']) ? (int) $validated['createDepartmentId'] : null,
            'status' => $validated['createStatus'],
            'scholarship_position' => $validated['createRole'] === 'admin' && filled($validated['createScholarshipPosition'])
                ? $validated['createScholarshipPosition']
                : null,
            'onboarding_completed_at' => now(),
        ]);
        $user->email_verified_at = now();
        $user->password = Hash::make($rawPassword);
        $user->save();

        app(PrimaryRoleService::class)->replace($user, $validated['createRole']);

        app(SecurityAuditService::class)->record(
            'user_management',
            'user_created',
            auth()->user(),
            $user,
            ['roles' => [$validated['createRole']], 'scholarship_position' => $user->scholarship_position],
        );

        $generatedPassword = empty($this->createPassword) ? $rawPassword : null;

        $this->closeCreateUserModal();
        $this->resetPage();

        if ($generatedPassword !== null) {
            $this->revealGeneratedPassword($generatedPassword);
        }

        $this->dispatch('toast', message: "Account created for {$user->name}.", type: 'success');
    }

    public function promoteToSuperAdmin(int $userId): void
    {
        $this->ensureSuperAdminAccess();

        $user = User::query()
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $q): Builder => $q->where('name', 'student'))
            ->with('roles:id,name')
            ->findOrFail($userId);

        if ($user->hasRole('superadmin')) {
            return;
        }

        if (User::superAdminCount() >= User::MAX_SUPERADMINS) {
            throw ValidationException::withMessages([
                'user' => 'Maximum of 3 superadmin accounts allowed (1 protected + 2 promoted).',
            ]);
        }

        $user->forceFill([
            'status' => 'active',
            'scholarship_position' => null,
        ])->save();

        app(PrimaryRoleService::class)->replace($user, 'superadmin');

        app(SecurityAuditService::class)->record(
            'authorization',
            'user_promoted_to_superadmin',
            auth()->user(),
            $user,
        );

        $this->dispatch('toast', message: "{$user->name} promoted to Superadmin.", type: 'success');
    }

    public function demoteSuperAdmin(int $userId): void
    {
        $this->ensureSuperAdminAccess();

        $user = User::query()
            ->visibleTo(auth()->user())
            ->with('roles:id,name')
            ->findOrFail($userId);

        if ($user->isProtectedSuperAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'The protected superadmin account cannot be demoted.',
            ]);
        }

        if ($user->id === auth()->id()) {
            throw ValidationException::withMessages([
                'user' => 'You cannot demote your own account.',
            ]);
        }

        if (! $user->hasRole('superadmin')) {
            return;
        }

        app(PrimaryRoleService::class)->replace($user, 'admin');

        app(SecurityAuditService::class)->record(
            'authorization',
            'superadmin_demoted',
            auth()->user(),
            $user,
        );

        $this->dispatch('toast', message: "{$user->name} demoted to Admin.", type: 'success');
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

        if ($user->isProtectedSuperAdmin() && ! in_array('superadmin', $roleNames, true)) {
            throw ValidationException::withMessages([
                'selectedRoles' => 'The protected superadmin account cannot be demoted.',
            ]);
        }

        if (in_array('superadmin', $roleNames, true) && ! $user->hasRole('superadmin') && User::superAdminCount() >= User::MAX_SUPERADMINS) {
            throw ValidationException::withMessages([
                'selectedRoles' => 'Maximum of 3 superadmin accounts allowed (1 protected + 2 promoted).',
            ]);
        }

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

        if ($user->isProtectedSuperAdmin() && $validated['accountStatus'] === 'inactive') {
            throw ValidationException::withMessages([
                'accountStatus' => 'The protected superadmin account cannot be deactivated.',
            ]);
        }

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
            module: 'admin',
            action: 'user_account_updated',
            actor: auth()->user(),
            target: $user,
            context: ['description' => "Updated account details for {$user->name}"],
        );

        $this->closeAccountModal();
        $this->dispatch('toast', message: 'User account updated.', type: 'success');
    }

    public function confirmDeleteUser(int $userId): void
    {
        $this->ensureSuperAdminAccess();
        abort_if($userId === auth()->id(), 403, 'You cannot delete your own account.');

        $user = User::query()->visibleTo(auth()->user())->with('roles:id,name')->findOrFail($userId);
        abort_if($user->isProtectedSuperAdmin(), 403, 'The protected superadmin account cannot be deleted.');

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
            ->with('roles:id,name')
            ->findOrFail($this->pendingDeleteUserId);

        abort_if($user->isProtectedSuperAdmin(), 403, 'The protected superadmin account cannot be deleted.');

        $name = $user->name;
        $user->delete();

        app(SecurityAuditService::class)->record(
            module: 'admin',
            action: 'user_account_deleted',
            actor: auth()->user(),
            target: $user,
            context: ['description' => "Deleted user account {$name}"],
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

        $superAdminCount = User::superAdminCount();

        return view('livewire.user-access', [
            'users' => $this->usersQuery()->paginate($this->perPage),
            'roleOptions' => $roles->pluck('name', 'id')->toArray(),
            'createRoleOptions' => $roles->reject(fn ($role): bool => $role->name === 'student' || ($role->name === 'superadmin' && $superAdminCount >= User::MAX_SUPERADMINS))
                ->pluck('name', 'name')
                ->toArray(),
            'permissionOptions' => $permissions->pluck('name', 'id')->toArray(),
            'permissionGroups' => app(PermissionMatrix::class)->groupedPermissions($permissions),
            'rolePermissionMap' => app(PermissionMatrix::class)->rolePermissionMap($roles),
            'roleFilterOptions' => $roles->reject(fn ($role): bool => $role->name === 'student')->pluck('name', 'name')->toArray(),
            'departmentOptions' => app(DepartmentDirectory::class)->options(),
            'superAdminCount' => $superAdminCount,
            'maxSuperAdmins' => User::MAX_SUPERADMINS,
            'canPromoteSuperAdmin' => $superAdminCount < User::MAX_SUPERADMINS,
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

    private function resetCreateForm(): void
    {
        $this->createFirstName = '';
        $this->createMiddleName = '';
        $this->createLastName = '';
        $this->createEmail = '';
        $this->createCode = '';
        $this->createDepartmentId = '';
        $this->createStatus = 'active';
        $this->createRole = '';
        $this->createScholarshipPosition = '';
        $this->createPassword = '';
        $this->createPasswordConfirmation = '';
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
