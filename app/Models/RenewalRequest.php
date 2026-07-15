<?php

namespace App\Models;

use Database\Factories\RenewalRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RenewalRequest extends Model
{
    /** @use HasFactory<RenewalRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'renewal_window_id',
        'status',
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

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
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
            'approved' => 'Approved',
            'rejected' => 'Rejected',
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
