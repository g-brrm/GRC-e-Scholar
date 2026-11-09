<?php

namespace App\Models;

use Database\Factories\GratisHourFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class GratisHour extends Model
{
    /** @use HasFactory<GratisHourFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'student_duty_assignment_id',
        'hours',
        'description',
        'verified_by',
        'verified_at',
        'duty_type',
    ];

    protected function casts(): array
    {
        return [
            'hours' => 'decimal:2',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function studentDutyAssignment(): BelongsTo
    {
        return $this->belongsTo(StudentDutyAssignment::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeForCurrentUser($query): void
    {
        $query->where('user_id', auth()->id());
    }

    public function scopeForTerm($query, int $termId): void
    {
        $query->where('academic_term_id', $termId);
    }

    public function scopeOfType($query, string $type): void
    {
        $query->where('duty_type', $type);
    }

    public function scopeBeadleCredits($query): void
    {
        $query->where('duty_type', 'beadle_credit');
    }

    public function scopeRegularDuty($query): void
    {
        $query->where('duty_type', 'regular_duty');
    }

    public function scopeAdvanceDuty($query): void
    {
        $query->where('duty_type', 'advance_duty');
    }

    public function dutyTypeLabel(): string
    {
        return match ($this->duty_type) {
            'regular_duty' => 'Regular Duty',
            'advance_duty' => 'Advance Duty',
            'beadle_credit' => 'Beadle Credit',
            default => Str::headline($this->duty_type ?? ''),
        };
    }
}
