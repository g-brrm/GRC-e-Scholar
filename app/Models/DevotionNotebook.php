<?php

namespace App\Models;

use Database\Factories\DevotionNotebookFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DevotionNotebook extends Model
{
    /** @use HasFactory<DevotionNotebookFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'month_number',
        'submission_date',
        'file_path',
        'status',
        'rejection_reason',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'month_number' => 'integer',
            'submission_date' => 'date',
            'verified_at' => 'datetime',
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

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scopeForCurrentUser($query): void
    {
        $query->where('user_id', auth()->id());
    }

    public function scopeForTerm($query, int $termId): void
    {
        $query->where('academic_term_id', $termId);
    }

    public function scopeForMonth($query, int $month): void
    {
        $query->where('month_number', $month);
    }

    public function scopeSubmitted($query): void
    {
        $query->where('status', '!=', 'pending');
    }
}
