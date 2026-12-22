<?php

namespace App\Models;

use Database\Factories\RenewalRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RenewalRequest extends Model
{
    /** @use HasFactory<RenewalRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'renewal_window_id',
        'scholarship_cycle_id',
        'scholarship_rule_set_id',
        'status',
        'approval_source',
        'rule_snapshot',
        'compliance_snapshot',
        'submitted_at',
        'selected_renewal_date',
        'voucher',
        'control_number',
        'reviewed_by',
        'reviewed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'selected_renewal_date' => 'date',
            'rule_snapshot' => 'array',
            'compliance_snapshot' => 'array',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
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

    public function renewalWindow(): BelongsTo
    {
        return $this->belongsTo(RenewalWindow::class);
    }

    public function scholarshipRuleSet(): BelongsTo
    {
        return $this->belongsTo(ScholarshipRuleSet::class);
    }

    public function scholarshipCycle(): BelongsTo
    {
        return $this->belongsTo(ScholarshipCycle::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function renewalDocuments(): HasMany
    {
        return $this->hasMany(RenewalDocument::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(RenewalRequestAttempt::class)->orderBy('attempt_number');
    }

    public function scholarshipVoucher(): HasOne
    {
        return $this->hasOne(ScholarshipVoucher::class);
    }

    public function voucherIssues(): HasMany
    {
        return $this->hasMany(ScholarshipVoucherIssue::class)->orderBy('issue_number');
    }

    public function overrideDecisions(): HasMany
    {
        return $this->hasMany(ScholarshipOverrideDecision::class);
    }

    public function aiReviews(): MorphMany
    {
        return $this->morphMany(ScholarshipAiReview::class, 'reviewable');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'submitted' => 'Pending Approval',
            'pending_review' => 'Pending Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'reversed' => 'Reversed',
            default => 'Unknown',
        };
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
