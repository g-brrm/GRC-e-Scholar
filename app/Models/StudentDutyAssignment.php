<?php

namespace App\Models;

use Database\Factories\StudentDutyAssignmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StudentDutyAssignment extends Model
{
    public const TYPES = ['regular_duty', 'advance_duty', 'beadle'];

    /** @use HasFactory<StudentDutyAssignmentFactory> */
    use HasFactory;

    protected $fillable = [
        'student_id',
        'academic_term_id',
        'duty_type',
        'student_duty_batch_id',
        'paper_reference',
        'starts_on',
        'ends_on',
        'notes',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(StudentDutyBatch::class, 'student_duty_batch_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function gratisHours(): HasMany
    {
        return $this->hasMany(GratisHour::class);
    }

    public function label(): string
    {
        return match ($this->duty_type) {
            'regular_duty' => 'Regular Duty',
            'advance_duty' => 'Advance Duty',
            'beadle' => 'Beadle',
            default => Str::headline($this->duty_type),
        };
    }

    public function hourEntryType(): string
    {
        return $this->duty_type === 'beadle' ? 'beadle_credit' : $this->duty_type;
    }
}
