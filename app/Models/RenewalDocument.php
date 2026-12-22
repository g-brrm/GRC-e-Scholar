<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RenewalDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'renewal_request_id',
        'scholarship_student_document_id',
        'type',
        'original_name',
        'mime_type',
        'size_bytes',
        'checksum',
        'provider',
        'provider_key',
        'provider_metadata',
        'status',
        'submitted_by',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $hidden = [
        'provider_key',
        'provider_metadata',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'provider_key' => 'encrypted',
            'provider_metadata' => 'encrypted:array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function renewalRequest(): BelongsTo
    {
        return $this->belongsTo(RenewalRequest::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function studentDocument(): BelongsTo
    {
        return $this->belongsTo(ScholarshipStudentDocument::class, 'scholarship_student_document_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(RenewalDocumentVersion::class)->orderBy('version_number');
    }
}
