<?php

namespace App\Models;

use Database\Factories\GradeSlipSubmissionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeSlipSubmission extends Model
{
    /** @use HasFactory<GradeSlipSubmissionFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'submission_date',
        'file_path',
        'scholarship_student_document_id',
        'status',
        'verified_by',
        'verified_at',
        'gwa',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'submission_date' => 'date',
            'verified_at' => 'datetime',
            'gwa' => 'decimal:2',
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

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function studentDocument(): BelongsTo
    {
        return $this->belongsTo(ScholarshipStudentDocument::class, 'scholarship_student_document_id');
    }

    public function scopeForCurrentUser($query): void
    {
        $query->where('user_id', auth()->id());
    }

    public function scopeForTerm($query, int $termId): void
    {
        $query->where('academic_term_id', $termId);
    }
}
