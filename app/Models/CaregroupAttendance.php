<?php

namespace App\Models;

use Database\Factories\CaregroupAttendanceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CaregroupAttendance extends Model
{
    /** @use HasFactory<CaregroupAttendanceFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'meeting_date',
        'attended',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'attended' => 'boolean',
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
}
