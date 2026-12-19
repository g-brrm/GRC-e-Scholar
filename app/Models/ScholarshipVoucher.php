<?php

namespace App\Models;

use Database\Factories\ScholarshipVoucherFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ScholarshipVoucher extends Model
{
    /** @use HasFactory<ScholarshipVoucherFactory> */
    use HasFactory;

    protected $fillable = [
        'renewal_request_id',
        'code_hash',
        'code_ciphertext',
        'status',
        'issued_at',
        'expires_at',
        'redeemed_at',
        'redeemed_by',
        'void_reason',
    ];

    protected $hidden = [
        'code_hash',
        'code_ciphertext',
    ];

    protected function casts(): array
    {
        return [
            'code_ciphertext' => 'encrypted',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'redeemed_at' => 'datetime',
        ];
    }

    public function renewalRequest(): BelongsTo
    {
        return $this->belongsTo(RenewalRequest::class);
    }

    public function redeemer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'redeemed_by');
    }

    public function issue(): HasOne
    {
        return $this->hasOne(ScholarshipVoucherIssue::class, 'legacy_voucher_id');
    }

    public function getCodeAttribute(): string
    {
        return (string) $this->getAttribute('code_ciphertext');
    }
}
