<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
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
        'year_level',
        'scholarship_type',
        'managed_by',
        'password',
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
        ];
    }

    /**
     * Determine if the user needs to complete the onboarding wizard.
     *
     * Super admins and admins are exempt from onboarding.
     */
    public function needsOnboarding(): bool
    {
        if ($this->hasAnyRole(['superadmin', 'admin'])) {
            return false;
        }

        return is_null($this->onboarding_completed_at);
    }

    protected static function booted(): void
    {
        static::saving(function (self $user): void {
            $user->name = trim(implode(' ', array_filter([
                $user->first_name,
                $user->middle_name,
                $user->last_name,
            ])));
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

    public function fellowshipAttendances(): HasMany
    {
        return $this->hasMany(FellowshipAttendance::class);
    }

    public function caregroupAttendances(): HasMany
    {
        return $this->hasMany(CaregroupAttendance::class);
    }

    public function devotionNotebooks(): HasMany
    {
        return $this->hasMany(DevotionNotebook::class);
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

    public function managedStudents(): HasMany
    {
        return $this->hasMany(User::class, 'managed_by');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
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
