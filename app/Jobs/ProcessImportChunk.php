<?php

namespace App\Jobs;

use App\Models\ImportChunk;
use App\Models\ImportSession;
use App\Models\User;
use App\Services\RoleUserImportService;
use App\Support\UserPasswordGenerator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class ProcessImportChunk implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying.
     *
     * @var array<int>
     */
    public array $backoff = [30, 60, 120];

    /**
     * The maximum number of seconds the job can run.
     */
    public int $timeout = 180;

    /**
     * Indicate if the job should be marked as failed after max attempts.
     */
    public int $maxExceptions = 1;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $sessionUuid,
        public int $chunkIndex,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(RoleUserImportService $importService): void
    {
        $session = ImportSession::where('session_uuid', $this->sessionUuid)->first();

        if (! $session) {
            $msg = "Import session {$this->sessionUuid} not found for chunk {$this->chunkIndex}. Session may have been deleted.";
            logger()->error($msg);

            throw new \RuntimeException($msg);
        }

        $chunk = ImportChunk::where('import_session_id', $session->id)
            ->where('chunk_index', $this->chunkIndex)
            ->first();

        if (! $chunk) {
            $msg = "Chunk {$this->chunkIndex} not found for session {$this->sessionUuid}. Chunk may have been deleted.";
            logger()->error($msg);

            throw new \RuntimeException($msg);
        }

        // Idempotency: skip if already processed
        if (in_array($chunk->status, ['completed', 'failed'], true)) {
            return;
        }

        // Mark as processing
        $chunk->update([
            'status' => 'processing',
            'processing_started_at' => now(),
        ]);

        try {
            $this->processChunk($session, $chunk, $importService);
        } catch (\Throwable $e) {
            // Log, then re-throw so the queue system calls failed() which
            // handles marking the chunk as failed and incrementing counters.
            logger()->error("Chunk {$this->chunkIndex} for session {$this->sessionUuid} failed: {$e->getMessage()}");

            throw $e;
        }
    }

    /**
     * Process a chunk of rows.
     */
    protected function processChunk(ImportSession $session, ImportChunk $chunk, RoleUserImportService $importService): void
    {
        $rows = json_decode($chunk->rows_json, true);

        if (! is_array($rows)) {
            $this->markChunkFailed($chunk, $session, 'Invalid row data format.');

            return;
        }

        $isStudentFormat = $session->role_name === 'student';
        $isEmployeeFormat = $session->role_name === 'employee';

        // Warm caches for this chunk's identifier set.
        $userCodes = collect($rows)
            ->map(function (array $row) use ($isStudentFormat, $isEmployeeFormat): ?string {
                $values = is_array($row['values'] ?? null) ? $row['values'] : $row;

                return $isStudentFormat
                    ? ($values['student_number'] ?? null)
                    : ($isEmployeeFormat
                        ? ($values['employee_id'] ?? null)
                        : ($values['user_code'] ?? null));
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        // Warm caches
        $departmentMap = $this->buildDepartmentMap();
        $existingUsers = $this->buildExistingUserMap($userCodes);
        $existingUserIds = collect($existingUsers)
            ->map(static fn (object $user): int => (int) $user->id)
            ->values()
            ->all();
        $existingUserRoles = $this->buildExistingUserRoleMap($existingUserIds);
        $roleId = $this->getRoleId($session->role_name);
        $existingRoleUserIds = $this->buildExistingRoleUserMap($roleId, $existingUserIds);
        $termId = $this->getActiveTermId();
        $existingTermUserIds = $this->buildExistingTermUserMap($termId, $existingUserIds);

        $createdCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;
        $errors = [];

        $seenUserCodes = [];

        foreach ($rows as $rowIndex => $row) {
            $lineNumber = ($row['line'] ?? $rowIndex + 1);
            $values = is_array($row['values'] ?? null) ? $row['values'] : $row;

            // Normalize row data
            $normalized = match (true) {
                $isStudentFormat => $this->normalizeStudentRow($values),
                $isEmployeeFormat => $this->normalizeEmployeeRow($values),
                default => $this->normalizeGeneralRow($values),
            };

            $userCode = $normalized['user_code'] ?? null;
            $userCodeKey = User::normalizeUserCode($userCode);

            // Validate required fields
            if ($isStudentFormat) {
                if (empty($normalized['first_name']) || empty($normalized['last_name'])) {
                    $errors[] = [
                        'row' => $lineNumber,
                        'column' => 'name',
                        'message' => 'The Name column is required.',
                    ];
                    $failedCount++;

                    continue;
                }
                if (empty($userCode)) {
                    $errors[] = [
                        'row' => $lineNumber,
                        'column' => 'student_number',
                        'message' => 'The STUDENT NUMBER column is required.',
                    ];
                    $failedCount++;

                    continue;
                }
            } else {
                if (empty($normalized['first_name']) || empty($normalized['last_name'])) {
                    $errors[] = [
                        'row' => $lineNumber,
                        'column' => 'name',
                        'message' => 'First name and last name are required.',
                    ];
                    $failedCount++;

                    continue;
                }
                if (empty($userCode)) {
                    $codeLabel = $isEmployeeFormat ? 'employee_id' : 'user_code';
                    $errors[] = [
                        'row' => $lineNumber,
                        'column' => $codeLabel,
                        'message' => "The {$codeLabel} column is required.",
                    ];
                    $failedCount++;

                    continue;
                }
            }

            // Duplicate within file check
            if (in_array($userCodeKey, $seenUserCodes, true)) {
                $column = $isStudentFormat ? 'student_number' : ($isEmployeeFormat ? 'employee_id' : 'user_code');
                $errors[] = [
                    'row' => $lineNumber,
                    'column' => $column,
                    'message' => "Duplicate {$column} detected in the uploaded file.",
                ];
                $failedCount++;

                continue;
            }
            $seenUserCodes[] = $userCodeKey;

            // Check department
            $departmentId = null;
            if (! empty($normalized['department'])) {
                $deptKey = Str::lower($normalized['department']);
                if (isset($departmentMap[$deptKey])) {
                    $departmentId = $departmentMap[$deptKey];
                } else {
                    $errors[] = [
                        'row' => $lineNumber,
                        'column' => $isStudentFormat ? 'course_program' : 'department',
                        'message' => 'Department not found. Match the department name exactly.',
                    ];
                    $failedCount++;

                    continue;
                }
            }

            // Student-specific validations
            if ($isStudentFormat && ! empty($normalized['year_level'])) {
                $validLevels = ['1ST', '2ND', '3RD', '4TH', '5TH', 'EXIT'];
                if (! in_array(Str::upper($normalized['year_level']), $validLevels, true)) {
                    $errors[] = [
                        'row' => $lineNumber,
                        'column' => 'year_level',
                        'message' => 'Year Level must be 1ST, 2ND, 3RD, 4TH, 5TH, or EXIT.',
                    ];
                    $failedCount++;

                    continue;
                }
            }

            // Check if user already exists
            $existingUser = $existingUsers[$userCodeKey] ?? null;

            if ($existingUser) {
                $existingRoles = $existingUserRoles[$existingUser->id] ?? [];

                if (count($existingRoles) > 1) {
                    $errors[] = [
                        'row' => $lineNumber,
                        'column' => $isStudentFormat ? 'student_number' : ($isEmployeeFormat ? 'employee_id' : 'user_code'),
                        'message' => 'This account has multiple legacy roles. Resolve its primary role before importing it.',
                    ];
                    $failedCount++;

                    continue;
                }

                if ($existingRoles !== [] && $existingRoles[0] !== $session->role_name) {
                    $errors[] = [
                        'row' => $lineNumber,
                        'column' => $isStudentFormat ? 'student_number' : ($isEmployeeFormat ? 'employee_id' : 'user_code'),
                        'message' => "This account already has the {$existingRoles[0]} primary role. Change it explicitly before importing it here.",
                    ];
                    $failedCount++;

                    continue;
                }

                // Update existing user
                $existingUser->fill([
                    'first_name' => $normalized['first_name'] ?? $existingUser->first_name,
                    'middle_name' => $normalized['middle_name'] ?? $existingUser->middle_name,
                    'last_name' => $normalized['last_name'] ?? $existingUser->last_name,
                    'department_id' => $departmentId ?? $existingUser->department_id,
                    'church' => $normalized['church'] ?? $existingUser->church,
                    'status' => $normalized['status'] ?? $existingUser->status,
                    'year_level' => $normalized['year_level'] ?? $existingUser->year_level,
                    'scholarship_type' => $normalized['scholarship_type'] ?? $existingUser->scholarship_type,
                ]);
                $existingUser->save();
                $userId = $existingUser->id;
                $updatedCount++;
            } else {
                // Create new user with generated default password
                $password = UserPasswordGenerator::generate(
                    $normalized['last_name'] ?? '',
                    $userCode ?? '',
                );
                $userId = DB::table('users')->insertGetId([
                    'name' => trim(($normalized['first_name'] ?? '').' '.($normalized['last_name'] ?? '')),
                    'first_name' => $normalized['first_name'] ?? null,
                    'middle_name' => $normalized['middle_name'] ?? null,
                    'last_name' => $normalized['last_name'] ?? null,
                    'user_code' => $userCode,
                    'email' => $normalized['email'] ?? null,
                    'password' => Hash::make($password),
                    'department_id' => $departmentId,
                    'church' => $normalized['church'] ?? null,
                    'status' => $normalized['status'] ?? 'active',
                    'year_level' => $normalized['year_level'] ?? null,
                    'scholarship_type' => $normalized['scholarship_type'] ?? null,
                    'onboarding_completed_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $createdCount++;

                // Add to local cache so subsequent rows in same chunk see it
                $existingUsers[$userCodeKey] = (object) ['id' => $userId];
            }

            // Role assignment (only for new users or if not already assigned)
            $roleKey = $userId.'-'.$roleId;
            if (! isset($existingRoleUserIds[$roleKey])) {
                DB::table('model_has_roles')->insertOrIgnore([
                    'role_id' => $roleId,
                    'model_type' => User::class,
                    'model_id' => $userId,
                ]);
                $existingRoleUserIds[$roleKey] = true;
            }

            // Academic term attachment (only for new users or if not already attached)
            $termKey = $userId.'-'.$termId;
            if ($termId && ! isset($existingTermUserIds[$termKey])) {
                DB::table('academic_term_user')->insertOrIgnore([
                    'academic_term_id' => $termId,
                    'user_id' => $userId,
                ]);
                $existingTermUserIds[$termKey] = true;
            }
        }

        // Update chunk
        $chunk->update([
            'status' => 'completed',
            'created_count' => $createdCount,
            'updated_count' => $updatedCount,
            'skipped_count' => $skippedCount,
            'failed_count' => $failedCount,
            'errors' => $errors ?: null,
            'completed_at' => now(),
        ]);

        // Update session counters atomically
        $session->incrementCounters($createdCount, $updatedCount, $skippedCount, $failedCount);

        // Refresh session and check if all chunks are done
        $session->refresh();
        if ($session->processed_chunks >= $session->total_chunks) {
            $session->finalize();
        }
    }

    /**
     * Normalize a student-format row.
     */
    protected function normalizeStudentRow(array $row): array
    {
        $name = trim($row['name'] ?? '');

        // Parse "LASTNAME, FIRSTNAME MIDDLE"
        $firstName = '';
        $lastName = '';
        $middleName = '';

        if ($name !== '') {
            if (str_contains($name, ',')) {
                [$lastName, $rest] = array_map('trim', explode(',', $name, 2));
                $parts = explode(' ', $rest);
                $firstName = $parts[0] ?? '';
                $middleName = implode(' ', array_slice($parts, 1));
            } else {
                $lastName = $name;
            }
        }

        // Handle year_level normalization
        $yearLevel = trim($row['year_level'] ?? '');
        if ($yearLevel !== '') {
            $yearLevel = strtoupper($yearLevel);
            // Normalize 1st -> 1ST, etc.
            if (preg_match('/^(\d+)(ST|ND|RD|TH)$/', $yearLevel, $m)) {
                $yearLevel = $m[1].$m[2];
            }
        }

        return [
            'user_code' => trim($row['student_number'] ?? ''),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'middle_name' => $middleName,
            'email' => trim($row['email'] ?? '') ?: null,
            'department' => trim($row['course_program'] ?? ''),
            'year_level' => $yearLevel ?: null,
            'scholarship_type' => trim($row['scholarship_type'] ?? '') ?: null,
            'status' => 'active',
        ];
    }

    /**
     * Normalize an employee-format row (maps employee_id → user_code).
     * Expected format: GRCMMYY-XXX
     */
    protected function normalizeEmployeeRow(array $row): array
    {
        return [
            'user_code' => trim($row['employee_id'] ?? ''),
            'first_name' => trim($row['first_name'] ?? ''),
            'last_name' => trim($row['last_name'] ?? ''),
            'middle_name' => trim($row['middle_name'] ?? '') ?: null,
            'email' => trim($row['email'] ?? '') ?: null,
            'department' => trim($row['department'] ?? ''),
            'status' => strtolower(trim($row['status'] ?? 'active')),
        ];
    }

    /**
     * Normalize a general-format row.
     */
    protected function normalizeGeneralRow(array $row): array
    {
        return [
            'user_code' => trim($row['user_code'] ?? ''),
            'first_name' => trim($row['first_name'] ?? ''),
            'last_name' => trim($row['last_name'] ?? ''),
            'middle_name' => trim($row['middle_name'] ?? '') ?: null,
            'email' => trim($row['email'] ?? '') ?: null,
            'department' => trim($row['department'] ?? ''),
            'status' => strtolower(trim($row['status'] ?? 'active')),
        ];
    }

    /**
     * Mark a chunk as failed.
     */
    protected function markChunkFailed(ImportChunk $chunk, ImportSession $session, string $message): void
    {
        $chunk->update([
            'status' => 'failed',
            'completed_at' => now(),
            'errors' => [['row' => 0, 'column' => '', 'message' => $message]],
        ]);

        $session->incrementCounters(0, 0, 0, $chunk->total_rows);
        $session->refresh();

        if ($session->processed_chunks >= $session->total_chunks) {
            $session->finalize();
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(?\Throwable $exception): void
    {
        $session = ImportSession::where('session_uuid', $this->sessionUuid)->first();

        if (! $session) {
            logger()->error("failed(): Session {$this->sessionUuid} not found — cannot record failure for chunk {$this->chunkIndex}.");

            return;
        }

        $chunk = ImportChunk::where('import_session_id', $session->id)
            ->where('chunk_index', $this->chunkIndex)
            ->first();

        if (! $chunk) {
            logger()->error("failed(): Chunk {$this->chunkIndex} not found for session {$this->sessionUuid} — cannot record failure.");

            return;
        }

        // Idempotency: skip if already recorded as failed or completed
        if (in_array($chunk->status, ['failed', 'completed'], true)) {
            logger()->warning("failed(): Chunk {$this->chunkIndex} already has status '{$chunk->status}' — skipping duplicate failure handling.");

            return;
        }

        $errorMessage = $exception ? $exception->getMessage() : 'Job failed after max attempts';

        $chunk->update([
            'status' => 'failed',
            'completed_at' => now(),
            'errors' => [['row' => 0, 'column' => '', 'message' => $errorMessage]],
        ]);

        $session->incrementCounters(0, 0, 0, $chunk->total_rows);
        $session->refresh();

        if ($session->processed_chunks >= $session->total_chunks) {
            $session->finalize();
        }
    }

    /**
     * Build department lookup map.
     *
     * @return array<string, int>
     */
    protected function buildDepartmentMap(): array
    {
        $map = [];
        $departments = DB::table('departments')->get(['id', 'name']);

        foreach ($departments as $dept) {
            $map[strtolower($dept->name)] = $dept->id;
        }

        return $map;
    }

    /**
     * Build existing users map by user_code.
     *
     * @param  array<string>  $userCodes
     * @return array<string, object>
     */
    protected function buildExistingUserMap(array $userCodes): array
    {
        if (empty($userCodes)) {
            return [];
        }

        $map = [];
        $users = User::query()->whereIn('user_code', $userCodes)->select(['id', 'user_code', 'first_name', 'middle_name', 'last_name', 'department_id', 'status', 'year_level', 'scholarship_type'])->get();

        foreach ($users as $user) {
            $map[User::normalizeUserCode($user->user_code)] = $user;
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $userIds
     * @return array<int, array<int, string>>
     */
    protected function buildExistingUserRoleMap(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return DB::table('model_has_roles as model_roles')
            ->join('roles', 'roles.id', '=', 'model_roles.role_id')
            ->where('model_roles.model_type', User::class)
            ->whereIn('model_roles.model_id', $userIds)
            ->get(['model_roles.model_id', 'roles.name'])
            ->groupBy('model_id')
            ->map(fn ($roles): array => $roles->pluck('name')->values()->all())
            ->all();
    }

    /**
     * Build existing role assignments map.
     *
     * @param  array<int>  $userIds
     * @return array<string, bool>
     */
    protected function buildExistingRoleUserMap(int $roleId, array $userIds): array
    {
        if (empty($userIds)) {
            return [];
        }

        $map = [];
        $roles = DB::table('model_has_roles')
            ->where('role_id', $roleId)
            ->whereIn('model_id', $userIds)
            ->where('model_type', User::class)
            ->get(['model_id']);

        foreach ($roles as $role) {
            $map[$role->model_id.'-'.$roleId] = true;
        }

        return $map;
    }

    /**
     * Build existing academic term attachments map.
     *
     * @param  array<int>  $userIds
     * @return array<string, bool>
     */
    protected function buildExistingTermUserMap(?int $termId, array $userIds): array
    {
        if (! $termId || empty($userIds)) {
            return [];
        }

        $map = [];
        $terms = DB::table('academic_term_user')
            ->where('academic_term_id', $termId)
            ->whereIn('user_id', $userIds)
            ->get(['user_id']);

        foreach ($terms as $term) {
            $map[$term->user_id.'-'.$termId] = true;
        }

        return $map;
    }

    /**
     * Get role ID by role name.
     */
    protected function getRoleId(string $roleName): int
    {
        return Role::where('name', $roleName)->value('id');
    }

    /**
     * Get the active academic term ID.
     */
    protected function getActiveTermId(): ?int
    {
        return DB::table('academic_terms')->where('is_active', true)->value('id');
    }
}
