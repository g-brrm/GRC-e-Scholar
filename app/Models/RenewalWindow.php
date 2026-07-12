<?php

namespace App\Models;

use Database\Factories\RenewalWindowFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RenewalWindow extends Model
{
    /** @use HasFactory<RenewalWindowFactory> */
    use HasFactory;

    protected $fillable = [
        'academic_term_id',
        'opens_at',
        'closes_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function renewalRequests(): HasMany
    {
        return $this->hasMany(RenewalRequest::class);
    }

    public function scopeForTerm($query, int $termId): void
    {
        $query->where('academic_term_id', $termId);
    }

    public function scopeActive($query): void
    {
        $query->where('is_active', true)
            ->where('opens_at', '<=', now())
            ->where('closes_at', '>=', now());
    }
}
