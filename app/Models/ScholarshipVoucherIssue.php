<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScholarshipVoucherIssue extends Model
{
    protected $fillable = [
        'renewal_request_id',
        'legacy_voucher_id',
        'issue_number',
        'code_ciphertext',
        'code_hash',
        'code_reference',
        'status',
        'issued_at',
        'expires_at',
        'redeemed_at',
        'redeemed_by',
        'void_reason',
        'replaces_issue_id',
    ];

    protected $hidden = [
        'code_hash',
        'code_ciphertext',
    ];

    protected function casts(): array
    {
        return [
            'code_ciphertext' => 'encrypted',
            'issue_number' => 'integer',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'redeemed_at' => 'datetime',
        ];
    }

    public function renewalRequest(): BelongsTo
    {
        return $this->belongsTo(RenewalRequest::class);
    }

    public function legacyVoucher(): BelongsTo
    {
        return $this->belongsTo(ScholarshipVoucher::class, 'legacy_voucher_id');
    }

    public function redeemer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }

    public function replacesIssue(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaces_issue_id');
    }

    public function replacementIssues(): HasMany
    {
        return $this->hasMany(self::class, 'replaces_issue_id');
    }

    public function getCodeAttribute(): string
    {
        return (string) $this->getAttribute('code_ciphertext');
    }

    public function effectiveStatus(): string
    {
        return $this->status === 'issued' && $this->expires_at?->lessThanOrEqualTo(now())
            ? 'expired'
            : $this->status;
    }
}
