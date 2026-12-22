<?php

namespace App\Services;

use App\Exports\ImportTemplateExport;
use App\Models\AcademicTerm;
use App\Models\User;
use App\Support\UserPasswordGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RoleUserImportService
{
    /**
     * Batch size for database transactions.
     * Larger batches = fewer transactions = faster imports.
     * 50 is a safe default for shared hosting with limited resources.
     */
    private const BATCH_SIZE = 50;

    private readonly ImportTemplateService $importTemplateService;

    private readonly ImportValidationService $importValidationService;

    /**
     * @var array<string, int>|null Pre-fetched department name-to-ID map (lowered name => id)
     */
    private ?array $departmentMap = null;

    /**
     * @var array<string, int>|null Pre-fetched existing user codes to ID map
     */
    private ?array $existingUserCodesToIdMap = null;

    /**
     * @var array<string, int>|null Pre-fetched existing email to user_id map
     */
    private ?array $existingEmailMap = null;

    /**
     * @var array<int, array<int, string>>
     */
    private array $existingUserRoleNames = [];

    /**
     * @var array<int, true>|null Pre-fetched model IDs already linked to the target role
     */
    private ?array $existingRoleUserIds = null;

    /**
     * @var array<int, true>|null Pre-fetched user IDs already linked to the active academic term
     */
    private ?array $existingTermUserIds = null;

    private ?int $roleId = null;

    private ?int $activeAcademicTermId = null;

    private ?string $userMorphClass = null;

    public function __construct(
        ?ImportTemplateService $importTemplateService = null,
        ?ImportValidationService $importValidationService = null,
    ) {
        $this->importTemplateService = $importTemplateService ?? app(ImportTemplateService::class);
        $this->importValidationService = $importValidationService ?? app(ImportValidationService::class);
    }

    /**
     * @return array<int, string>
     */
    public function templateHeaders(?string $roleName = null): array
    {
        return $this->importTemplateService->templateHeaders($roleName);
    }

    /**
     * @return array<int, string>
     */
    public function requiredHeaders(?string $roleName = null): array
    {
        return $this->importTemplateService->requiredHeaders($roleName);
    }

    /**
     * @return array<int, array<int, string>>
     */
    public function templateRows(string $roleName): array
    {
        return $this->importTemplateService->templateRows($roleName);
    }

    public function templateExport(string $roleName): ImportTemplateExport
    {
        return $this->importTemplateService->templateExport($roleName);
    }

    /**
     * @return BinaryFileResponse
     */
    public function downloadExcelTemplate(string $roleName)
    {
        return $this->importTemplateService->downloadExcelTemplate(
            $roleName.'-import-template',
            $roleName,
        );
    }

    /**
     * @return BinaryFileResponse
     */
    public function downloadCsvTemplate(string $roleName)
    {
        return $this->importTemplateService->downloadCsvTemplate(
            $roleName.'-import-template',
            $roleName,
        );
    }

    /**
     * @return array{created: int, updated: int, skipped: int, failed: int, errors: array<int, string>}
     */
    public function import(string $roleName, UploadedFile $importFile): array
    {
        // Parse the spreadsheet — throws RuntimeException for structural issues
        // (empty file, missing headers, required columns, no data rows)
        [$headers, $rows] = $this->parseSpreadsheet($importFile, $roleName);

        // Pre-validate row formats before any DB operations using the already-parsed data.
        // This avoids re-parsing the file a second time (IOFactory::load is expensive).
        $validationResult = $this->importValidationService->validateRows($headers, $rows);

        if (! $validationResult['valid']) {
            $formattedErrors = collect($validationResult['errors'])
                ->map(fn (array $error): string => $this->formatError(
                    $error['row'],
                    $error['column'],
                    $error['message'],
                ))
                ->all();

            $failedRowCount = collect($validationResult['errors'])
                ->pluck('row')
                ->unique()
                ->count();

            return [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'failed' => $failedRowCount,
                'errors' => $formattedErrors,
            ];
        }

        return $this->importRows($roleName, $headers, $rows);
    }

    /**
     * Import users from a single spreadsheet across multiple allowed roles
     * (cell_group_leader, pastor, department_head, admin, etc.).
     *
     * @return array{created: int, updated: int, skipped: int, failed: int, errors: array<int, string>}
     */
    public function importUsers(UploadedFile $importFile, ?string $defaultRole = null, bool $allowAttendanceStation = false): array
    {
        [$headers, $rows] = $this->parseSpreadsheet($importFile, 'users');
        $excludedRoles = ['student', 'employee', 'superadmin'];
        if (! $allowAttendanceStation) {
            $excludedRoles[] = 'attendance_station';
        }
        $allowedRoles = array_values(array_diff(PrimaryRoleService::PRIMARY_ROLES, $excludedRoles));
        $normalizedDefault = $defaultRole !== null
            ? (string) Str::of($defaultRole)->trim()->lower()->replace([' ', '-'], '_')
            : '';

        $groupedRows = [];
        $errors = [];
        $failed = 0;

        foreach ($rows as $row) {
            $assoc = $this->rowToAssociativeData($headers, $row['values']);
            $rawRole = trim((string) ($assoc['role'] ?? ''));
            $resolvedRole = $rawRole !== ''
                ? (string) Str::of($rawRole)->lower()->replace([' ', '-'], '_')
                : $normalizedDefault;

            if ($resolvedRole === '' || ! in_array($resolvedRole, $allowedRoles, true)) {
                $failed++;
                $errors[] = $this->formatError(
                    $row['line'],
                    'role',
                    'Invalid or missing role. Allowed: '.implode(', ', $allowedRoles).'.'
                );

                continue;
            }

            $groupedRows[$resolvedRole][] = $row;
        }

        $summary = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => $failed,
            'errors' => $errors,
        ];

        foreach ($groupedRows as $roleName => $roleRows) {
            $groupSummary = $this->importRows($roleName, $headers, $roleRows);
            $summary['created'] += $groupSummary['created'];
            $summary['updated'] += $groupSummary['updated'];
            $summary['skipped'] += $groupSummary['skipped'];
            $summary['failed'] += $groupSummary['failed'];
            $summary['errors'] = [...$summary['errors'], ...$groupSummary['errors']];
        }

        return $summary;
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array{line: int, values: array<int, string>}>}
     */
    private function parseSpreadsheet(UploadedFile $importFile, ?string $roleName = null): array
    {
        $spreadsheet = IOFactory::load($importFile->getRealPath());
        $worksheet = $spreadsheet->getSheet(0);
        $rows = $worksheet->toArray(null, true, true, false);

        if ($rows === []) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            throw new \RuntimeException('The uploaded file is empty.');
        }

        $rawHeaders = array_shift($rows);

        if ($rawHeaders === null || collect($rawHeaders)->every(fn (mixed $value): bool => trim((string) $value) === '')) {
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            throw new \RuntimeException('The uploaded file is missing a header row.');
        }

        $headers = collect($rawHeaders)
            ->map(fn (mixed $header): string => $this->normalizeHeader((string) $header))
            ->values()
            ->all();

        foreach ($this->requiredHeaders($roleName) as $requiredHeader) {
            if (! in_array($requiredHeader, $headers, true)) {
                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet);

                throw new \RuntimeException('The uploaded file is missing required header: '.$requiredHeader);
            }
        }

        /** @var array<int, array{line: int, values: array<int, string>}> $preparedRows */
        $preparedRows = [];

        foreach (array_values($rows) as $index => $row) {
            $lineNumber = $index + 2;
            $values = collect($row)
                ->map(fn (mixed $value): string => trim((string) $value))
                ->values()
                ->all();

            if (collect($values)->every(fn (string $value): bool => $value === '')) {
                continue;
            }

            $preparedRows[] = [
                'line' => $lineNumber,
                'values' => $values,
            ];
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if ($preparedRows === []) {
            throw new \RuntimeException('The uploaded file has no data rows after the header.');
        }

        return [$headers, $preparedRows];
    }

    /**
     * Pre-fetch all reference data in bulk before processing rows.
     * This eliminates N+1 queries during import.
     */
    private function warmCaches(string $roleName): void
    {
        // 1. Pre-fetch department name-to-ID map (case-insensitive, single query)
        $this->departmentMap = app(DepartmentDirectory::class)->nameToCanonicalIdMap();

        // 2. Pre-fetch ALL existing users: user_code => id, email => id (single query)
        $existingUsers = User::query()->select(['id', 'user_code', 'email'])->get();

        $this->existingUserCodesToIdMap = [];
        $this->existingEmailMap = [];

        foreach ($existingUsers as $user) {
            $codeKey = User::normalizeUserCode($user->user_code);
            $this->existingUserCodesToIdMap[$codeKey] = $user->id;

            if ($user->email !== null) {
                $this->existingEmailMap[Str::lower($user->email)] = $user->id;
            }
        }

        $this->existingUserRoleNames = DB::table('model_has_roles as model_roles')
            ->join('roles', 'roles.id', '=', 'model_roles.role_id')
            ->where('model_roles.model_type', (new User)->getMorphClass())
            ->whereIn('model_roles.model_id', $existingUsers->pluck('id')->all())
            ->get(['model_roles.model_id', 'roles.name'])
            ->groupBy('model_id')
            ->map(fn ($roles): array => $roles->pluck('name')->values()->all())
            ->all();

        // 3. Pre-fetch role ID and existing model_has_roles entries (single query)
        $role = Role::query()
            ->where('name', $roleName)
            ->where('guard_name', 'web')
            ->select('id')
            ->first();

        $this->roleId = $role?->id;
        $this->userMorphClass = (new User)->getMorphClass();

        $this->existingRoleUserIds = [];
        if ($this->roleId !== null) {
            $this->existingRoleUserIds = DB::table('model_has_roles')
                ->where('role_id', $this->roleId)
                ->where('model_type', $this->userMorphClass)
                ->pluck('model_id')
                ->mapWithKeys(fn (mixed $id): array => [(int) $id => true])
                ->all();
        }

        // 4. Pre-fetch existing academic_term_user associations (single query)
        $this->activeAcademicTermId = AcademicTerm::activeId();

        $this->existingTermUserIds = [];
        if ($this->activeAcademicTermId !== null) {
            $this->existingTermUserIds = DB::table('academic_term_user')
                ->where('academic_term_id', $this->activeAcademicTermId)
                ->pluck('user_id')
                ->mapWithKeys(fn (mixed $id): array => [(int) $id => true])
                ->all();
        }
    }

    /**
     * Validate a single row against the pre-fetched caches only.
     * Includes format validation (required fields, status, password) plus
     * cross-reference checks (duplicate user_code, existing user, email uniqueness, department).
     * No DB queries are performed here.
     *
     * @param  array<string, string|null>  $data
     * @param  array<int, string>  $seenUserCodes
     * @return array<int, string>
     */
    private function validateRowAgainstCaches(array $data, array $seenUserCodes, int $lineNumber, ?string $roleName = null): array
    {
        $errors = [];

        // === FORMAT VALIDATION ===
        $firstName = trim((string) ($data['first_name'] ?? ''));
        if ($firstName === '') {
            $errors[] = $this->formatError($lineNumber, 'first_name', 'The first_name column is required.');
        }

        $lastName = trim((string) ($data['last_name'] ?? ''));
        if ($lastName === '') {
            $errors[] = $this->formatError($lineNumber, 'last_name', 'The last_name column is required.');
        }

        $userCodeValue = Str::lower(trim((string) ($data['user_code'] ?? '')));
        $userCodeKey = User::normalizeUserCode($userCodeValue);
        if ($userCodeKey === '') {
            $errors[] = $this->formatError($lineNumber, 'user_code', 'The user_code column is required.');
        }

        // Validate employee ID format: GRCMMYY-XXX
        if ($userCodeValue !== '' && $roleName === 'employee' && ! preg_match('/^grc(0[1-9]|1[0-2])\d{2}-\d{3}$/', $userCodeValue)) {
            $errors[] = $this->formatError($lineNumber, 'employee_id', 'Invalid employee ID format. Expected: GRCMMYY-XXX (e.g., GRC0726-001).');
        }

        $email = $data['email'] ?? null;
        if ($email !== null && $email !== '' && ! str_contains($email, '@')) {
            $errors[] = $this->formatError($lineNumber, 'email', 'The email column must contain a valid email address.');
        }

        $status = Str::lower(trim((string) ($data['status'] ?? 'active')));
        if (! in_array($status, ['active', 'inactive'], true)) {
            $errors[] = $this->formatError($lineNumber, 'status', 'The status column must be active or inactive.');
        }

        $password = $data['password'] ?? null;
        if ($password !== null && $password !== '' && mb_strlen($password) < 8) {
            $errors[] = $this->formatError($lineNumber, 'password', 'The password column must be at least 8 characters.');
        }

        // === CROSS-REFERENCE VALIDATION (uses pre-fetched caches, no DB queries) ===

        // Duplicate within file check
        if ($userCodeKey !== '' && in_array($userCodeKey, $seenUserCodes, true)) {
            $errors[] = $this->formatError($lineNumber, 'user_code', 'Duplicate user_code detected in the uploaded file.');
        }

        // Existing accounts may only keep their current primary role. A different
        // role must be changed explicitly in User Access instead of being appended
        // by an import.
        if ($userCodeKey !== '') {
            $existingUserId = $this->existingUserCodesToIdMap[$userCodeKey] ?? null;

            if ($existingUserId !== null) {
                $existingRoles = $this->existingUserRoleNames[$existingUserId] ?? [];

                if (count($existingRoles) > 1) {
                    $errors[] = $this->formatError($lineNumber, 'user_code', 'This account has multiple legacy roles. Resolve its primary role before importing it.');
                } elseif ($existingRoles !== [] && $roleName !== null && $existingRoles[0] !== $roleName) {
                    $errors[] = $this->formatError($lineNumber, 'user_code', "This account already has the {$existingRoles[0]} primary role. Change it explicitly before importing it here.");
                }
            }
        }

        // Check email uniqueness (from pre-fetched cache)
        if ($email !== null && $email !== '') {
            $lowerEmail = Str::lower($email);
            $emailOwnerId = $this->existingEmailMap[$lowerEmail] ?? null;

            if ($emailOwnerId !== null) {
                $ownerCode = array_search($emailOwnerId, $this->existingUserCodesToIdMap, true);

                if ($ownerCode !== $userCodeKey) {
                    $errors[] = $this->formatError($lineNumber, 'email', 'This email address is already used by another user.');
                }
            }
        }

        // Check department exists (from pre-fetched cache). Attendance stations
        // are intentionally global fallback accounts, so their department is optional.
        $department = $data['department'] ?? null;
        if ($department !== null && $department !== '') {
            $loweredDept = DepartmentDirectory::normalizeName($department);
            if (! isset($this->departmentMap[$loweredDept])) {
                $errors[] = $this->formatError($lineNumber, 'department', 'Department not found. Use a listed department name.');
            }
        }

        return $errors;
    }

    /**
     * Fast department ID lookup using pre-fetched cache.
     */
    private function departmentLookupId(?string $departmentName): ?int
    {
        if ($departmentName === null || $departmentName === '' || $this->departmentMap === null) {
            return null;
        }

        return $this->departmentMap[DepartmentDirectory::normalizeName($departmentName)] ?? null;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array{line: int, values: array<int, string>}>  $rows
     * @return array{created: int, updated: int, skipped: int, failed: int, errors: array<int, string>}
     */
    private function importRows(string $roleName, array $headers, array $rows): array
    {
        $summary = [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        // Warm all caches before processing
        $this->warmCaches($roleName);

        $activeAcademicTermId = $this->activeAcademicTermId;
        $roleId = $this->roleId;
        $userMorphClass = $this->userMorphClass;

        $seenUserCodes = [];

        // Accumulators for batch inserts (deferred until after all batches)
        $roleAssignmentRows = [];
        $termAssignmentRows = [];

        // Process rows in batches
        foreach (array_chunk($rows, self::BATCH_SIZE) as $batch) {
            $batchErrors = [];
            $batchCreated = 0;
            $batchUpdated = 0;
            $batchFailed = 0;

            // Phase 1: Validate all rows first using cached data (no DB writes)
            $validRows = [];

            foreach ($batch as $row) {
                $lineNumber = $row['line'];
                $data = $this->rowToAssociativeData($headers, $row['values']);
                $normalizedData = $this->normalizedData($data);
                $rowErrors = $this->validateRowAgainstCaches($normalizedData, $seenUserCodes, $lineNumber, $roleName);

                // Track user_code for duplicate detection across ALL rows,
                // even ones that fail other validation (matching ImportValidationService behavior)
                $userCodeLower = User::normalizeUserCode($normalizedData['user_code']);
                if ($userCodeLower !== '') {
                    $seenUserCodes[] = $userCodeLower;
                }

                if ($rowErrors !== []) {
                    $batchFailed++;
                    $batchErrors = [...$batchErrors, ...$rowErrors];

                    continue;
                }

                $validRows[] = [
                    'line' => $lineNumber,
                    'data' => $normalizedData,
                ];
            }

            if ($validRows === []) {
                $summary['failed'] += $batchFailed;
                $summary['errors'] = [...$summary['errors'], ...$batchErrors];

                continue;
            }

            // Phase 2: Process all valid rows in a single transaction
            try {
                $batchResult = DB::transaction(function () use ($validRows, $activeAcademicTermId, $roleId, $userMorphClass, &$roleAssignmentRows, &$termAssignmentRows, &$existingRoleUserIds, &$existingTermUserIds): array {
                    $created = 0;
                    $updated = 0;
                    $now = now();

                    foreach ($validRows as $validRow) {
                        $data = $validRow['data'];
                        $userCodeKey = User::normalizeUserCode($data['user_code']);

                        // Use cached user ID if exists
                        $existingId = $this->existingUserCodesToIdMap[$userCodeKey] ?? null;
                        $isNewUser = $existingId === null;

                        if ($isNewUser) {
                            $user = new User;
                            // New users must complete onboarding:
                            // email_verified_at stays null (OTP verification required),
                            // password_decision_required = true (must retain/change password)
                        } else {
                            $user = User::query()->find($existingId);

                            if ($user === null) {
                                $user = new User;
                                $isNewUser = true;
                            }
                        }

                        $departmentId = $this->departmentLookupId($data['department']);

                        $user->fill([
                            'first_name' => $data['first_name'],
                            'middle_name' => $data['middle_name'],
                            'last_name' => $data['last_name'],
                            'email' => $data['email'],
                            'user_code' => $data['user_code'],
                            'department_id' => $departmentId,
                            'church' => $data['church'] ?? $user->church,
                            'status' => $data['status'],
                            'year_level' => $data['year_level'] ?? null,
                            'scholarship_type' => $data['scholarship_type'] ?? null,
                            'added_academic_term_id' => $activeAcademicTermId,
                        ]);

                        // Set onboarding flags via direct assignment (not mass-assignable)
                        $user->onboarding_completed_at = $isNewUser ? null : $now;

                        if ($data['password'] !== null) {
                            $user->password = Hash::make($data['password']);
                        } elseif ($isNewUser) {
                            $user->password = Hash::make(UserPasswordGenerator::generate(
                                $data['last_name'],
                                $data['user_code']
                            ));
                        }

                        $user->save();

                        // Update the in-memory cache so subsequent rows in this batch see this user
                        if ($isNewUser) {
                            $this->existingUserCodesToIdMap[$userCodeKey] = $user->id;
                            if ($user->email !== null) {
                                $this->existingEmailMap[Str::lower($user->email)] = $user->id;
                            }
                        }

                        // Track role assignment (batch insert after the loop)
                        if ($roleId !== null && ! isset($this->existingRoleUserIds[$user->id])) {
                            $roleAssignmentRows[] = [
                                'role_id' => $roleId,
                                'model_id' => $user->id,
                                'model_type' => $userMorphClass,
                            ];
                            $this->existingRoleUserIds[$user->id] = true;
                        }

                        // Track academic term linking (batch insert after the loop)
                        if ($activeAcademicTermId !== null && ! isset($this->existingTermUserIds[$user->id])) {
                            $termAssignmentRows[] = [
                                'user_id' => $user->id,
                                'academic_term_id' => $activeAcademicTermId,
                            ];
                            $this->existingTermUserIds[$user->id] = true;
                        }

                        if ($isNewUser) {
                            $created++;
                        } else {
                            $updated++;
                        }
                    }

                    return ['created' => $created, 'updated' => $updated];
                });

                $batchCreated = $batchResult['created'];
                $batchUpdated = $batchResult['updated'];
            } catch (\Throwable $exception) {
                report($exception);

                $batchFailed += count($validRows);
                $batchErrors[] = $this->formatError(
                    0,
                    'row',
                    'Batch processing error: '.$exception->getMessage()
                );
            }

            $summary['created'] += $batchCreated;
            $summary['updated'] += $batchUpdated;
            $summary['failed'] += $batchFailed;
            $summary['errors'] = [...$summary['errors'], ...$batchErrors];
        }

        // Phase 3: Flush all deferred batch inserts

        if ($roleAssignmentRows !== []) {
            $uniqueRoleAssignments = collect($roleAssignmentRows)->unique(function (array $item): string {
                return $item['role_id'].'-'.$item['model_id'].'-'.$item['model_type'];
            })->values()->all();

            if ($uniqueRoleAssignments !== []) {
                $existingRolePivots = DB::table('model_has_roles')
                    ->where('role_id', $roleId)
                    ->where('model_type', $userMorphClass)
                    ->whereIn('model_id', array_unique(array_column($uniqueRoleAssignments, 'model_id')))
                    ->pluck('model_id')
                    ->map(fn (mixed $id): int => (int) $id)
                    ->values()
                    ->all();

                $toInsertRoleAssignments = array_filter(
                    $uniqueRoleAssignments,
                    fn (array $assignment): bool => ! in_array($assignment['model_id'], $existingRolePivots, true)
                );

                if ($toInsertRoleAssignments !== []) {
                    DB::table('model_has_roles')->insert(array_values($toInsertRoleAssignments));
                }
            }
        }

        if ($termAssignmentRows !== []) {
            $uniqueTermAssignments = collect($termAssignmentRows)->unique(function (array $item): string {
                return $item['user_id'].'-'.$item['academic_term_id'];
            })->values()->all();

            if ($uniqueTermAssignments !== []) {
                $existingTermPivots = DB::table('academic_term_user')
                    ->where('academic_term_id', $activeAcademicTermId)
                    ->whereIn('user_id', array_unique(array_column($uniqueTermAssignments, 'user_id')))
                    ->pluck('user_id')
                    ->map(fn (mixed $id): int => (int) $id)
                    ->values()
                    ->all();

                $toInsertTermAssignments = array_filter(
                    $uniqueTermAssignments,
                    fn (array $assignment): bool => ! in_array($assignment['user_id'], $existingTermPivots, true)
                );

                if ($toInsertTermAssignments !== []) {
                    DB::table('academic_term_user')->insert(array_values($toInsertTermAssignments));
                }
            }
        }

        // Invalidate Spatie permission cache so role changes are reflected immediately
        if ($roleId !== null && $roleAssignmentRows !== []) {
            app()->make(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $summary;
    }

    /**
     * Parse a "LASTNAME, FIRSTNAME MIDDLE" string into its parts.
     *
     * @return array{first_name: string, last_name: string, middle_name: string|null}
     */
    private function parseStudentName(string $fullName): array
    {
        $fullName = trim($fullName);

        // Split on the comma: "LASTNAME, FIRSTNAME MIDDLE ..."
        $parts = explode(',', $fullName, 2);

        $lastName = trim($parts[0] ?? '');
        $rest = trim($parts[1] ?? '');

        if ($lastName === '' && $rest === '') {
            return [
                'first_name' => '',
                'last_name' => '',
                'middle_name' => null,
            ];
        }

        // If no comma, treat entire string as last_name
        if ($rest === '') {
            return [
                'first_name' => '',
                'last_name' => $lastName,
                'middle_name' => null,
            ];
        }

        // Split the remainder by spaces: first word = first_name, rest = middle_name
        $nameParts = preg_split('/\s+/', $rest);
        $firstName = $nameParts[0] ?? '';
        $middleParts = array_slice($nameParts, 1);

        // Filter out trailing periods or single-initial middle names
        $middleName = $middleParts !== [] ? implode(' ', $middleParts) : null;

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'middle_name' => $middleName,
        ];
    }

    /**
     * @param  array<string, string>  $data
     * @return array<string, string|null>
     */
    private function normalizedData(array $data): array
    {
        // Detect student format: if "name" key is present, parse it
        if (isset($data['name']) || isset($data['student_number'])) {
            $parsedName = $this->parseStudentName((string) ($data['name'] ?? ''));

            $status = Str::lower(trim((string) ($data['status'] ?? 'active')));

            return [
                'first_name' => $parsedName['first_name'],
                'middle_name' => $parsedName['middle_name'],
                'last_name' => $parsedName['last_name'],
                'email' => $this->nullableString((string) ($data['email'] ?? '')),
                'user_code' => trim((string) ($data['student_number'] ?? '')),
                'department' => $this->nullableString((string) ($data['course_program'] ?? ($data['department'] ?? ''))),
                'status' => $status === '' ? 'active' : $status,
                'password' => null,
                'year_level' => $this->nullableString((string) ($data['year_level'] ?? '')),
                'scholarship_type' => $this->nullableString((string) ($data['scholarship_type'] ?? '')),
            ];
        }

        // Detect employee format: if "employee_id" key is present, map to user_code
        if (isset($data['employee_id'])) {
            $status = Str::lower(trim((string) ($data['status'] ?? 'active')));

            return [
                'first_name' => trim((string) ($data['first_name'] ?? '')),
                'middle_name' => $this->nullableString((string) ($data['middle_name'] ?? '')),
                'last_name' => trim((string) ($data['last_name'] ?? '')),
                'email' => $this->nullableString((string) ($data['email'] ?? '')),
                'user_code' => trim((string) ($data['employee_id'] ?? '')),
                'department' => $this->nullableString((string) ($data['department'] ?? '')),
                'status' => $status === '' ? 'active' : $status,
                'password' => $this->nullableString((string) ($data['password'] ?? '')),
                'year_level' => null,
                'scholarship_type' => null,
            ];
        }

        // General format (pastors, cell_group_leader, etc.)
        $status = Str::lower(trim((string) ($data['status'] ?? 'active')));

        return [
            'first_name' => trim((string) ($data['first_name'] ?? '')),
            'middle_name' => $this->nullableString((string) ($data['middle_name'] ?? '')),
            'last_name' => trim((string) ($data['last_name'] ?? '')),
            'email' => $this->nullableString((string) ($data['email'] ?? '')),
            'user_code' => trim((string) ($data['user_code'] ?? '')),
            'department' => $this->nullableString((string) ($data['department'] ?? '')),
            'church' => $this->nullableString((string) ($data['church'] ?? '')),
            'role' => $this->nullableString((string) ($data['role'] ?? '')),
            'status' => $status === '' ? 'active' : $status,
            'password' => $this->nullableString((string) ($data['password'] ?? '')),
            'year_level' => null,
            'scholarship_type' => null,
        ];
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

    private function normalizeHeader(string $header): string
    {
        return Str::of($header)
            ->trim()
            ->lower()
            ->replace(' ', '_')
            ->replace('-', '_')
            ->toString();
    }

    private function nullableString(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function formatError(int $lineNumber, string $column, string $message): string
    {
        $prefix = $lineNumber > 0 ? 'Row '.$lineNumber : 'Row';

        return sprintf('%s, column %s: %s', $prefix, $column, $message);
    }
}
