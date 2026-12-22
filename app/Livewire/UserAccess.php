<?php

namespace App\Livewire;

use App\Enums\TeamRole;
use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Livewire\Concerns\RevealsGeneratedPassword;
use App\Models\Department;
use App\Models\Team;
use App\Models\TeamMembership;
use App\Models\User;
use App\Services\BulkPermissionService;
use App\Services\DepartmentDirectory;
use App\Services\ImportTemplateService;
use App\Services\PrimaryRoleService;
use App\Services\RoleUserImportService;
use App\Services\SecurityAuditService;
use App\Services\UserEmailResetService;
use App\Services\UserPasswordResetService;
use App\Support\CsvSanitizer;
use App\Support\UserPasswordGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('User Access')]
class UserAccess extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use HandlesFilterDropdowns;
    use RevealsGeneratedPassword;
    use WithFileUploads;
    use WithPagination;

    public bool $embedded = false;

    public string $search = '';

    public int $perPage = 10;

    public string $statusFilter = 'all';

    public string $roleFilter = 'all';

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

    public string $createChurch = '';

    public string $createStatus = 'active';

    public string $createRole = '';

    public string $createScholarshipPosition = '';

    public string $createPassword = '';

    public string $createPasswordConfirmation = '';

    public bool $showAccountModal = false;

    public ?int $accountUserId = null;

    public string $accountFirstName = '';

    public string $accountMiddleName = '';

    public string $accountLastName = '';

    public string $accountName = '';

    public string $accountEmail = '';

    public string $accountCode = '';

    public string $accountDepartmentId = '';

    public string $accountChurch = '';

    public string $accountRole = '';

    public string $accountStatus = 'active';

    public string $accountScholarshipPosition = '';

    public bool $accountIsScholarDepartment = false;

    public bool $accountIsSuperAdmin = false;

    public bool $showImportUsersModal = false;

    public mixed $importFile = null;

    public string $importDefaultRole = 'cell_group_leader';

    /** @var array<int, string> */
    public array $importErrors = [];

    public ?string $importSummary = null;

    public bool $showDeleteUserModal = false;

    public ?int $pendingDeleteUserId = null;

    public function mount(bool $embedded = false): void
    {
        $this->embedded = $embedded;
        $this->ensureUserDirectoryAccess();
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

    public bool $showBulkDeactivateUsersModal = false;

    public bool $showBulkDepartmentModal = false;

    public string $bulkDepartmentId = '';

    public bool $showBulkRoleModal = false;

    public string $bulkRoleName = '';

    public bool $showBulkTeamModal = false;

    public string $bulkTeamId = '';

    public bool $showBulkRemoveRoleModal = false;

    public string $bulkRemoveRoleName = '';

    public bool $showBulkRemoveTeamModal = false;

    public string $bulkRemoveTeamId = '';

    public function hasActiveFilters(): bool
    {
        return trim($this->search) !== ''
            || $this->statusFilter !== 'all'
            || $this->roleFilter !== 'all'
            || ($this->departmentFilter ?? 'all') !== 'all';
    }

    public function exportSelectedUsers(): StreamedResponse
    {
        $this->ensureUserDirectoryAccess();

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = $this->usersQuery()
            ->when($ids !== [], fn ($q) => $q->whereIn('users.id', $ids))
            ->with(['department:id,name', 'roles:id,name'])
            ->get(['users.id', 'users.user_code', 'users.name', 'users.email', 'users.department_id', 'users.status']);

        return response()->streamDownload(function () use ($users): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['User Code', 'Name', 'Email', 'Department', 'Role', 'Status']);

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
        }, 'staff-employees-selected.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function openBulkDepartmentModal(): void
    {
        $this->ensureUserDirectoryAccess();
        if ($this->selectedUserIds === []) {
            $this->addError('bulk', 'Select at least one user account.');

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
        $this->ensureUserDirectoryAccess();
        $validated = $this->validate([
            'bulkDepartmentId' => ['required', 'integer', 'exists:departments,id'],
        ]);

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = User::query()
            ->whereIn('id', $ids)
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->get()
            ->reject(fn (User $u): bool => $u->isProtectedSuperAdmin());

        foreach ($users as $u) {
            $u->update(['department_id' => (int) $validated['bulkDepartmentId']]);
        }

        $count = $users->count();
        app(SecurityAuditService::class)->record(
            'users',
            'users_bulk_department_updated',
            auth()->user(),
            null,
            ['count' => $count, 'department_id' => (int) $validated['bulkDepartmentId']],
        );
        $this->cancelBulkDepartment();
        $this->clearSelection();
        $this->dispatch('toast', message: "Department updated for {$count} user(s).", type: 'success');
    }

    public function openBulkRoleModal(): void
    {
        $this->ensureUserDirectoryAccess();
        if ($this->selectedUserIds === []) {
            $this->addError('bulk', 'Select at least one user account.');

            return;
        }
        $this->bulkRoleName = '';
        $this->resetValidation(['bulk', 'bulkRoleName']);
        $this->showBulkRoleModal = true;
    }

    public function cancelBulkRole(): void
    {
        $this->showBulkRoleModal = false;
        $this->bulkRoleName = '';
    }

    public function confirmBulkRole(): void
    {
        $this->ensureUserDirectoryAccess();
        $excludedRoles = ['student', 'employee', 'superadmin'];
        if (! $this->isSuperAdmin()) {
            $excludedRoles[] = 'attendance_station';
        }
        $allowedRoles = array_values(array_diff(PrimaryRoleService::PRIMARY_ROLES, $excludedRoles));
        $validated = $this->validate([
            'bulkRoleName' => ['required', 'string', 'in:'.implode(',', $allowedRoles)],
        ]);

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = User::query()
            ->whereIn('id', $ids)
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->get()
            ->reject(fn (User $u): bool => $u->id === auth()->id() || $u->isProtectedSuperAdmin() || $u->hasRole('superadmin'));

        $primaryRoleService = app(PrimaryRoleService::class);
        $nextRole = $validated['bulkRoleName'];

        foreach ($users as $u) {
            $primaryRoleService->replace($u, $nextRole, 'bulkRoleName');
            $cleanup = ['scholarship_position' => null];
            if ($nextRole !== 'department_head') {
                $cleanup['department_id'] = null;
            }
            if (! in_array($nextRole, ['pastor', 'cell_group_leader'], true)) {
                $cleanup['church'] = null;
            }
            $u->forceFill($cleanup)->save();
        }

        $count = $users->count();
        app(SecurityAuditService::class)->record(
            'users',
            'users_bulk_role_updated',
            auth()->user(),
            null,
            ['count' => $count, 'role' => $nextRole],
        );
        $this->cancelBulkRole();
        $this->clearSelection();
        $this->dispatch('toast', message: "Role updated to {$validated['bulkRoleName']} for {$count} user(s).", type: 'success');
    }

    public function openBulkTeamModal(): void
    {
        $this->ensureUserDirectoryAccess();
        if ($this->selectedUserIds === []) {
            $this->addError('bulk', 'Select at least one user account.');

            return;
        }
        $this->bulkTeamId = '';
        $this->resetValidation(['bulk', 'bulkTeamId']);
        $this->showBulkTeamModal = true;
    }

    public function cancelBulkTeam(): void
    {
        $this->showBulkTeamModal = false;
        $this->bulkTeamId = '';
    }

    public function confirmBulkTeam(): void
    {
        $this->ensureUserDirectoryAccess();
        $validated = $this->validate([
            'bulkTeamId' => ['required', 'integer', 'exists:teams,id'],
        ]);

        $team = Team::query()->findOrFail((int) $validated['bulkTeamId']);
        if (! auth()->user()?->isSuperAdmin() && $team->slug === 'super-admin-team') {
            abort(403);
        }

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = User::query()
            ->whereIn('id', $ids)
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->get();

        foreach ($users as $u) {
            TeamMembership::query()->firstOrCreate(
                ['team_id' => $team->id, 'user_id' => $u->id],
                ['role' => TeamRole::Member->value],
            );
            if ($u->current_team_id === null) {
                $u->update(['current_team_id' => $team->id]);
            }
        }

        $count = $users->count();
        app(SecurityAuditService::class)->record(
            'users',
            'users_bulk_team_assigned',
            auth()->user(),
            $team,
            ['count' => $count, 'team_name' => $team->name],
        );
        $this->cancelBulkTeam();
        $this->clearSelection();
        $this->dispatch('toast', message: "{$count} user(s) assigned to {$team->name}.", type: 'success');
    }

    public function openBulkRemoveRoleModal(): void
    {
        $this->ensureUserDirectoryAccess();
        if ($this->selectedUserIds === []) {
            $this->addError('bulk', 'Select at least one user account.');

            return;
        }
        $this->bulkRemoveRoleName = '';
        $this->resetValidation(['bulk', 'bulkRemoveRoleName']);
        $this->showBulkRemoveRoleModal = true;
    }

    public function cancelBulkRemoveRole(): void
    {
        $this->showBulkRemoveRoleModal = false;
        $this->bulkRemoveRoleName = '';
    }

    public function confirmBulkRemoveRole(): void
    {
        $this->ensureUserDirectoryAccess();
        $excludedRoles = ['student', 'superadmin'];
        if (! $this->isSuperAdmin()) {
            $excludedRoles[] = 'attendance_station';
        }
        $allowedRoles = array_values(array_diff(PrimaryRoleService::PRIMARY_ROLES, $excludedRoles));
        $validated = $this->validate([
            'bulkRemoveRoleName' => ['required', 'string', 'in:'.implode(',', $allowedRoles)],
        ]);

        $role = Role::query()->where('name', $validated['bulkRemoveRoleName'])->first();
        if ($role === null) {
            $this->addError('bulkRemoveRoleName', 'Selected role was not found.');

            return;
        }

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = User::query()
            ->whereIn('id', $ids)
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->get()
            ->reject(fn (User $u): bool => $u->id === auth()->id() || $u->isProtectedSuperAdmin() || $u->hasRole('superadmin'));

        $bulkPermissionService = app(BulkPermissionService::class);
        $removedCount = 0;

        DB::transaction(function () use ($users, $role, $bulkPermissionService, &$removedCount): void {
            foreach ($users as $u) {
                $removed = $bulkPermissionService->removeBulkUserRoles($u->id, [$role->id]);
                if ($removed > 0) {
                    $removedCount++;
                }
            }
        });

        app(SecurityAuditService::class)->record(
            'users',
            'users_bulk_role_removed',
            auth()->user(),
            null,
            ['count' => $removedCount, 'role' => $role->name],
        );

        $this->cancelBulkRemoveRole();
        $this->clearSelection();
        $this->dispatch('toast', message: "Role {$role->name} removed from {$removedCount} user(s).", type: 'success');
    }

    public function openBulkRemoveTeamModal(): void
    {
        $this->ensureUserDirectoryAccess();
        if ($this->selectedUserIds === []) {
            $this->addError('bulk', 'Select at least one user account.');

            return;
        }
        $this->bulkRemoveTeamId = '';
        $this->resetValidation(['bulk', 'bulkRemoveTeamId']);
        $this->showBulkRemoveTeamModal = true;
    }

    public function cancelBulkRemoveTeam(): void
    {
        $this->showBulkRemoveTeamModal = false;
        $this->bulkRemoveTeamId = '';
    }

    public function confirmBulkRemoveTeam(): void
    {
        $this->ensureUserDirectoryAccess();
        $validated = $this->validate([
            'bulkRemoveTeamId' => ['required', 'integer', 'exists:teams,id'],
        ]);

        $team = Team::query()->findOrFail((int) $validated['bulkRemoveTeamId']);
        if (! auth()->user()?->isSuperAdmin() && $team->slug === 'super-admin-team') {
            abort(403);
        }

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = User::query()
            ->whereIn('id', $ids)
            ->visibleTo(auth()->user())
            ->whereDoesntHave('roles', fn (Builder $query): Builder => $query->where('name', 'student'))
            ->get()
            ->reject(fn (User $u): bool => $team->owner_id === $u->id);

        $removedCount = 0;

        DB::transaction(function () use ($users, $team, &$removedCount): void {
            foreach ($users as $u) {
                $deleted = TeamMembership::query()
                    ->where('team_id', $team->id)
                    ->where('user_id', $u->id)
                    ->delete();

                if ($deleted > 0) {
                    $removedCount++;
                    if ($u->current_team_id === $team->id) {
                        $nextTeamId = TeamMembership::query()
                            ->where('user_id', $u->id)
                            ->value('team_id');
                        $u->update(['current_team_id' => $nextTeamId]);
                    }
                }
            }
        });

        app(SecurityAuditService::class)->record(
            'users',
            'users_bulk_team_removed',
            auth()->user(),
            $team,
            ['count' => $removedCount, 'team_name' => $team->name],
        );

        $this->cancelBulkRemoveTeam();
        $this->clearSelection();
        $this->dispatch('toast', message: "{$removedCount} user(s) removed from {$team->name}.", type: 'success');
    }

    public bool $showRoleChangeConfirmModal = false;

    public string $pendingRoleChangeType = '';

    public ?int $pendingRoleChangeUserId = null;

    public string $pendingRoleChangeUserName = '';

    public function clearSelection(): void
    {
        $this->selectedUserIds = [];
        $this->selectPage = false;
        $this->resetValidation('bulk');
    }

    public function selectedHasActive(): bool
    {
        if ($this->selectedUserIds === []) {
            return false;
        }

        return User::query()->whereIn('id', $this->selectedUserIds)->where('status', 'active')->exists();
    }

    public function selectedHasInactive(): bool
    {
        if ($this->selectedUserIds === []) {
            return false;
        }

        return User::query()->whereIn('id', $this->selectedUserIds)->where('status', '!=', 'active')->exists();
    }

    public function confirmBulkDeactivateUsers(): void
    {
        $this->ensureUserDirectoryAccess();

        if ($this->selectedUserIds === []) {
            $this->addError('bulk', 'Select at least one user account.');

            return;
        }

        $this->showBulkDeactivateUsersModal = true;
    }

    public function cancelBulkDeactivateUsers(): void
    {
        $this->showBulkDeactivateUsersModal = false;
    }

    public function proceedBulkDeactivateUsers(): void
    {
        $this->ensureUserDirectoryAccess();
        $this->showBulkDeactivateUsersModal = false;
        $this->bulkSetUserStatus('inactive');
    }

    public function toggleSingleUserStatus(int $userId): void
    {
        $this->ensureUserDirectoryAccess();
        $user = User::query()->visibleTo(auth()->user())->findOrFail($userId);
        if ($user->isProtectedSuperAdmin() || $user->id === auth()->id()) {
            return;
        }

        $next = $user->status === 'active' ? 'inactive' : 'active';
        $this->selectedUserIds = [$user->id];
        $this->bulkSetUserStatus($next);
    }

    public function confirmRoleChange(int $userId, string $type): void
    {
        $this->ensureUserDirectoryAccess();
        if (in_array($type, ['promote', 'demote'], true)) {
            $this->ensureSuperAdminAccess();
        }
        $user = User::query()->visibleTo(auth()->user())->findOrFail($userId);
        $this->pendingRoleChangeUserId = $user->id;
        $this->pendingRoleChangeUserName = (string) $user->name;
        $this->pendingRoleChangeType = $type;
        $this->showRoleChangeConfirmModal = true;
    }

    public function cancelRoleChange(): void
    {
        $this->showRoleChangeConfirmModal = false;
        $this->pendingRoleChangeUserId = null;
        $this->pendingRoleChangeUserName = '';
        $this->pendingRoleChangeType = '';
    }

    public function proceedRoleChange(): void
    {
        if ($this->pendingRoleChangeUserId !== null) {
            if ($this->pendingRoleChangeType === 'promote') {
                $this->promoteToSuperAdmin($this->pendingRoleChangeUserId);
            } elseif ($this->pendingRoleChangeType === 'demote') {
                $this->demoteSuperAdmin($this->pendingRoleChangeUserId);
            } elseif ($this->pendingRoleChangeType === 'deactivate') {
                $this->toggleSingleUserStatus($this->pendingRoleChangeUserId);
            }
        }

        $this->cancelRoleChange();
    }

    public function bulkSetUserStatus(string $status): void
    {
        $this->ensureUserDirectoryAccess();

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
        $this->ensureUserDirectoryAccess();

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
        $this->ensureUserDirectoryAccess();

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

    public function confirmResetUserPassword(int $userId): void
    {
        $this->ensureUserDirectoryAccess();
        $user = User::query()
            ->visibleTo(auth()->user())
            ->with('roles:id,name')
            ->findOrFail($userId);
        $this->ensureUserIsEditable($user);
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
        $this->ensureUserDirectoryAccess();

        if ($this->pendingResetUserPasswordId === null) {
            $this->cancelResetUserPassword();

            return;
        }

        $user = User::query()
            ->visibleTo(auth()->user())
            ->with('roles:id,name')
            ->findOrFail($this->pendingResetUserPasswordId);
        $this->ensureUserIsEditable($user);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $temporaryPassword = $passwordResetService->reset($user, $actor);

        $this->cancelResetUserPassword();
        $this->revealGeneratedPassword($temporaryPassword);
    }

    public function confirmResetUserEmail(int $userId): void
    {
        $this->ensureUserDirectoryAccess();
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

    public function proceedResetUserEmail(UserEmailResetService $emailResetService): void
    {
        $this->ensureUserDirectoryAccess();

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

        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $emailResetService->reset($user, $actor);

        $this->cancelResetUserEmail();
        $this->dispatch('toast', message: "Email reset for {$user->name}. They will be prompted to set and verify a new email on next login.", type: 'success');
    }

    #[On('open-create-user-modal')]
    public function openCreateUserModal(): void
    {
        $this->ensureUserDirectoryAccess();
        $this->resetValidation();
        $this->resetCreateForm();
        $this->createCode = User::generateEmployeeCode();
        $this->showOnlyModal('showCreateUserModal');
    }

    public function updatedCreateRole(string $value): void
    {
        if (in_array($value, ['cell_group_leader', 'pastor'], true)) {
            $this->createCode = '';
            $this->resetValidation('createCode');
        } elseif (trim($this->createCode) === '') {
            $this->createCode = User::generateEmployeeCode();
            $this->resetValidation('createEmail');
        }
    }

    public function closeCreateUserModal(): void
    {
        $this->showCreateUserModal = false;
        $this->resetValidation();
        $this->resetCreateForm();
    }

    public function createUser(): void
    {
        $this->ensureUserDirectoryAccess();

        $excludedRoles = $this->isSuperAdmin()
            ? ['student', 'employee']
            : ['student', 'employee', 'superadmin', 'attendance_station'];
        $allowedRoles = array_values(array_diff(PrimaryRoleService::PRIMARY_ROLES, $excludedRoles));
        $emailOnly = in_array($this->createRole, ['cell_group_leader', 'pastor'], true);

        $validated = $this->validate([
            'createFirstName' => ['required', 'string', 'max:255'],
            'createMiddleName' => ['nullable', 'string', 'max:255'],
            'createLastName' => ['required', 'string', 'max:255'],
            'createEmail' => [
                $emailOnly ? 'required' : 'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'createCode' => $emailOnly
                ? ['nullable', 'string', 'max:50']
                : [
                    'required',
                    'string',
                    'max:50',
                    'regex:/^GRC(0[1-9]|1[0-2])\d{2}-\d{3}$/i',
                    Rule::unique('users', 'user_code'),
                ],
            'createDepartmentId' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id'),
            ],
            'createChurch' => ['nullable', 'string', 'max:255'],
            'createStatus' => ['required', Rule::in(['active', 'inactive'])],
            'createRole' => ['required', Rule::in($allowedRoles)],
            'createScholarshipPosition' => ['nullable', Rule::in(['', 'scholar_head', 'scholar_assistant', 'assistant'])],
            'createPassword' => ['nullable', 'string', Password::default(), 'same:createPasswordConfirmation'],
            'createPasswordConfirmation' => ['nullable', 'string', 'min:8'],
        ], [
            'createEmail.required' => 'Email is required for Cell Group Leaders and Pastors.',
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

        $normalizedCode = $emailOnly ? null : strtoupper(trim((string) $validated['createCode']));
        $middle = filled($validated['createMiddleName']) ? trim($validated['createMiddleName']) : null;
        $rawPassword = filled($validated['createPassword'])
            ? (string) $validated['createPassword']
            : ($emailOnly
                ? UserPasswordGenerator::generateForEmailOnlyRole($validated['createLastName'])
                : UserPasswordGenerator::generate($validated['createLastName'], $normalizedCode));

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
            'church' => filled($validated['createChurch']) ? trim($validated['createChurch']) : null,
            'status' => $validated['createStatus'],
            'scholarship_position' => $validated['createRole'] === 'admin' && filled($validated['createScholarshipPosition'])
                ? ($validated['createScholarshipPosition'] === 'scholar_assistant' ? 'assistant' : $validated['createScholarshipPosition'])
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

    #[On('user-management-updated')]
    public function refreshDirectory(): void
    {
        $this->resetPage();
    }

    public function openAccountEditModal(int $userId): void
    {
        $this->ensureUserDirectoryAccess();

        $user = User::query()
            ->visibleTo(auth()->user())
            ->with('roles:id,name')
            ->findOrFail($userId);
        $this->ensureUserIsEditable($user);

        $this->resetValidation();
        $this->accountUserId = $user->id;
        $this->accountFirstName = (string) ($user->first_name ?? '');
        $this->accountMiddleName = (string) ($user->middle_name ?? '');
        $this->accountLastName = (string) ($user->last_name ?? '');
        if ($this->accountFirstName === '' && $this->accountLastName === '' && filled($user->name)) {
            $parts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
            $this->accountFirstName = $parts[0] ?? '';
            $this->accountLastName = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '';
        }
        $this->accountName = (string) $user->name;
        $this->accountEmail = (string) ($user->email ?? '');
        $this->accountCode = (string) ($user->user_code ?? '');
        $this->accountDepartmentId = $user->department_id !== null ? (string) $user->department_id : '';
        $this->accountChurch = (string) ($user->church ?? '');
        $this->accountRole = (string) ($user->primaryRoleName() ?? '');
        $this->accountStatus = (string) ($user->status ?? 'active');
        $this->accountScholarshipPosition = $user->scholarship_position === 'scholar_assistant'
            ? 'assistant'
            : (string) ($user->scholarship_position ?? '');
        $this->accountIsSuperAdmin = $user->hasRole('superadmin');
        $this->accountIsScholarDepartment = $this->isScholarDepartmentId($this->accountDepartmentId);
        $this->showOnlyModal('showAccountModal');
    }

    public function closeAccountModal(): void
    {
        $this->showAccountModal = false;
        $this->accountUserId = null;
        $this->resetValidation();
    }

    public function updatedAccountRole(string $role): void
    {
        if (in_array($role, ['pastor', 'cell_group_leader'], true)) {
            $this->accountDepartmentId = '';
            $this->accountScholarshipPosition = '';
            $this->accountIsScholarDepartment = false;

            return;
        }

        if ($role !== 'admin') {
            $this->accountScholarshipPosition = '';
        }
    }

    public function updatedAccountDepartmentId(string $departmentId): void
    {
        $this->accountIsScholarDepartment = $this->isScholarDepartmentId($departmentId);

        if (! $this->accountIsScholarDepartment) {
            $this->accountScholarshipPosition = '';
        }
    }

    public function saveAccount(): void
    {
        $this->ensureUserDirectoryAccess();
        abort_unless($this->accountUserId !== null, 404);

        $user = User::query()
            ->visibleTo(auth()->user())
            ->with('roles:id,name')
            ->findOrFail($this->accountUserId);
        $this->ensureUserIsEditable($user);

        $excludedRoles = ['student', 'employee', 'superadmin'];
        if (! $this->isSuperAdmin() && ! $user->hasRole('attendance_station')) {
            $excludedRoles[] = 'attendance_station';
        }
        $allowedRoles = array_values(array_diff(PrimaryRoleService::PRIMARY_ROLES, $excludedRoles));

        $validated = $this->validate([
            'accountFirstName' => ['required', 'string', 'max:255'],
            'accountMiddleName' => ['nullable', 'string', 'max:255'],
            'accountLastName' => ['required', 'string', 'max:255'],
            'accountEmail' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'accountCode' => ['required', 'string', 'max:50', Rule::unique('users', 'user_code')->ignore($user->id)],
            'accountDepartmentId' => [
                'nullable',
                'integer',
                Rule::exists('departments', 'id'),
            ],
            'accountChurch' => ['nullable', 'string', 'max:255'],
            'accountRole' => $user->hasRole('superadmin') ? ['nullable', 'string'] : ['required', Rule::in($allowedRoles)],
            'accountStatus' => ['required', Rule::in(['active', 'inactive'])],
            'accountScholarshipPosition' => ['nullable', Rule::in(['', 'scholar_head', 'assistant', 'scholar_assistant'])],
        ]);

        $firstName = trim($validated['accountFirstName']);
        $middleName = filled($validated['accountMiddleName']) ? trim((string) $validated['accountMiddleName']) : null;
        $lastName = trim($validated['accountLastName']);
        $fullName = trim(implode(' ', array_filter([$firstName, $middleName, $lastName])));
        $effectiveRole = $user->hasRole('superadmin') ? 'superadmin' : (string) $validated['accountRole'];

        $position = $effectiveRole === 'admin' && filled($validated['accountScholarshipPosition'])
            && $this->isScholarDepartmentId($validated['accountDepartmentId'] ?? null)
            ? ($validated['accountScholarshipPosition'] === 'scholar_assistant' ? 'assistant' : $validated['accountScholarshipPosition'])
            : null;

        $isPartnerChurchRole = in_array($effectiveRole, ['pastor', 'cell_group_leader'], true);
        $departmentId = $isPartnerChurchRole || blank($validated['accountDepartmentId'] ?? null)
            ? null
            : (int) $validated['accountDepartmentId'];

        $user->update([
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'name' => $fullName,
            'email' => filled($validated['accountEmail']) ? trim((string) $validated['accountEmail']) : null,
            'user_code' => trim($validated['accountCode']),
            'department_id' => $departmentId,
            'church' => $isPartnerChurchRole && filled($validated['accountChurch'])
                ? trim((string) $validated['accountChurch'])
                : null,
            'status' => $validated['accountStatus'],
            'scholarship_position' => $position,
        ]);

        if (! $user->hasRole('superadmin') && $effectiveRole !== $user->primaryRoleName()) {
            app(PrimaryRoleService::class)->replace($user, $effectiveRole);
        }

        app(SecurityAuditService::class)->record(
            module: 'admin',
            action: 'user_account_updated',
            actor: auth()->user(),
            target: $user,
            context: ['description' => "Updated account details for {$user->name}", 'role' => $effectiveRole],
        );

        $this->closeAccountModal();
        $this->dispatch('toast', message: 'User account updated.', type: 'success');
    }

    #[On('open-import-users-modal')]
    public function openImportUsersModal(): void
    {
        $this->ensureUserDirectoryAccess();
        $this->resetValidation();
        $this->importFile = null;
        $this->importErrors = [];
        $this->importSummary = null;
        $this->importDefaultRole = 'cell_group_leader';
        $this->showOnlyModal('showImportUsersModal');
    }

    public function closeImportUsersModal(): void
    {
        $this->showImportUsersModal = false;
        $this->importFile = null;
        $this->resetValidation();
    }

    public function downloadUsersTemplate(): BinaryFileResponse
    {
        $this->ensureUserDirectoryAccess();

        return app(ImportTemplateService::class)->downloadExcelTemplate('user-management-import-template.xlsx', 'users');
    }

    public function downloadUsersCsvTemplate(): BinaryFileResponse
    {
        $this->ensureUserDirectoryAccess();

        return app(ImportTemplateService::class)->downloadCsvTemplate('user-management-import-template.csv', 'users');
    }

    public function processImportUsers(RoleUserImportService $importService): void
    {
        $this->ensureUserDirectoryAccess();

        $excludedRoles = ['student', 'employee', 'superadmin'];
        if (! $this->isSuperAdmin()) {
            $excludedRoles[] = 'attendance_station';
        }
        $allowedRoles = array_values(array_diff(PrimaryRoleService::PRIMARY_ROLES, $excludedRoles));

        $validated = $this->validate([
            'importDefaultRole' => ['nullable', Rule::in($allowedRoles)],
            'importFile' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:20480'],
        ]);

        try {
            /** @var UploadedFile $file */
            $file = $validated['importFile'];
            $summary = $importService->importUsers(
                $file,
                filled($validated['importDefaultRole']) ? (string) $validated['importDefaultRole'] : null,
                $this->isSuperAdmin(),
            );

            $this->importErrors = $summary['errors'];
            $this->importSummary = sprintf(
                'Import finished: %d created, %d updated, %d skipped, %d failed.',
                $summary['created'],
                $summary['updated'],
                $summary['skipped'],
                $summary['failed'],
            );
            $this->importFile = null;
            $this->resetPage();

            if ($summary['failed'] === 0) {
                $this->closeImportUsersModal();
                $this->dispatch('toast', message: $this->importSummary, type: 'success');
            }
        } catch (\Throwable $exception) {
            $this->addError('importFile', $exception->getMessage());
        }
    }

    public function confirmDeleteUser(int $userId): void
    {
        $this->ensureUserDirectoryAccess();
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
        $this->ensureUserDirectoryAccess();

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
        $excludedRoles = $this->isSuperAdmin()
            ? ['student', 'employee']
            : ['student', 'employee', 'superadmin', 'attendance_station'];

        $roles = Role::query()
            ->whereIn('name', array_values(array_diff(PrimaryRoleService::PRIMARY_ROLES, $excludedRoles)))
            ->orderBy('name')
            ->get(['id', 'name']);

        $superAdminCount = User::superAdminCount();

        return view('livewire.user-access', [
            'users' => $this->usersQuery()->paginate($this->perPage),
            'createRoleOptions' => $roles->reject(fn ($role): bool => $role->name === 'superadmin' && $superAdminCount >= User::MAX_SUPERADMINS)
                ->pluck('name', 'name')
                ->toArray(),
            'accountRoleOptions' => $roles->reject(fn ($role): bool => $role->name === 'superadmin')
                ->pluck('name', 'name')
                ->toArray(),
            'importRoleOptions' => $roles->reject(fn ($role): bool => $role->name === 'superadmin')
                ->pluck('name', 'name')
                ->toArray(),
            'roleFilterOptions' => $roles->pluck('name', 'name')->toArray(),
            'departmentOptions' => app(DepartmentDirectory::class)->options(),
            'teamOptions' => $this->showBulkTeamModal
                ? Team::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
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

    private function resetCreateForm(): void
    {
        $this->createFirstName = '';
        $this->createMiddleName = '';
        $this->createLastName = '';
        $this->createEmail = '';
        $this->createCode = '';
        $this->createDepartmentId = '';
        $this->createChurch = '';
        $this->createStatus = 'active';
        $this->createRole = '';
        $this->createScholarshipPosition = '';
        $this->createPassword = '';
        $this->createPasswordConfirmation = '';
    }

    private function isScholarDepartmentId(?string $departmentId): bool
    {
        $id = (int) $departmentId;

        if ($id <= 0) {
            return false;
        }

        $department = Department::query()->find($id);

        if ($department === null) {
            return false;
        }

        return DepartmentDirectory::canonicalName((string) $department->getRawOriginal('name')) === 'Scholar'
            || strtoupper(trim((string) $department->getRawOriginal('code'))) === 'SCHOLAR';
    }

    private function ensureUserDirectoryAccess(): void
    {
        $this->ensureAnyPermissionAccess([
            'users.admins.manage',
            'users.employees.manage',
            'user_access.manage',
        ]);
    }

    private function ensureUserIsEditable(User $user): void
    {
        if (! $this->isSuperAdmin() && $user->hasRole('superadmin')) {
            abort(403);
        }

        if ($user->isProtectedSuperAdmin()) {
            throw ValidationException::withMessages([
                'user' => 'The protected superadmin account is read-only.',
            ]);
        }
    }
}
