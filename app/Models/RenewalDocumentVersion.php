<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RenewalDocumentVersion extends Model
{
    protected $fillable = [
        'renewal_document_id',
        'version_number',
        'scholarship_student_document_id',
        'status',
        'submitted_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function renewalDocument(): BelongsTo
    {
        return $this->belongsTo(RenewalDocument::class);
    }

    public function studentDocument(): BelongsTo
    {
        return $this->belongsTo(ScholarshipStudentDocument::class, 'scholarship_student_document_id');
    }
}
