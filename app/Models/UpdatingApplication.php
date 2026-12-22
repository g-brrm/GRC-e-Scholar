<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class UpdatingApplication extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'scholarship_cycle_id',
        'scholarship_rule_set_id',
        'status',
        'rule_snapshot',
        'evaluation_snapshot',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
        'attempt_number',
        'approval_source',
    ];

    protected function casts(): array
    {
        return [
            'rule_snapshot' => 'array',
            'evaluation_snapshot' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'attempt_number' => 'integer',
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

    public function scholarshipCycle(): BelongsTo
    {
        return $this->belongsTo(ScholarshipCycle::class);
    }

    public function scholarshipRuleSet(): BelongsTo
    {
        return $this->belongsTo(ScholarshipRuleSet::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(UpdatingApplicationAttempt::class)->orderBy('attempt_number');
    }

    public function currentAttempt(): HasOne
    {
        return $this->hasOne(UpdatingApplicationAttempt::class)
            ->where('attempt_number', $this->attempt_number);
    }

    public function aiReviews(): MorphMany
    {
        return $this->morphMany(ScholarshipAiReview::class, 'reviewable');
    }
}
