<?php

namespace App\Models;

use Database\Factories\FellowshipAttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FellowshipAttendance extends Model
{
    /** @use HasFactory<FellowshipAttendanceFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'fellowship_schedule_id',
        'attended',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'attended' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fellowshipSchedule(): BelongsTo
    {
        return $this->belongsTo(FellowshipSchedule::class);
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
        $query->whereHas('fellowshipSchedule', function ($q) use ($termId): void {
            $q->where('academic_term_id', $termId);
        });
    }
}
