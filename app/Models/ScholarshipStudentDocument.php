<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScholarshipStudentDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'type',
        'provider',
        'provider_key',
        'provider_metadata',
        'original_name',
        'mime_type',
        'size_bytes',
        'checksum',
        'uploaded_by',
        'uploaded_at',
        'source_type',
        'source_id',
        'previous_document_id',
    ];

    protected $hidden = [
        'provider_key',
        'provider_metadata',
    ];

    protected function casts(): array
    {
        return [
            'provider_key' => 'encrypted',
            'provider_metadata' => 'encrypted:array',
            'size_bytes' => 'integer',
            'uploaded_at' => 'datetime',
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

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function previousDocument(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_document_id');
    }

    public function nextVersions(): HasMany
    {
        return $this->hasMany(self::class, 'previous_document_id');
    }
}
