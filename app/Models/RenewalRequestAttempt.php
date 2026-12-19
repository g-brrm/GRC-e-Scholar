<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RenewalRequestAttempt extends Model
{
    protected $fillable = [
        'renewal_request_id',
        'attempt_number',
        'status',
        'decision_source',
        'submitted_at',
        'rule_snapshot',
        'compliance_snapshot',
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

    public function renewalRequest(): BelongsTo
    {
        return $this->belongsTo(RenewalRequest::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
