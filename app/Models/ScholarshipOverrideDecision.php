<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipOverrideDecision extends Model
{
    protected $fillable = [
        'user_id',
        'academic_term_id',
        'renewal_request_id',
        'updating_application_id',
        'decision_type',
        'requirement_key',
        'reason',
        'previous_state',
        'new_state',
        'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'previous_state' => 'array',
            'new_state' => 'array',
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

    public function renewalRequest(): BelongsTo
    {
        return $this->belongsTo(RenewalRequest::class);
    }

    public function updatingApplication(): BelongsTo
    {
        return $this->belongsTo(UpdatingApplication::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
