<?php

namespace App\Livewire\UserManagement;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Livewire\Concerns\ExclusiveModalState;
use App\Livewire\Concerns\HandlesFilterDropdowns;
use App\Livewire\Concerns\RevealsGeneratedPassword;
use App\Models\AcademicTerm;
use App\Models\ImportSession;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ChunkedImportService;
use App\Services\DepartmentDirectory;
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
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use PhpOffice\PhpSpreadsheet\Reader\Exception as SpreadsheetReaderException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class ManagedRoleUsers extends Component
{
    use EnsuresSuperAdminAccess;
    use ExclusiveModalState;
    use HandlesFilterDropdowns;
    use RevealsGeneratedPassword;
    use WithFileUploads;
    use WithPagination;

    public bool $embedded = false;

    public bool $actionsOnly = false;

    public bool $hideAddButton = false;

    public bool $compactImportActions = false;

    public string $search = '';

    public int $perPage = 10;

    public string $statusFilter = 'all';

    public string $departmentFilter = 'all';

    public string $termScope = 'current';

    public bool $selectPage = false;

    /** @var array<int, int> */
    public array $selectedUserIds = [];

    public string $toolbarMessage = '';

    /** @var array<int, string> */
    public array $importErrors = [];

    public bool $showImportModal = false;

    // Chunked import progress tracking
    public ?string $activeImportSessionUuid = null;

    public string $activeImportStatus = 'idle';

    public int $activeImportTotalChunks = 0;

    public int $activeImportProcessedChunks = 0;

    public int $activeImportTotalRows = 0;

    public int $activeImportCreatedCount = 0;

    public int $activeImportUpdatedCount = 0;

    public int $activeImportSkippedCount = 0;

    public int $activeImportFailedCount = 0;

    /** @var array<int, array{chunk_index: int, status: string, created_count: int, updated_count: int, failed_count: int, errors: array|null}> */
    public array $chunkStatuses = [];

    /** @var array<int, string> */
    public array $activeImportErrors = [];

    public bool $showImportProgressModal = false;

    public mixed $importFile = null;

    public bool $showDeleteUserModal = false;

    public ?int $pendingDeleteUserId = null;

    public bool $showResetUserPasswordModal = false;

    public ?int $pendingResetUserPasswordId = null;

    public bool $showResetUserEmailModal = false;

    public ?int $pendingResetUserEmailId = null;

    public bool $showDeleteSelectedUsersModal = false;

    public bool $showBulkDeactivateUsersModal = false;

    public bool $showBulkDepartmentModal = false;

    public string $bulkDepartmentId = '';

    public bool $showUserModal = false;

    public bool $showViewUserModal = false;

    public bool $isEditing = false;

    public ?int $editingUserId = null;

    public ?int $viewingUserId = null;

    public string $firstName = '';

    public string $middleName = '';

    public string $lastName = '';

    public string $email = '';

    public string $userCode = '';

    public string $departmentId = '';

    public string $addedAcademicTermId = '';

    public string $status = 'active';

    public string $password = '';

    public string $password_confirmation = '';

    abstract protected function roleName(): string;

    abstract protected function titleLabel(): string;

    abstract protected function routeName(): string;

    abstract protected function requiredPermission(): string;

    public function mount(bool $embedded = false, bool $actionsOnly = false): void
    {
        $this->embedded = $embedded;
        $this->actionsOnly = $actionsOnly;
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->addedAcademicTermId = (string) (AcademicTerm::activeId() ?? '');

        if (! $this->canViewAcademicTermFilter()) {
            $this->termScope = 'current';
        }

        $this->checkInProgressImport();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedDepartmentFilter(): void
    {
        $this->resetPage();
    }

    public function updatedTermScope(): void
    {
        if (! $this->canViewAcademicTermFilter()) {
            $this->termScope = 'current';
        }

        $this->resetPage();
    }

    public function updatedSelectPage(bool $value): void
    {
        $this->selectedUserIds = $value ? $this->currentUserIds() : [];
    }

    public function updatedSelectedUserIds(): void
    {
        $currentIds = $this->currentUserIds();
        $this->selectedUserIds = array_values(array_intersect($this->selectedUserIds, $currentIds));
        $this->selectPage = count($currentIds) > 0 && count($this->selectedUserIds) === count($currentIds);
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->statusFilter = 'all';
        $this->departmentFilter = 'all';
        $this->termScope = 'current';
        $this->resetPage();
    }

    protected function filterDropdownProperties(): array
    {
        return ['statusFilter', 'departmentFilter', 'termScope'];
    }

    public function openCreateModal(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->resetForm();
        if ($this->roleName() === 'employee') {
            $this->userCode = User::generateEmployeeCode();
        }
        $this->showOnlyModal('showUserModal');
        $this->isEditing = false;
    }

    public function openViewUserModal(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $this->viewingUserId = $this->baseQuery()->findOrFail($userId)->id;
        $this->showOnlyModal('showViewUserModal');
    }

    #[On('student-account-action')]
    public function handleStudentAccountAction(int $userId, string $action): void
    {
        abort_unless($this->actionsOnly && $this->roleName() === 'student', 403);
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->baseQuery()->findOrFail($userId);

        switch ($action) {
            case 'view':
                $this->openViewUserModal($userId);

                return;
            case 'edit':
                $this->openEditModal($userId);

                return;
            case 'reset':
                $this->confirmResetUserPassword($userId);

                return;
            case 'reset-email':
                $this->confirmResetUserEmail($userId);

                return;
            case 'delete':
                $this->confirmDeleteUser($userId);

                return;
            default:
                abort(404);
        }
    }

    public function closeViewUserModal(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->showViewUserModal = false;
        $this->viewingUserId = null;
    }

    public function openEditModal(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $user = $this->baseQuery()->findOrFail($userId);

        $this->editingUserId = $user->id;
        $this->isEditing = true;
        $this->showOnlyModal('showUserModal');
        $this->firstName = (string) $user->first_name;
        $this->middleName = (string) ($user->middle_name ?? '');
        $this->lastName = (string) $user->last_name;
        $this->email = (string) ($user->email ?? '');
        $this->userCode = (string) $user->user_code;
        $canonicalDepartmentId = $user->department_id === null
            ? null
            : app(DepartmentDirectory::class)->canonicalDepartmentIdFor((int) $user->department_id);
        $this->departmentId = $canonicalDepartmentId === null ? '' : (string) $canonicalDepartmentId;

        // Keep edit modal consistent even when legacy rows only have pivot term history.
        $fallbackTermId = $user->academicTerms
            ->sortByDesc(fn (AcademicTerm $term): int => $term->academic_year_start * 10_000 + $term->id)
            ->first()?->id;

        $selectedAddedTermId = $user->added_academic_term_id ?? $fallbackTermId;
        $this->addedAcademicTermId = $selectedAddedTermId === null ? '' : (string) $selectedAddedTermId;
        $this->status = (string) ($user->status ?? 'active');
    }

    public function closeUserModal(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->showUserModal = false;
        $this->resetValidation();
        $this->resetForm();
    }

    public function saveUser(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $validated = $this->validate($this->rules(), $this->validationMessages());

        $user = $this->editingUserId !== null
            ? User::query()->visibleTo(auth()->user())->findOrFail($this->editingUserId)
            : new User;

        $departmentId = filled($validated['departmentId'])
            ? app(DepartmentDirectory::class)->canonicalDepartmentIdFor((int) $validated['departmentId'])
            : null;
        $addedAcademicTermId = filled($validated['addedAcademicTermId']) ? (int) $validated['addedAcademicTermId'] : null;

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
            'user_code' => $this->usesEmailOnlyIdentifier()
                ? null
                : $this->nullableString($validated['userCode'] ?? ''),
            'department_id' => $departmentId,
            'added_academic_term_id' => $addedAcademicTermId,
            'status' => $validated['status'],
        ]);

        $password = $this->nullableString($validated['password'] ?? '');

        if (! $this->isEditing) {
            // New users: null email_verified_at (email verification required via onboarding)
            // password will be generated below if not provided
            $user->email_verified_at = null;
            $user->onboarding_completed_at = null;
        }

        if ($password === null && ! $this->isEditing) {
            $password = $this->usesEmailOnlyIdentifier()
                ? UserPasswordGenerator::generateForEmailOnlyRole($validated['lastName'])
                : UserPasswordGenerator::generate($validated['lastName'], $validated['userCode'] ?? null);
        }

        if ($password !== null) {
            $user->password = Hash::make($password);
        }

        $user->save();

        $generatedPassword = ! $this->isEditing && $password !== null && blank($validated['password'] ?? null)
            ? $password
            : null;

        app(PrimaryRoleService::class)->ensureAssigned($user, $this->roleName());

        if ($addedAcademicTermId !== null) {
            $existingTermIds = $user->academicTerms()->pluck('academic_terms.id')->all();

            if (! in_array($addedAcademicTermId, array_map('intval', $existingTermIds), true)) {
                $user->academicTerms()->attach($addedAcademicTermId);
            }
        }

        app(SecurityAuditService::class)->record(
            'user_management',
            $this->isEditing ? 'user_updated' : 'user_created',
            auth()->user(),
            $user,
            ['role' => $this->roleName()],
        );

        $this->closeUserModal();

        if ($generatedPassword !== null) {
            $this->revealGeneratedPassword($generatedPassword);
        }

        $this->resetPage();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function saveUserPayload(array $payload): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $userId = (int) ($payload['id'] ?? 0);

        $this->editingUserId = $userId > 0 ? $userId : null;
        $this->isEditing = $this->editingUserId !== null;
        $this->firstName = (string) ($payload['firstName'] ?? '');
        $this->middleName = (string) ($payload['middleName'] ?? '');
        $this->lastName = (string) ($payload['lastName'] ?? '');
        $this->email = (string) ($payload['email'] ?? '');
        $this->userCode = (string) ($payload['userCode'] ?? '');
        $this->departmentId = filled($payload['departmentId'] ?? null) ? (string) $payload['departmentId'] : '';
        $this->addedAcademicTermId = filled($payload['addedAcademicTermId'] ?? null) ? (string) $payload['addedAcademicTermId'] : '';
        $this->status = (string) ($payload['status'] ?? 'active');
        $this->password = (string) ($payload['password'] ?? '');
        $this->password_confirmation = (string) ($payload['passwordConfirmation'] ?? '');

        $this->showOnlyModal('showUserModal');
        $this->saveUser();
    }

    public function deleteUser(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $user = $this->baseQuery()->findOrFail($userId);

        if ($user->id === auth()->id()) {
            throw ValidationException::withMessages([
                'user' => 'You cannot delete your own account.',
            ]);
        }

        $user->delete();
        app(SecurityAuditService::class)->record(
            'user_management',
            'user_deleted',
            auth()->user(),
            $user,
            ['role' => $this->roleName()],
        );
        $this->resetPage();
    }

    public function confirmResetUserPassword(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->baseQuery()->findOrFail($userId);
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
        $this->ensurePermissionAccess($this->requiredPermission());

        if ($this->pendingResetUserPasswordId === null) {
            $this->cancelResetUserPassword();

            return;
        }

        $user = $this->baseQuery()->findOrFail($this->pendingResetUserPasswordId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $temporaryPassword = $passwordResetService->reset($user, $actor);

        $this->cancelResetUserPassword();
        $this->revealGeneratedPassword($temporaryPassword);
    }

    public function confirmResetUserEmail(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $user = $this->baseQuery()->with('roles:id,name')->findOrFail($userId);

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
        $this->ensurePermissionAccess($this->requiredPermission());

        if ($this->pendingResetUserEmailId === null) {
            $this->cancelResetUserEmail();

            return;
        }

        $user = $this->baseQuery()->with('roles:id,name')->findOrFail($this->pendingResetUserEmailId);
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        $emailResetService->reset($user, $actor);

        $this->cancelResetUserEmail();
        $this->dispatch('toast', message: "Email reset for {$user->name}. They will be prompted to set and verify a new email on next login.", type: 'success');
    }

    public function confirmDeleteUser(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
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
        $this->ensurePermissionAccess($this->requiredPermission());

        if ($this->pendingDeleteUserId !== null) {
            $this->deleteUser($this->pendingDeleteUserId);
        }

        $this->cancelDeleteUser();
    }

    public function confirmDeleteSelectedUsers(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        if ($this->selectedUserIds === []) {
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
        $this->ensurePermissionAccess($this->requiredPermission());

        if ($this->selectedUserIds === []) {
            $this->cancelDeleteSelectedUsers();

            return;
        }

        $deletableIds = User::query()
            ->visibleTo(auth()->user())
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', $this->roleName()))
            ->whereKey($this->selectedUserIds)
            ->whereKeyNot(auth()->id())
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if ($deletableIds !== []) {
            User::query()->whereKey($deletableIds)->delete();
            app(SecurityAuditService::class)->record(
                'user_management',
                'users_bulk_deleted',
                auth()->user(),
                context: ['user_ids' => $deletableIds, 'role' => $this->roleName()],
            );
        }

        $this->clearSelection();
        $this->cancelDeleteSelectedUsers();
        $this->resetPage();
    }

    public function selectedHasActive(): bool
    {
        if ($this->selectedUserIds === []) {
            return false;
        }

        return $this->baseQuery()
            ->whereKey($this->selectedUserIds)
            ->where('status', 'active')
            ->exists();
    }

    public function selectedHasInactive(): bool
    {
        if ($this->selectedUserIds === []) {
            return false;
        }

        return $this->baseQuery()
            ->whereKey($this->selectedUserIds)
            ->where('status', '!=', 'active')
            ->exists();
    }

    public function confirmBulkDeactivateUsers(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        if ($this->selectedUserIds === []) {
            $this->addError('bulk', 'Select at least one user account.');

            return;
        }

        $this->resetValidation('bulk');
        $this->showBulkDeactivateUsersModal = true;
    }

    public function cancelBulkDeactivateUsers(): void
    {
        $this->showBulkDeactivateUsersModal = false;
    }

    public function proceedBulkDeactivateUsers(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->showBulkDeactivateUsersModal = false;
        $this->bulkSetUserStatus('inactive');
    }

    public function bulkSetUserStatus(string $status): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        if (! in_array($status, ['active', 'inactive'], true)) {
            return;
        }

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        if ($ids === []) {
            $this->addError('bulk', 'Select at least one user account.');

            return;
        }

        $users = $this->baseQuery()
            ->whereKey($ids)
            ->whereKeyNot(auth()->id())
            ->get()
            ->reject(fn (User $user): bool => $user->isProtectedSuperAdmin());

        if ($users->isEmpty()) {
            $this->addError('bulk', 'No eligible accounts selected.');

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
                    ['status' => $status, 'role' => $this->roleName()],
                );
            }
        });

        $count = $users->count();
        $skipped = count($ids) - $count;
        $this->clearSelection();
        $this->resetValidation('bulk');
        $verb = $status === 'active' ? 'activated' : 'deactivated';
        $suffix = $skipped > 0 ? " ({$skipped} skipped)" : '';
        $this->dispatch('toast', message: "{$count} account(s) {$verb}{$suffix}.", type: 'success');
    }

    public function openBulkDepartmentModal(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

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
        $this->ensurePermissionAccess($this->requiredPermission());

        $validated = $this->validate([
            'bulkDepartmentId' => ['required', 'integer', 'exists:departments,id'],
        ]);

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = $this->baseQuery()
            ->whereKey($ids)
            ->get()
            ->reject(fn (User $user): bool => $user->isProtectedSuperAdmin());

        if ($users->isEmpty()) {
            $this->cancelBulkDepartment();
            $this->addError('bulk', 'No eligible accounts selected.');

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
            ['count' => $count, 'department_id' => (int) $validated['bulkDepartmentId'], 'role' => $this->roleName()],
        );

        $this->cancelBulkDepartment();
        $this->clearSelection();
        $this->dispatch('toast', message: "Department updated for {$count} account(s).", type: 'success');
    }

    public function exportSelectedUsers(): StreamedResponse
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $ids = collect($this->selectedUserIds)->map(static fn (mixed $id): int => (int) $id)->filter()->unique()->values()->all();
        $users = $this->filteredQuery()
            ->when($ids !== [], fn (Builder $query): Builder => $query->whereKey($ids))
            ->get();

        $emailOnly = $this->usesEmailOnlyIdentifier();
        $idHeader = $this->roleName() === 'student' ? 'Student Number' : 'Employee ID';
        $filename = sprintf('%s-selected.csv', str($this->roleName())->plural()->slug());

        return response()->streamDownload(function () use ($users, $idHeader, $emailOnly): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, $emailOnly
                ? ['Name', 'Email', 'Department', 'Status']
                : [$idHeader, 'Name', 'Email', 'Department', 'Status']);

            foreach ($users as $u) {
                $row = $emailOnly
                    ? [$u->name, $u->email, $u->department?->name ?? '', $u->status]
                    : [$u->user_code, $u->name, $u->email, $u->department?->name ?? '', $u->status];
                fputcsv($stream, CsvSanitizer::row($row));
            }

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importUsers(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->resetValidation();
        $this->importFile = null;
        $this->importErrors = [];
        $this->showOnlyModal('showImportModal');
    }

    public function closeImportModal(): void
    {
        $this->showImportModal = false;
        $this->importFile = null;
        $this->resetValidation();
    }

    public function processImport(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $validated = $this->validate([
            'importFile' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:20480'],
        ]);

        /** @var UploadedFile $importFile */
        $importFile = $validated['importFile'];
        $importService = app(RoleUserImportService::class);
        $chunkedService = app(ChunkedImportService::class);

        try {
            // Quick row count estimate to decide sync vs chunked
            $estimatedRows = $this->estimateRowCount($importFile);

            if ($estimatedRows < 200) {
                // Synchronous import for small files
                $summary = $importService->import($this->roleName(), $importFile);

                if ($summary['created'] === 0 && $summary['updated'] === 0 && $summary['failed'] > 0 && $summary['skipped'] === 0) {
                    $this->importErrors = $summary['errors'];
                    $this->storeLatestImportStatus($summary);
                    $this->closeImportModal();
                    $this->resetPage();

                    $this->toolbarMessage = sprintf(
                        'Import finished for %s: %d created, %d updated, %d skipped, %d failed.',
                        strtolower($this->titleLabel()),
                        $summary['created'],
                        $summary['updated'],
                        $summary['skipped'],
                        $summary['failed']
                    );

                    return;
                }

                $this->storeLatestImportStatus($summary);
                $this->importErrors = $summary['errors'];
                $this->toolbarMessage = sprintf(
                    'Import finished for %s: %d created, %d updated, %d skipped, %d failed.',
                    strtolower($this->titleLabel()),
                    $summary['created'],
                    $summary['updated'],
                    $summary['skipped'],
                    $summary['failed']
                );

                $this->closeImportModal();
                $this->resetPage();
            } else {
                // Chunked import for large files

                // Warn if using sync queue which can timeout for large imports
                $queueDriver = config('queue.default');
                if ($queueDriver === 'sync' && $estimatedRows >= 500) {
                    logger()->warning(
                        'Large import queued with sync driver. This may cause request timeout. '.
                        "Role: {$this->roleName()}, rows: {$estimatedRows}, chunks: ".intval(ceil($estimatedRows / 50))
                    );
                }

                $result = $chunkedService->startChunkedImport(
                    $this->roleName(),
                    $importFile,
                    auth()->id(),
                );

                if ($result['total_chunks'] === 0) {
                    // No data rows — fall back to sync to get proper error
                    $importService->import($this->roleName(), $importFile);

                    return;
                }

                $this->activeImportSessionUuid = $result['session_uuid'];
                $this->activeImportTotalChunks = $result['total_chunks'];
                $this->activeImportTotalRows = $result['total_rows'];
                $this->activeImportProcessedChunks = 0;
                $this->activeImportCreatedCount = 0;
                $this->activeImportUpdatedCount = 0;
                $this->activeImportSkippedCount = 0;
                $this->activeImportFailedCount = 0;
                $this->activeImportStatus = 'processing';
                $this->chunkStatuses = [];
                $this->activeImportErrors = [];

                $this->showImportModal = false;
                $this->showOnlyModal('showImportProgressModal');

                // Immediately poll once to populate UI state (important for sync queue / test mode)
                $this->refreshImportProgress();

                // If session already completed (sync queue), set toolbar directly
                $session = ImportSession::where('session_uuid', $result['session_uuid'])->first();
                if ($session && $session->status === 'completed') {
                    $summary = [
                        'created' => $session->created_count,
                        'updated' => $session->updated_count,
                        'skipped' => $session->skipped_count,
                        'failed' => $session->failed_count,
                        'errors' => $this->activeImportErrors,
                        'imported_at' => now()->toDateTimeString(),
                        'performed_by' => auth()->user()->name ?? 'System',
                    ];
                    $this->storeLatestImportStatus($summary);
                    $this->toolbarMessage = sprintf(
                        'Import finished for %s: %d created, %d updated, %d skipped, %d failed.',
                        strtolower($this->titleLabel()),
                        $session->created_count,
                        $session->updated_count,
                        $session->skipped_count,
                        $session->failed_count
                    );
                    $this->closeImportProgressModal();
                }
            }
        } catch (\RuntimeException|SpreadsheetReaderException $exception) {
            throw ValidationException::withMessages([
                'importFile' => $exception->getMessage(),
            ]);
        } catch (\Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages([
                'importFile' => 'An unexpected error occurred during import: '.$exception->getMessage(),
            ]);
        }
    }

    /**
     * Estimate row count from file to decide sync vs chunked.
     * Uses file size as a heuristic. Files < ~100KB are treated as
     * small (likely < 200 rows) and use synchronous import.
     * Larger files use chunked background processing.
     */
    private function estimateRowCount(UploadedFile $file): int
    {
        $size = $file->getSize();

        // Files >= 100KB are treated as large — chunked processing
        if ($size !== false && $size >= 100 * 1024) {
            return 500;
        }

        // Files < 100KB are treated as small — sync processing
        // We don't need to count actual rows; file size is sufficient
        return 100;
    }

    public function showLatestImportStatus(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $snapshot = $this->latestImportStatus();

        if ($snapshot === null) {
            $this->toolbarMessage = sprintf('No import status available yet for %s.', strtolower($this->titleLabel()));

            return;
        }

        $this->toolbarMessage = sprintf(
            'Last import (%s) by %s: %d created, %d updated, %d skipped, %d failed.',
            $snapshot['imported_at'],
            $snapshot['performed_by'],
            $snapshot['created'],
            $snapshot['updated'],
            $snapshot['skipped'],
            $snapshot['failed']
        );
    }

    /**
     * Synchronize import progress before each Livewire refresh.
     */
    public function hydrate(): void
    {
        $this->refreshImportProgress();
    }

    private function refreshImportProgress(): void
    {
        if ($this->activeImportSessionUuid === null) {
            return;
        }

        $session = ImportSession::query()
            ->where('session_uuid', $this->activeImportSessionUuid)
            ->with(['chunks' => function ($q) {
                $q->select('import_session_id', 'chunk_index', 'status', 'created_count', 'updated_count', 'skipped_count', 'failed_count', 'errors')
                    ->orderBy('chunk_index');
            }])
            ->first();

        if (! $session) {
            return;
        }

        $this->activeImportProcessedChunks = $session->processed_chunks;
        $this->activeImportCreatedCount = $session->created_count;
        $this->activeImportUpdatedCount = $session->updated_count;
        $this->activeImportSkippedCount = $session->skipped_count;
        $this->activeImportFailedCount = $session->failed_count;

        $this->chunkStatuses = $session->chunks->map(fn ($chunk) => [
            'chunk_index' => $chunk->chunk_index,
            'status' => $chunk->status,
            'created_count' => $chunk->created_count,
            'updated_count' => $chunk->updated_count,
            'skipped_count' => $chunk->skipped_count,
            'failed_count' => $chunk->failed_count,
            'errors' => $chunk->errors,
        ])->all();

        // Collect all errors from chunks
        $allErrors = [];
        foreach ($session->chunks as $chunk) {
            if (! empty($chunk->errors)) {
                foreach ($chunk->errors as $err) {
                    $allErrors[] = "Row {$err['row']}, column {$err['column']}: {$err['message']}";
                }
            }
        }
        $this->activeImportErrors = $allErrors;

        if (in_array($session->status, ['completed', 'failed'], true)) {
            $this->activeImportStatus = $session->status;

            // Store final status in system setting
            $summary = [
                'created' => $session->created_count,
                'updated' => $session->updated_count,
                'skipped' => $session->skipped_count,
                'failed' => $session->failed_count,
                'errors' => array_slice($allErrors, 0, 50),
                'imported_at' => now()->toDateTimeString(),
                'performed_by' => auth()->user()->name ?? 'System',
            ];
            $this->storeLatestImportStatus($summary);
            $this->toolbarMessage = sprintf(
                'Import finished for %s: %d created, %d updated, %d skipped, %d failed.',
                strtolower($this->titleLabel()),
                $session->created_count,
                $session->updated_count,
                $session->skipped_count,
                $session->failed_count
            );
        }
    }

    /**
     * Check for in-progress session on page load and resume polling.
     */
    public function checkInProgressImport(): void
    {
        $inProgress = ImportSession::query()
            ->where('user_id', auth()->id())
            ->whereIn('status', ['processing'])
            ->where('created_at', '>', now()->subHours(2))
            ->latest()
            ->first();

        if ($inProgress) {
            $this->activeImportSessionUuid = $inProgress->session_uuid;
            $this->activeImportTotalChunks = $inProgress->total_chunks;
            $this->activeImportTotalRows = $inProgress->total_rows;
            $this->activeImportStatus = 'processing';
            $this->showOnlyModal('showImportProgressModal');

            // Immediately poll to get current state
            $this->refreshImportProgress();
        }
    }

    public function closeImportProgressModal(): void
    {
        $this->showImportProgressModal = false;
        $this->activeImportSessionUuid = null;
        $this->activeImportStatus = 'idle';
        $this->chunkStatuses = [];
        $this->activeImportErrors = [];
    }

    /**
     * Computed: whether an import is currently in progress.
     */
    public function getIsImportingProperty(): bool
    {
        return $this->activeImportSessionUuid !== null
            && in_array($this->activeImportStatus, ['processing', 'pending'], true);
    }

    public function dismissToolbarMessage(): void
    {
        $this->toolbarMessage = '';
    }

    public function downloadTemplate(): BinaryFileResponse
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        return app(RoleUserImportService::class)->downloadExcelTemplate($this->roleName());
    }

    public function downloadCsvTemplate(): BinaryFileResponse
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        return app(RoleUserImportService::class)->downloadCsvTemplate($this->roleName());
    }

    public function downloadGuide(): StreamedResponse
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $roleLabel = $this->titleLabel();
        $roleName = $this->roleName();
        $fileName = $roleName.'-upload-guide.txt';

        if ($roleName === 'student') {
            $guideLines = [
                'Upload Guide for '.$roleLabel,
                '',
                '1. Accepted file types:',
                '- Excel (.xlsx, preferred)',
                '- Excel 97-2003 (.xls)',
                '- CSV (.csv)',
                '',
                '2. Required columns:',
                '- STUDENT NUMBER (e.g., 2022-09-00862)',
                '- Name (format: LASTNAME, FIRSTNAME MIDDLE)',
                '  Example: DELA CRUZ, JUAN C.',
                '',
                '3. Optional columns:',
                '- Year Level (1ST, 2ND, 3RD, 4TH, 5TH, or EXIT)',
                '- Course/Program (must match an existing department name exactly)',
                '- Scholarship Type (e.g., MLALAF, MLALAF-EXTENSION, INSTITUTIONAL)',
                '',
                '4. Notes:',
                '- Keep the first row as headers.',
                '- The Name column is parsed automatically: "LastName, FirstName MiddleName".',
                '- Course/Program names must exactly match an existing Department/Course record.',
                '- Invalid rows report the row number and column name that failed.',
            ];
        } else {
            $guideLines = [
                'Upload Guide for '.$roleLabel,
                '',
                '1. Accepted file types:',
                '- Excel (.xlsx, preferred)',
                '- Excel 97-2003 (.xls)',
                '- CSV (.csv)',
                '',
                '2. Required columns:',
                '- first_name',
                '- last_name',
                '- user_code',
                '',
                '3. Optional columns:',
                '- email',
                '- middle_name',
                '- department',
                '- status (active or inactive)',
                '- password',
                '',
                '4. Notes:',
                '- Keep the first row as headers.',
                '- The download template includes sample rows and highlights required headers.',
                '- Keep user_code unique within the file and across existing records.',
                '- Department names must exactly match an existing department.',
                '- Invalid rows report the row number and column name that failed.',
                '- Leave password blank if you want a system-generated password for new users.',
            ];
        }

        $content = implode(PHP_EOL, $guideLines).PHP_EOL;

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, $fileName, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function render(): View
    {
        return view('livewire.user-management.managed-role-users', [
            'records' => $this->actionsOnly
                ? collect()
                : $this->filteredQuery()->paginate($this->perPage),
            'canViewAcademicTermFilter' => $this->canViewAcademicTermFilter(),
            'departmentOptions' => app(DepartmentDirectory::class)->options(),
            'academicTermOptions' => $this->academicTermOptions(),
            'moduleTitle' => $this->titleLabel(),
            'roleName' => $this->roleName(),
            'routeName' => $this->routeName(),
            'viewingUser' => $this->viewingUserId === null
                ? null
                : $this->baseQuery()->find($this->viewingUserId),
        ]);
    }

    private function filteredQuery(): Builder
    {
        $query = $this->baseQuery()
            ->when(
                $this->search !== '',
                fn (Builder $builder): Builder => $builder->where(function (Builder $inner): void {
                    $inner
                        ->where('name', 'like', '%'.$this->search.'%')
                        ->orWhere('email', 'like', '%'.$this->search.'%')
                        ->orWhere('user_code', 'like', '%'.$this->search.'%');
                })
            )
            ->when(
                $this->statusFilter !== 'all',
                fn (Builder $builder): Builder => $builder->where('status', $this->statusFilter),
            )
            ->when(
                $this->departmentFilter !== 'all',
                fn (Builder $builder): Builder => $builder->whereIn('department_id', app(DepartmentDirectory::class)->departmentIdsFor((int) $this->departmentFilter)),
            );

        return $this->applyAcademicTermScope($query)
            ->orderBy('name');
    }

    private function baseQuery(): Builder
    {
        return User::query()
            ->visibleTo(auth()->user())
            ->with(['department:id,name', 'roles:id,name', 'addedAcademicTerm:id,academic_year_start,academic_year_end,semester', 'academicTerms:id,academic_year_start,academic_year_end,semester'])
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', $this->roleName()));
    }

    protected function applyAcademicTermScope(Builder $query): Builder
    {
        if (! $this->canViewAcademicTermFilter()) {
            $termId = AcademicTerm::activeId();

            if ($termId === null) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas('academicTerms', fn (Builder $termQuery): Builder => $termQuery->whereKey($termId));
        }

        if ($this->termScope === 'all') {
            return $query;
        }

        $termId = $this->termScope === 'current'
            ? AcademicTerm::activeId()
            : $this->selectedTermId();

        if ($termId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('academicTerms', fn (Builder $termQuery): Builder => $termQuery->whereKey($termId));
    }

    /**
     * @return array<string, string>
     */
    private function academicTermOptions(): array
    {
        $options = [
            'current' => 'Current Active Term',
            'all' => 'Show All Academic Terms',
        ];

        $termOptions = AcademicTerm::query()
            ->orderByDesc('academic_year_start')
            ->orderByDesc('id')
            ->get()
            ->mapWithKeys(fn (AcademicTerm $term): array => [
                'term:'.$term->id => $term->label,
            ])
            ->all();

        return [...$options, ...$termOptions];
    }

    protected function usesEmailOnlyIdentifier(): bool
    {
        return in_array($this->roleName(), ['cell_group_leader', 'pastor'], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        $emailOnly = $this->usesEmailOnlyIdentifier();

        return [
            'firstName' => ['required', 'string', 'max:255'],
            'middleName' => ['nullable', 'string', 'max:255'],
            'lastName' => ['required', 'string', 'max:255'],
            'email' => [$emailOnly ? 'required' : 'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingUserId)],
            'userCode' => [$emailOnly ? 'nullable' : 'required', 'string', 'max:255', Rule::unique('users', 'user_code')->ignore($this->editingUserId)],
            'departmentId' => ['nullable', Rule::exists('departments', 'id')],
            'addedAcademicTermId' => ['nullable', Rule::exists('academic_terms', 'id')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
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
            'password.same' => 'Password confirmation does not match.',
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
        $this->addedAcademicTermId = (string) (AcademicTerm::activeId() ?? '');
        $this->status = 'active';
        $this->password = '';
        $this->password_confirmation = '';
    }

    /**
     * @return array<int, int>
     */
    private function currentUserIds(): array
    {
        return $this->filteredQuery()
            ->limit($this->perPage)
            ->pluck('id')
            ->map(static fn (mixed $value): int => (int) $value)
            ->all();
    }

    private function nullableString(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function selectedTermId(): ?int
    {
        if (! str_starts_with($this->termScope, 'term:')) {
            return null;
        }

        $termId = (int) str_replace('term:', '', $this->termScope);

        return $termId > 0 ? $termId : null;
    }

    private function clearSelection(): void
    {
        $this->selectPage = false;
        $this->selectedUserIds = [];
    }

    private function canViewAcademicTermFilter(): bool
    {
        $user = auth()->user();

        return $user !== null
            && ($user->hasRole('superadmin') || $user->can('academic_terms.manage'));
    }

    /**
     * @param  array{created: int, updated: int, skipped: int, failed: int, errors?: array<int, string>}  $summary
     */
    private function storeLatestImportStatus(array $summary): void
    {
        $key = sprintf('imports.%s.latest_status', $this->roleName());
        $performedBy = auth()->user()?->name ?? 'System';

        $payload = [
            'created' => (int) ($summary['created'] ?? 0),
            'updated' => (int) ($summary['updated'] ?? 0),
            'skipped' => (int) ($summary['skipped'] ?? 0),
            'failed' => (int) ($summary['failed'] ?? 0),
            'performed_by' => $performedBy,
            'imported_at' => now()->format('Y-m-d h:i A'),
        ];

        SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => json_encode($payload, JSON_THROW_ON_ERROR),
                'type' => 'json',
                'group' => 'imports',
                'description' => sprintf('Latest import status for %s module', $this->titleLabel()),
                'updated_by' => auth()->id(),
            ]
        );
    }

    /**
     * @return array{created: int, updated: int, skipped: int, failed: int, performed_by: string, imported_at: string}|null
     */
    private function latestImportStatus(): ?array
    {
        $key = sprintf('imports.%s.latest_status', $this->roleName());

        $rawValue = SystemSetting::query()
            ->where('key', $key)
            ->value('value');

        if ($rawValue === null || $rawValue === '') {
            return null;
        }

        try {
            /** @var array<string, mixed> $payload */
            $payload = json_decode((string) $rawValue, true, flags: JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }

        return [
            'created' => (int) ($payload['created'] ?? 0),
            'updated' => (int) ($payload['updated'] ?? 0),
            'skipped' => (int) ($payload['skipped'] ?? 0),
            'failed' => (int) ($payload['failed'] ?? 0),
            'performed_by' => (string) ($payload['performed_by'] ?? 'System'),
            'imported_at' => (string) ($payload['imported_at'] ?? now()->format('Y-m-d h:i A')),
        ];
    }
}
