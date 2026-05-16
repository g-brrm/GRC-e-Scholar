<?php

namespace App\Livewire\UserManagement;

use App\Livewire\Concerns\EnsuresSuperAdminAccess;
use App\Models\AcademicTerm;
use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\UserPasswordGenerator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

abstract class ManagedRoleUsers extends Component
{
    use EnsuresSuperAdminAccess;
    use WithFileUploads;
    use WithPagination;

    public string $search = '';

    public int $perPage = 10;

    public string $statusFilter = 'all';

    public string $departmentFilter = 'all';

    public string $termScope = 'current';

    public string $toolbarMessage = '';

    public bool $showImportModal = false;

    public mixed $importFile = null;

    public bool $showDeleteUserModal = false;

    public ?int $pendingDeleteUserId = null;

    public bool $showUserModal = false;

    public bool $isEditing = false;

    public ?int $editingUserId = null;

    public string $firstName = '';

    public string $middleName = '';

    public string $lastName = '';

    public string $email = '';

    public string $userCode = '';

    public ?int $departmentId = null;

    public ?int $addedAcademicTermId = null;

    public string $status = 'active';

    public string $password = '';

    public string $password_confirmation = '';

    abstract protected function roleName(): string;

    abstract protected function titleLabel(): string;

    abstract protected function routeName(): string;

    abstract protected function requiredPermission(): string;

    public function mount(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->addedAcademicTermId = AcademicTerm::activeId();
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
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->resetForm();
        $this->showUserModal = true;
        $this->isEditing = false;
    }

