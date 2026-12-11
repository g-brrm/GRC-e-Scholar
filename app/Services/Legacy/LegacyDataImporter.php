<?php

namespace App\Services\Legacy;

use App\Models\AcademicTerm;
use App\Models\AttendanceLog;
use App\Models\Department;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\DepartmentDirectory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class LegacyDataImporter
{
    /**
     * @param  array<int, mixed>  $records
     */
    public function import(string $module, array $records): int
    {
        return match ($module) {
            'roles_permissions' => $this->importRolesAndPermissions($records),
            'departments' => $this->importDepartments($records),
            'academic_terms' => $this->importAcademicTerms($records),
            'users' => $this->importUsers($records),
            'system_settings' => $this->importSystemSettings($records),
            'attendance_logs' => $this->importAttendanceLogs($records),
            default => throw new \InvalidArgumentException("Unsupported module [{$module}]."),
        };
    }

    /**
     * @param  array<int, mixed>  $records
     */
    private function importRolesAndPermissions(array $records): int
    {
        $normalized = $this->normalizeRolePermissionPayload($records);
        $permissions = Arr::wrap($normalized['permissions'] ?? []);
        $roles = Arr::wrap($normalized['roles'] ?? []);
        $rolePermissions = (array) ($normalized['role_permissions'] ?? []);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () use ($permissions, $roles, $rolePermissions): void {
            foreach ($permissions as $permission) {
                if (! is_string($permission) || $permission === '') {
                    continue;
                }

                Permission::findOrCreate($permission, 'web');
            }

            foreach ($roles as $role) {
                if (! is_string($role) || $role === '') {
                    continue;
                }

                Role::findOrCreate($role, 'web');
            }

            foreach ($rolePermissions as $roleName => $grants) {
                if (! is_string($roleName) || $roleName === '') {
                    continue;
                }

                $role = Role::findOrCreate($roleName, 'web');
                $grantNames = collect(Arr::wrap($grants))
                    ->filter(fn ($value): bool => is_string($value) && $value !== '')
                    ->values()
                    ->all();

                if ($grantNames !== []) {
                    $role->syncPermissions($grantNames);
                }
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return count($permissions) + count($roles);
    }

    /**
     * @param  array<int, mixed>  $records
     */
    private function importDepartments(array $records): int
    {
        $count = 0;
        $directory = app(DepartmentDirectory::class);

        DB::transaction(function () use ($records, &$count, $directory): void {
            foreach ($records as $record) {
                if (! is_array($record)) {
                    continue;
                }

                $name = trim((string) ($record['name'] ?? ''));
                if ($name === '') {
                    continue;
                }

                $code = $this->nullableString($record['code'] ?? null);
                $department = $code === null
                    ? null
                    : Department::query()->where('code', $code)->first();
                $department ??= $directory->findByNameOrAlias($name);
                $department ??= new Department;
                $department->name = DepartmentDirectory::canonicalName($name);

                if ($code !== null) {
                    $department->code = $code;
                }

                if (array_key_exists('description', $record)) {
                    $department->description = $this->nullableString($record['description']);
                }

                $department->save();

                $count++;
            }
        });

        return $count;
    }

    /**
     * @param  array<int, mixed>  $records
     */
    private function importAcademicTerms(array $records): int
    {
        $count = 0;
        $activatedTermId = null;

        DB::transaction(function () use ($records, &$count, &$activatedTermId): void {
            foreach ($records as $record) {
                if (! is_array($record)) {
                    continue;
                }

                $start = (int) ($record['academic_year_start'] ?? 0);
                $end = (int) ($record['academic_year_end'] ?? 0);
                $semester = trim((string) ($record['semester'] ?? ''));

                if ($start < 2000 || $end < 2001 || $semester === '') {
                    continue;
                }

                $term = AcademicTerm::query()->updateOrCreate(
                    [
                        'academic_year_start' => $start,
                        'academic_year_end' => $end,
                        'semester' => $semester,
                    ],
                    [
                        'starts_on' => $record['starts_on'] ?? null,
                        'ends_on' => $record['ends_on'] ?? null,
                        'is_active' => false,
                    ]
                );

                if ((bool) ($record['is_active'] ?? false)) {
                    $activatedTermId = $term->id;
                }

                $count++;
            }

            if ($activatedTermId !== null) {
                AcademicTerm::query()->update(['is_active' => false]);
                AcademicTerm::query()->whereKey($activatedTermId)->update(['is_active' => true]);
            }
        });

        return $count;
    }

    /**
     * @param  array<int, mixed>  $records
     */
    private function importUsers(array $records): int
    {
        $count = 0;

        DB::transaction(function () use ($records, &$count): void {
            foreach ($records as $record) {
                if (! is_array($record)) {
                    continue;
                }

                $userCode = $this->nullableString($record['user_code'] ?? null);
                $email = $this->nullableString($record['email'] ?? null);
                $firstName = $this->nullableString($record['first_name'] ?? null);
                $lastName = $this->nullableString($record['last_name'] ?? null);
                $name = $this->nullableString($record['name'] ?? null);

                if ($name === null && $firstName === null && $lastName === null && $email === null && $userCode === null) {
                    continue;
                }

                if ($name === null) {
                    $name = trim(implode(' ', array_filter([$firstName, $record['middle_name'] ?? null, $lastName])));
                }

                $password = (string) ($record['password'] ?? '');
                if ($password === '') {
                    $password = Hash::make(Str::random(24));
                } elseif (! Str::startsWith($password, ['$2y$', '$argon2id$', '$argon2i$'])) {
                    $password = Hash::make($password);
                }

                $departmentId = $this->resolveDepartmentId($record);
                $addedAcademicTermId = $this->resolveAcademicTermId($record);

                $lookup = [];
                if ($email !== null) {
                    $lookup['email'] = $email;
                } elseif ($userCode !== null) {
                    $lookup['user_code'] = $userCode;
                } else {
                    $lookup['name'] = $name;
                }

                $user = User::query()->updateOrCreate(
                    $lookup,
                    [
                        'first_name' => $firstName,
                        'middle_name' => $this->nullableString($record['middle_name'] ?? null),
                        'last_name' => $lastName,
                        'name' => $name ?: 'Imported User',
                        'email' => $email,
                        'user_code' => $userCode,
                        'department_id' => $departmentId,
                        'added_academic_term_id' => $addedAcademicTermId,
                        'status' => in_array(($record['status'] ?? 'active'), ['active', 'inactive'], true) ? $record['status'] : 'active',
                        'email_verified_at' => $record['email_verified_at'] ?? now(),
                        'password' => $password,
                        'onboarding_completed_at' => now(),
                    ]
                );

                if (isset($record['roles']) && is_array($record['roles'])) {
                    $roleNames = collect($record['roles'])
                        ->filter(fn ($value): bool => is_string($value) && $value !== '')
                        ->values()
                        ->all();

                    if (count($roleNames) > 1) {
                        Log::warning('Legacy import skipped an ambiguous multi-role assignment.', [
                            'user_id' => $user->id,
                            'roles' => $roleNames,
                        ]);
                    } elseif ($roleNames !== []) {
                        $legacyPosition = match ($roleNames[0]) {
                            'scholarship_head' => 'scholar_head',
                            'scholarship_assistant' => 'assistant',
                            default => null,
                        };
                        $roleName = $legacyPosition === null ? $roleNames[0] : 'admin';

                        $user->forceFill([
                            'scholarship_position' => $legacyPosition,
                        ])->save();
                        $user->syncRoles([$roleName]);
                    }
                }

                $count++;
            }
        });

        return $count;
    }

    /**
     * @param  array<int, mixed>  $records
     */
    private function importSystemSettings(array $records): int
    {
        $count = 0;

        DB::transaction(function () use ($records, &$count): void {
            foreach ($records as $record) {
                if (! is_array($record)) {
                    continue;
                }

                $key = trim((string) ($record['key'] ?? ''));
                if ($key === '') {
                    continue;
                }

                SystemSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => isset($record['value']) ? (string) $record['value'] : null,
                        'type' => $this->nullableString($record['type'] ?? null) ?? 'string',
                        'group' => $this->nullableString($record['group'] ?? null) ?? 'general',
                        'description' => $this->nullableString($record['description'] ?? null),
                        'updated_by' => $this->resolveUserId($record['updated_by'] ?? null),
                    ]
                );

                $count++;
            }
        });

        return $count;
    }

    /**
     * @param  array<int, mixed>  $records
     */
    private function importAttendanceLogs(array $records): int
    {
        $count = 0;

        DB::transaction(function () use ($records, &$count): void {
            foreach ($records as $record) {
                if (! is_array($record)) {
                    continue;
                }

                $userId = $this->resolveUserId($record['user_id'] ?? null, $record['user_code'] ?? null);
                if ($userId === null) {
                    continue;
                }

                $termId = $this->resolveAcademicTermId($record);
                $logDate = $record['log_date'] ?? $record['attendance_date'] ?? null;

                if ($logDate === null) {
                    continue;
                }

                AttendanceLog::query()->updateOrCreate(
                    [
                        'user_id' => $userId,
                        'academic_term_id' => $termId,
                        'log_date' => $logDate,
                    ],
                    [
                        'time_in' => $record['time_in'] ?? null,
                        'time_out' => $record['time_out'] ?? null,
                        'status' => $this->nullableString($record['status'] ?? null),
                        'recorded_by' => $this->resolveUserId($record['recorded_by'] ?? null),
                        'method' => $this->nullableString($record['method'] ?? null) ?? AttendanceLog::METHOD_MANUAL_ENTRY,
                        'scanner_user_id' => $this->resolveUserId($record['scanner_user_id'] ?? null),
                        'source_ip' => $this->nullableString($record['source_ip'] ?? null),
                        'source_device' => $this->nullableString($record['source_device'] ?? null),
                        'scanned_at' => $record['scanned_at'] ?? null,
                        'override_reason' => $this->nullableString($record['override_reason'] ?? null),
                        'notes' => $this->nullableString($record['notes'] ?? null),
                        'last_scan_hash' => $this->nullableString($record['last_scan_hash'] ?? null),
                    ]
                );

                $count++;
            }
        });

        return $count;
    }

    /**
     * @param  array<int, mixed>  $records
     * @return array{permissions: array<int, string>, roles: array<int, string>, role_permissions: array<string, array<int, string>>}
     */
    private function normalizeRolePermissionPayload(array $records): array
    {
        $first = $records[0] ?? null;

        if (is_array($first) && array_key_exists('permissions', $first)) {
            return [
                'permissions' => Arr::wrap($first['permissions'] ?? []),
                'roles' => Arr::wrap($first['roles'] ?? []),
                'role_permissions' => (array) ($first['role_permissions'] ?? []),
            ];
        }

        if (array_is_list($records)) {
            return [
                'permissions' => collect($records)
                    ->filter(fn ($value): bool => is_string($value) && $value !== '')
                    ->values()
                    ->all(),
                'roles' => [],
                'role_permissions' => [],
            ];
        }

        return [
            'permissions' => Arr::wrap($records['permissions'] ?? []),
            'roles' => Arr::wrap($records['roles'] ?? []),
            'role_permissions' => (array) ($records['role_permissions'] ?? []),
        ];
    }

    private function resolveDepartmentId(array $record): ?int
    {
        if (isset($record['department_id']) && is_numeric($record['department_id'])) {
            $department = Department::query()->find((int) $record['department_id']);

            if ($department !== null) {
                return $department->id;
            }
        }

        $departmentCode = $this->nullableString($record['department_code'] ?? null);
        if ($departmentCode !== null) {
            return Department::query()->where('code', $departmentCode)->value('id');
        }

        $departmentName = $this->nullableString($record['department_name'] ?? null);
        if ($departmentName !== null) {
            return app(DepartmentDirectory::class)->findByNameOrAlias($departmentName)?->id;
        }

        return null;
    }

    private function resolveAcademicTermId(array $record): ?int
    {
        if (isset($record['academic_term_id']) && is_numeric($record['academic_term_id'])) {
            $term = AcademicTerm::query()->find((int) $record['academic_term_id']);

            if ($term !== null) {
                return $term->id;
            }
        }

        $start = $record['academic_year_start'] ?? null;
        $end = $record['academic_year_end'] ?? null;
        $semester = $record['semester'] ?? null;

        if (! is_numeric($start) || ! is_numeric($end) || ! is_string($semester)) {
            return AcademicTerm::activeId();
        }

        return AcademicTerm::query()
            ->where('academic_year_start', (int) $start)
            ->where('academic_year_end', (int) $end)
            ->where('semester', $semester)
            ->value('id') ?? AcademicTerm::activeId();
    }

    private function resolveUserId(mixed $value, mixed $userCode = null): ?int
    {
        if (is_numeric($value)) {
            $user = User::query()->find((int) $value);

            if ($user !== null) {
                return $user->id;
            }
        }

        if (is_string($userCode) && trim($userCode) !== '') {
            return User::query()->where('user_code', trim($userCode))->value('id');
        }

        return null;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
