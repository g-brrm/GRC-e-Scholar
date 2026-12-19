<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipBulkRun extends Model
{
    protected $fillable = [
        'batch_id',
        'actor_id',
        'workflow',
        'academic_term_id',
        'status',
        'requested_count',
        'processed_count',
        'approved_count',
        'skipped_count',
        'skipped_reasons',
        'processed_chunks',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'academic_term_id' => 'integer',
            'requested_count' => 'integer',
            'processed_count' => 'integer',
            'approved_count' => 'integer',
            'skipped_count' => 'integer',
            'skipped_reasons' => 'array',
            'processed_chunks' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function isRunning(): bool
    {
        return in_array($this->status, ['queued', 'processing'], true);
    }

    public function progressPercent(): int
    {
        if ($this->requested_count <= 0) {
            return 100;
        }

        return (int) min(100, round(($this->processed_count / $this->requested_count) * 100));
    }
}