    public function openEditModal(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $user = $this->baseQuery()->findOrFail($userId);

        $this->editingUserId = $user->id;
        $this->isEditing = true;
        $this->showUserModal = true;
        $this->firstName = (string) $user->first_name;
        $this->middleName = (string) ($user->middle_name ?? '');
        $this->lastName = (string) $user->last_name;
        $this->email = (string) ($user->email ?? '');
        $this->userCode = (string) $user->user_code;
        $this->departmentId = $user->department_id;
        $this->addedAcademicTermId = $user->added_academic_term_id;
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
            ? User::query()->findOrFail($this->editingUserId)
            : new User;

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
            'department_id' => $validated['departmentId'],
            'added_academic_term_id' => $validated['addedAcademicTermId'],
            'status' => $validated['status'],
            'password_decision_required' => false,
            'password_decision_made_at' => now(),
        ]);

        if (! $this->isEditing) {
            $user->email_verified_at = now();
        }

        $password = $this->nullableString($validated['password'] ?? '');

        if ($password === null && ! $this->isEditing) {
            $password = UserPasswordGenerator::generate($validated['lastName'], $validated['userCode']);
        }

        if ($password !== null) {
            $user->password = Hash::make($password);
        }

        $user->save();

        if (! $user->hasRole($this->roleName())) {
            $user->assignRole($this->roleName());
        }

        if ($validated['addedAcademicTermId'] !== null) {
            $existingTermIds = $user->academicTerms()->pluck('academic_terms.id')->all();

            if (! in_array((int) $validated['addedAcademicTermId'], array_map('intval', $existingTermIds), true)) {
                $user->academicTerms()->attach($validated['addedAcademicTermId']);
            }
        }

        $this->closeUserModal();
        $this->resetPage();
    }

    public function deleteUser(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $user = $this->baseQuery()->findOrFail($userId);
        $user->delete();
        $this->resetPage();
    }

    public function confirmDeleteUser(int $userId): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->pendingDeleteUserId = $userId;
        $this->showDeleteUserModal = true;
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

    public function importUsers(): void
    {
        $this->ensurePermissionAccess($this->requiredPermission());
        $this->resetValidation();
        $this->importFile = null;
        $this->showImportModal = true;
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
            'importFile' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        /** @var UploadedFile $importFile */
        $importFile = $validated['importFile'];

        [$headers, $rows] = $this->parseImportCsv($importFile);
        $summary = $this->importRows($headers, $rows);

        $this->storeLatestImportStatus($summary);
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

    public function dismissToolbarMessage(): void
    {
        $this->toolbarMessage = '';
    }

    public function downloadTemplate(): StreamedResponse
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $roleName = $this->roleName();
        $roleCode = strtoupper(Str::substr($roleName, 0, 3));
        $fileName = $roleName.'-import-template.csv';

        $headers = ['first_name', 'middle_name', 'last_name', 'email', 'user_code', 'department', 'status', 'password'];
        $exampleRows = [
            ['Juan', 'Dela', 'Dela Cruz', $roleName.'.sample1@school.local', $roleCode.'-0001', 'IT Department', 'active', ''],
            ['Maria', '', 'Santos', $roleName.'.sample2@school.local', $roleCode.'-0002', 'Registrar', 'inactive', ''],
        ];

        return response()->streamDownload(function () use ($headers, $exampleRows): void {
            $stream = fopen('php://output', 'wb');

            if ($stream === false) {
                return;
            }

            fputcsv($stream, $headers);

            foreach ($exampleRows as $row) {
                fputcsv($stream, $row);
            }

            fclose($stream);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function downloadGuide(): StreamedResponse
    {
        $this->ensurePermissionAccess($this->requiredPermission());

        $roleLabel = $this->titleLabel();
        $roleName = $this->roleName();
        $fileName = $roleName.'-upload-guide.txt';

        $guideLines = [
            'Upload Guide for '.$roleLabel,
            '',
            '1. Accepted file type in this module:',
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
            '- Keep user_code unique.',
            '- Leave password blank if you want system-generated password on manual create.',
            '- This guide button is for template reference while full import workflow is being migrated.',
        ];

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
            'records' => $this->filteredQuery()->simplePaginate($this->perPage),
            'departmentOptions' => Department::query()->orderBy('name')->pluck('name', 'id')->toArray(),
            'academicTermOptions' => $this->academicTermOptions(),
            'moduleTitle' => $this->titleLabel(),
            'roleName' => $this->roleName(),
            'routeName' => $this->routeName(),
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
                fn (Builder $builder): Builder => $builder->where('department_id', (int) $this->departmentFilter),
            );

        return $this->applyAcademicTermScope($query)
            ->orderBy('name');
    }

    private function baseQuery(): Builder
    {
        return User::query()
            ->with(['department:id,name', 'roles:id,name', 'addedAcademicTerm:id,academic_year_start,academic_year_end,semester', 'academicTerms:id,academic_year_start,academic_year_end,semester'])
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', $this->roleName()));
    }

    private function applyAcademicTermScope(Builder $query): Builder
    {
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
            'departmentId' => ['nullable', Rule::exists('departments', 'id')],
            'addedAcademicTermId' => ['nullable', Rule::exists('academic_terms', 'id')],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => ['nullable', 'string', 'min:8', 'same:password_confirmation'],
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
        $this->departmentId = null;
        $this->addedAcademicTermId = AcademicTerm::activeId();
        $this->status = 'active';
        $this->password = '';
        $this->password_confirmation = '';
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

    /**
     * @return array{0: array<int, string>, 1: array<int, array{line: int, values: array<int, string>}>}
     */
    private function parseImportCsv(UploadedFile $importFile): array
    {
        $stream = fopen($importFile->getRealPath(), 'rb');

        if ($stream === false) {
            throw new \RuntimeException('Unable to read uploaded CSV file.');
        }

        $rawHeaders = fgetcsv($stream);

        if ($rawHeaders === false || $rawHeaders === [null]) {
            fclose($stream);
            throw new \RuntimeException('CSV file is empty.');
        }

        $headers = collect($rawHeaders)
            ->map(fn (mixed $header): string => Str::of((string) $header)
                ->trim()
                ->lower()
                ->replace(' ', '_')
                ->replace('-', '_')
                ->toString())
            ->values()
            ->all();

        $requiredHeaders = ['first_name', 'last_name', 'user_code'];

        foreach ($requiredHeaders as $requiredHeader) {
            if (! in_array($requiredHeader, $headers, true)) {
                fclose($stream);
                throw new \RuntimeException('CSV is missing required header: '.$requiredHeader);
            }
        }

        /** @var array<int, array{line: int, values: array<int, string>}> $rows */
        $rows = [];
        $lineNumber = 1;

        while (($row = fgetcsv($stream)) !== false) {
            $lineNumber++;

            $normalizedValues = collect($row)
                ->map(fn (mixed $value): string => trim((string) $value))
                ->all();

            if (collect($normalizedValues)->every(fn (string $value): bool => $value === '')) {
                continue;
            }

            $rows[] = [
                'line' => $lineNumber,
                'values' => $normalizedValues,
            ];
        }

        fclose($stream);

        return [$headers, $rows];
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array{line: int, values: array<int, string>}>  $rows
     * @return array{created: int, updated: int, skipped: int, failed: int}
     */
    private function importRows(array $headers, array $rows): array
    {
        $summary = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
        ];

        $activeAcademicTermId = AcademicTerm::activeId();

        foreach ($rows as $row) {
            $lineNumber = $row['line'];
            $data = $this->rowToAssociativeData($headers, $row['values']);

            $firstName = trim((string) ($data['first_name'] ?? ''));
            $lastName = trim((string) ($data['last_name'] ?? ''));
            $userCode = trim((string) ($data['user_code'] ?? ''));

            if ($firstName === '' || $lastName === '' || $userCode === '') {
                $summary['skipped']++;

                continue;
            }

            $status = strtolower(trim((string) ($data['status'] ?? 'active')));

            if (! in_array($status, ['active', 'inactive'], true)) {
                $status = 'active';
            }

            $email = $this->nullableString((string) ($data['email'] ?? ''));
            $departmentName = $this->nullableString((string) ($data['department'] ?? ''));
            $middleName = $this->nullableString((string) ($data['middle_name'] ?? ''));
            $password = $this->nullableString((string) ($data['password'] ?? ''));

            try {
                DB::transaction(function () use (
                    &$summary,
                    $activeAcademicTermId,
                    $departmentName,
                    $email,
                    $firstName,
                    $lastName,
                    $middleName,
                    $password,
                    $status,
                    $userCode
                ): void {
                    $user = User::query()->where('user_code', $userCode)->first();
                    $isNewUser = $user === null;

                    if ($user !== null && ! $user->hasRole($this->roleName())) {
                        $summary['skipped']++;

                        return;
                    }

                    $departmentId = $this->resolveDepartmentId($departmentName);

                    if ($user === null) {
                        $user = new User;
                        $user->email_verified_at = now();
                        $summary['created']++;
                    } else {
                        $summary['updated']++;
                    }

                    $user->fill([
                        'first_name' => $firstName,
                        'middle_name' => $middleName,
                        'last_name' => $lastName,
                        'email' => $email,
                        'user_code' => $userCode,
                        'department_id' => $departmentId,
                        'status' => $status,
                        'added_academic_term_id' => $activeAcademicTermId,
                        'password_decision_required' => false,
                        'password_decision_made_at' => now(),
                    ]);

                    if ($password !== null) {
                        $user->password = Hash::make($password);
                    } elseif ($isNewUser) {
                        $user->password = Hash::make(UserPasswordGenerator::generate($lastName, $userCode));
                    }

                    $user->save();

                    if (! $user->hasRole($this->roleName())) {
                        $user->assignRole($this->roleName());
                    }

                    if ($activeAcademicTermId !== null) {
                        $existingTermIds = $user->academicTerms()->pluck('academic_terms.id')->map(fn (mixed $id): int => (int) $id)->all();

                        if (! in_array($activeAcademicTermId, $existingTermIds, true)) {
                            $user->academicTerms()->attach($activeAcademicTermId);
                        }
                    }
                });
            } catch (\Throwable) {
                $summary['failed']++;
                report(new \RuntimeException('Import row failed at line '.$lineNumber));
            }
        }

        return $summary;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, string>  $values
     * @return array<string, string>
     */
    private function rowToAssociativeData(array $headers, array $values): array
    {
        $row = [];

        foreach ($headers as $index => $header) {
            $row[$header] = $values[$index] ?? '';
        }

        return $row;
    }

    private function resolveDepartmentId(?string $departmentName): ?int
    {
        if ($departmentName === null) {
            return null;
        }

        return Department::query()
            ->whereRaw('LOWER(name) = ?', [Str::lower($departmentName)])
            ->value('id');
    }

    /**
     * @param  array{created: int, updated: int, skipped: int, failed: int}  $summary
     */
    private function storeLatestImportStatus(array $summary): void
    {
        $key = sprintf('imports.%s.latest_status', $this->roleName());
        $performedBy = auth()->user()?->name ?? 'System';

        $payload = [
            ...$summary,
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
