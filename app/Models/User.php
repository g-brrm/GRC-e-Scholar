<?php

namespace App\Models;

use App\Enums\TeamRole;
use App\Services\PrimaryRoleService;
use BackedEnum;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmailContract
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, MustVerifyEmail, Notifiable, TwoFactorAuthenticatable {
        HasRoles::hasRole as private hasRoleViaRoles;
        HasRoles::hasPermissionTo as private hasPermissionToViaRoles;
    }

    public const MAX_SUPERADMINS = 3;

    /** @var array<int, string> */
    public const ADMIN_HEAD_ONLY_PERMISSIONS = [];

    /** @var array<int, string> */
    private const ADMIN_POSITION_REQUIRED_PERMISSION_PREFIXES = [
        'renewal.',
        'scholarship.',
        'requirements.',
        'duty.advance.',
        'scholar.compliance.',
        'student.compliance.',
        'student.fellowship.',
        'student.gratis.',
        'fellowship.',
        'gratis.',
        'grade.slips.',
        'devotion.',
        'caregroup.',
    ];

    /** @var array<int, string> */
    private const ADMIN_POSITION_REQUIRED_PERMISSIONS = [
        'users.students.manage',
        'users.cell_group_leaders.manage',
        'users.pastors.manage',
        'vouchers.manage',
    ];

    protected $fillable = [
        'first_name',
        'last_name',
        'middle_name',
        'name',
        'email',
        'user_code',
        'department_id',
        'added_academic_term_id',
        'status',
        'scholarship_position',
        'year_level',
        'scholarship_type',
        'course_program',
        'gender',
        'faction',
        'scholarship_value',
        'duty_type',
        'contact_no',
        'address',
        'church',
        'fellowship',
        'caregroup',
        'gratis',
        'managed_by',
        'password',
        'current_team_id',
        'avatar',
        'notification_preferences',
    ];

    protected $hidden = [
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_decision_required' => 'boolean',
            'password_decision_made_at' => 'datetime',
            'onboarding_completed_at' => 'datetime',
            'failed_login_attempts' => 'integer',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
            'current_team_id' => 'integer',
            'notification_preferences' => 'array',
        ];
    }

    /**
     * Determine if the user needs to complete the onboarding wizard.
     *
     * Only the protected superadmin account is exempt.
     */
    public function needsOnboarding(): bool
    {
        if ($this->isProtectedSuperAdmin()) {
            return false;
        }

        return is_null($this->onboarding_completed_at);
    }

    public function primaryRoleName(): ?string
    {
        $roles = $this->loadMissing('roles')->roles;

        if ($roles->count() !== 1
            || ($roles->first()->guard_name ?? Role::query()->whereKey($roles->first()->getKey())->value('guard_name')) !== 'web'
            || ! in_array($roles->first()->name, PrimaryRoleService::PRIMARY_ROLES, true)) {
            return null;
        }

        return (string) $roles->first()->name;
    }

    public function hasAmbiguousPrimaryRoles(): bool
    {
        $roleCount = $this->relationLoaded('roles')
            ? $this->roles->count()
            : $this->roles()->count();

        return $roleCount > 1;
    }

    public function scholarshipPosition(): ?string
    {
        if ($this->primaryRoleName() !== 'admin') {
            return null;
        }

        return match ($this->scholarship_position) {
            'scholar_head' => 'scholar_head',
            'assistant', 'scholar_assistant' => 'assistant',
            default => null,
        };
    }

    public function isScholarshipOperator(): bool
    {
        return $this->scholarshipPosition() !== null;
    }

    public function isScholarshipHead(): bool
    {
        return $this->scholarshipPosition() === 'scholar_head';
    }

    public function isScholarshipAssistant(): bool
    {
        return $this->scholarshipPosition() === 'assistant';
    }

    public function isSuperAdmin(): bool
    {
        return $this->primaryRoleName() === 'superadmin';
    }

    public function isAttendanceStation(): bool
    {
        return $this->primaryRoleName() === 'attendance_station'
            && $this->hasEffectivePermission('attendance.station.use');
    }

    public function canOverrideScholarshipDecisions(): bool
    {
        return $this->isSuperAdmin() || $this->isScholarshipOperator();
    }

    public function canFinalizeRenewal(): bool
    {
        return $this->hasEffectivePermission('renewal.requests.approve')
            && ! $this->isScholarshipAssistant();
    }

    public function canManageVoucherLifecycle(): bool
    {
        return $this->hasEffectivePermission('vouchers.manage')
            && ! $this->isScholarshipAssistant();
    }

    public function isProtectedSuperAdmin(): bool
    {
        if (! $this->hasRole('superadmin')) {
            return false;
        }

        if (strtoupper((string) $this->user_code) === 'GRC-SA-0001') {
            return true;
        }

        $defaultEmail = strtolower(trim((string) env('SUPER_ADMIN_EMAIL', 'superadmin@grc-attendance.local')));
        if ($defaultEmail !== '' && strtolower((string) $this->email) === $defaultEmail) {
            return true;
        }

        $earliestId = static::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'superadmin'))
            ->orderBy('id')
            ->value('id');

        return $earliestId !== null && (int) $this->id === (int) $earliestId;
    }

    public static function superAdminCount(): int
    {
        return static::query()
            ->whereHas('roles', fn (Builder $query): Builder => $query->where('name', 'superadmin'))
            ->count();
    }

    /**
     * @deprecated Use isSuperAdmin(); the role has full authorized module access.
     */
    public function isTechnicalSuperAdmin(): bool
    {
        return $this->isSuperAdmin();
    }

    /** @param string|int|Role|Collection|BackedEnum|array<int, string|int|Role|BackedEnum> $roles */
    public function hasRole($roles, ?string $guard = null): bool
    {
        $primaryRoleName = $this->primaryRoleName();

        if ($primaryRoleName === null) {
            return false;
        }

        return $primaryRoleName !== null && $this->hasRoleViaRoles($roles, $guard);
    }

    /** @param string|int|Permission|BackedEnum $permission */
    public function hasPermissionTo($permission, ?string $guardName = null): bool
    {
        $primaryRole = $this->primaryRoleName();

        if ($primaryRole === null) {
            return false;
        }

        if ($primaryRole === 'superadmin') {
            return true;
        }

        $permissionName = $this->permissionName($permission);

        if ($primaryRole === 'admin'
            && $this->scholarshipPosition() === null
            && self::requiresAdminPosition($permissionName)) {
            return false;
        }

        if ($primaryRole === 'admin'
            && $this->isScholarshipAssistant()
            && $permissionName === 'renewal.requests.approve') {
            return false;
        }

        if ($permissionName !== null) {
            // Permission cache entries can retain an old name-to-ID map after a
            // migration. Resolve the current row before Spatie checks the role.
            $permissionQuery = Permission::query()
                ->where('guard_name', $guardName ?? $this->getDefaultGuardName());

            $permissionQuery = is_int($permission)
                ? $permissionQuery->whereKey($permission)
                : $permissionQuery->where('name', $permissionName);

            $permission = $permissionQuery->first() ?? $permission;
        }

        return $this->hasPermissionToViaRoles($permission, $guardName);
    }

    public function hasEffectivePermission(string $permission): bool
    {
        return $this->can($permission);
    }

    private function permissionName(mixed $permission): ?string
    {
        if ($permission instanceof Permission) {
            return $permission->name;
        }

        if ($permission instanceof BackedEnum) {
            return (string) $permission->value;
        }

        if (is_int($permission)) {
            return Permission::query()->whereKey($permission)->value('name');
        }

        return is_string($permission) ? $permission : null;
    }

    public static function requiresAdminPosition(?string $permissionName): bool
    {
        if ($permissionName === null) {
            return false;
        }

        return in_array($permissionName, self::ADMIN_POSITION_REQUIRED_PERMISSIONS, true)
            || collect(self::ADMIN_POSITION_REQUIRED_PERMISSION_PREFIXES)
                ->contains(fn (string $prefix): bool => str_starts_with($permissionName, $prefix));
    }

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            $nameParts = array_filter([
                $user->first_name,
                $user->middle_name,
                $user->last_name,
            ], static fn (mixed $part): bool => filled($part));

            if ($nameParts !== [] && $user->isDirty(['first_name', 'middle_name', 'last_name'])) {
                $user->name = trim(implode(' ', $nameParts));
            }
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function addedAcademicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'added_academic_term_id');
    }

    public function academicTerms(): BelongsToMany
    {
        return $this->belongsToMany(AcademicTerm::class)->withTimestamps();
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function gratisHours(): HasMany
    {
        return $this->hasMany(GratisHour::class);
    }

    public function communityServiceAssignments(): HasMany
    {
        return $this->hasMany(CommunityServiceAssignment::class, 'student_id');
    }

    public function communityServiceSessionsAsTimeInScanner(): HasMany
    {
        return $this->hasMany(CommunityServiceSession::class, 'time_in_scanner_id');
    }

    public function communityServiceSessionsAsTimeOutScanner(): HasMany
    {
        return $this->hasMany(CommunityServiceSession::class, 'time_out_scanner_id');
    }

    public function studentDutyAssignments(): HasMany
    {
        return $this->hasMany(StudentDutyAssignment::class, 'student_id');
    }

    public function studentDutySchedules(): HasMany
    {
        return $this->hasMany(EmployeeDutySchedule::class, 'student_id');
    }

    public function fellowshipAttendances(): HasMany
    {
        return $this->hasMany(FellowshipAttendance::class);
    }

    public function pastoredFellowships(): BelongsToMany
    {
        return $this->belongsToMany(FellowshipSchedule::class, 'fellowship_schedule_pastor', 'pastor_id', 'fellowship_schedule_id')
            ->withTimestamps();
    }

    public function ledCaregroups(): BelongsToMany
    {
        return $this->belongsToMany(Caregroup::class, 'caregroup_leader', 'leader_id', 'caregroup_id')
            ->withTimestamps();
    }

    public function caregroups(): BelongsToMany
    {
        return $this->belongsToMany(Caregroup::class, 'caregroup_student', 'student_id', 'caregroup_id')
            ->withTimestamps();
    }

    public function caregroupAttendances(): HasMany
    {
        return $this->hasMany(CaregroupAttendance::class);
    }

    public function devotionNotebooks(): HasMany
    {
        return $this->hasMany(DevotionNotebook::class);
    }

    public function devotionVerifications(): HasMany
    {
        return $this->hasMany(DevotionVerification::class);
    }

    public function gradeSlipSubmissions(): HasMany
    {
        return $this->hasMany(GradeSlipSubmission::class);
    }

    public function renewalRequests(): HasMany
    {
        return $this->hasMany(RenewalRequest::class);
    }

    public function updatingApplications(): HasMany
    {
        return $this->hasMany(UpdatingApplication::class);
    }

    public function scannedAttendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class, 'scanner_user_id');
    }

    public function scholarshipScannerAssignments(): HasMany
    {
        return $this->hasMany(ScholarshipScannerAssignment::class);
    }

    public function departmentEmployeeAssignments(): HasMany
    {
        return $this->hasMany(DepartmentEmployeeAssignment::class);
    }

    public function employeeDutySchedules(): HasMany
    {
        return $this->hasMany(EmployeeDutySchedule::class, 'employee_id');
    }

    public function scholarshipSessionAttendances(): HasMany
    {
        return $this->hasMany(ScholarshipSessionAttendance::class);
    }

    public function qrTokens(): HasMany
    {
        return $this->hasMany(QrToken::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managed_by');
    }

    /**
     * @return BelongsToMany<Team, $this, TeamMembership>
     */
    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'team_members', 'user_id', 'team_id')
            ->using(TeamMembership::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<TeamMembership, $this>
     */
    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function currentTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'current_team_id');
    }

    public function currentTeamDisplayName(): ?string
    {
        return $this->currentTeam?->name;
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar) {
            return null;
        }

        if (config('filesystems.disks.public.driver') === 'local') {
            return Storage::disk('public')->exists($this->avatar)
                ? '/storage/'.ltrim($this->avatar, '/')
                : null;
        }

        return Storage::disk('public')->url($this->avatar);
    }

    public function belongsToTeam(Team $team): bool
    {
        return $this->teams()->whereKey($team->id)->exists();
    }

    public function switchTeam(Team $team): bool
    {
        if (! $this->belongsToTeam($team)) {
            return false;
        }

        $this->update(['current_team_id' => $team->id]);
        $this->setRelation('currentTeam', $team);

        return true;
    }

    public function teamRole(Team $team): ?TeamRole
    {
        return $this->teamMemberships()
            ->where('team_id', $team->id)
            ->first()?->role;
    }

    public function managedStudents(): HasMany
    {
        return $this->hasMany(User::class, 'managed_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    /**
     * Restrict a user list to records visible to the given viewer.
     *
     * Superadmins retain the full user-management view. All other viewers
     * must not receive protected superadmin records from list queries.
     */
    public function scopeVisibleTo(Builder $query, ?self $viewer = null): Builder
    {
        if ($viewer?->hasRole('superadmin')) {
            return $query;
        }

        return $query->whereDoesntHave(
            'roles',
            fn (Builder $roleQuery): Builder => $roleQuery
                ->where('name', 'superadmin')
                ->where('guard_name', 'web'),
        );
    }

    public static function normalizeUserCode(?string $userCode): string
    {
        return str_replace([' ', '-'], '', Str::lower(trim((string) $userCode)));
    }

    /**
     * Generate the next queueing-system employee ID in GRCMMYY-XXX format.
     */
    public static function generateEmployeeCode(): string
    {
        $prefix = 'GRC'.now()->format('my').'-';

        $latestSequence = static::query()
            ->where('user_code', 'like', $prefix.'%')
            ->pluck('user_code')
            ->map(static function (?string $code): int {
                if ($code !== null && preg_match('/^GRC\d{4}-(\d+)$/i', trim($code), $matches) === 1) {
                    return (int) $matches[1];
                }

                return 0;
            })
            ->max() ?? 0;

        return $prefix.str_pad((string) ($latestSequence + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}
