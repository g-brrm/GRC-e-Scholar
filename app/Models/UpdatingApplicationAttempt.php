<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UpdatingApplicationAttempt extends Model
{
    protected $fillable = [
        'updating_application_id',
        'attempt_number',
        'status',
        'submitted_at',
        'rule_snapshot',
        'compliance_snapshot',
        'decision_source',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'submitted_at' => 'datetime',
            'rule_snapshot' => 'array',
            'compliance_snapshot' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function updatingApplication(): BelongsTo
    {
        return $this->belongsTo(UpdatingApplication::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
