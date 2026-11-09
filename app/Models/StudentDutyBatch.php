<?php

namespace App\Models;

use Database\Factories\StudentDutyBatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentDutyBatch extends Model
{
    /** @use HasFactory<StudentDutyBatchFactory> */
    use HasFactory;

    protected $fillable = [
        'academic_term_id',
        'batch_number',
        'starts_on',
        'ends_on',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'batch_number' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(StudentDutyAssignment::class);
    }

    public function label(): string
    {
        return 'Batch '.$this->batch_number;
    }
}
