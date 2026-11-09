<?php

namespace App\Models;

use App\Enums\TeamRole;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmailContract
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, MustVerifyEmail, Notifiable, TwoFactorAuthenticatable;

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
        ];
    }

    /**
     * Determine if the user needs to complete the onboarding wizard.
     *
     * Technical admins and scholarship operators with one primary role are exempt.
     */
    public function needsOnboarding(): bool
    {
        if (in_array($this->primaryRoleName(), ['superadmin', 'admin', 'scholarship_head', 'scholarship_assistant'], true)) {
            return false;
        }

        return is_null($this->onboarding_completed_at);
    }

    public function primaryRoleName(): ?string
    {
        $roles = $this->relationLoaded('roles')
            ? $this->roles->pluck('name')
            : $this->roles()->pluck('name');

        return $roles->count() === 1 ? (string) $roles->first() : null;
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
        $primaryRole = $this->primaryRoleName();

        if ($primaryRole === 'admin' && in_array($this->scholarship_position, ['scholar_head', 'assistant'], true)) {
            return $this->scholarship_position;
        }

        return match ($primaryRole) {
            'scholarship_head' => 'scholar_head',
            'scholarship_assistant' => 'assistant',
            default => null,
        };
    }

    public function isScholarshipOperator(): bool
    {
        return in_array($this->primaryRoleName(), ['admin', 'scholarship_head', 'scholarship_assistant'], true);
    }

    public function isScholarshipHead(): bool
    {
        return $this->scholarshipPosition() === 'scholar_head';
    }

    public function isScholarshipAssistant(): bool
    {
        return $this->scholarshipPosition() === 'assistant';
    }

    public function isTechnicalSuperAdmin(): bool
    {
        return $this->hasRole('superadmin');
    }

    public function hasEffectivePermission(string $permission): bool
    {
        return $this->can($permission);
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

    public function studentDutyAssignments(): HasMany
    {
        return $this->hasMany(StudentDutyAssignment::class, 'student_id');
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
            return '/storage/'.ltrim($this->avatar, '/');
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
