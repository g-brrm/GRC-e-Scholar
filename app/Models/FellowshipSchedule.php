<?php

namespace App\Models;

use Database\Factories\FellowshipScheduleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FellowshipSchedule extends Model
{
    /** @use HasFactory<FellowshipScheduleFactory> */
    use HasFactory;

    protected $fillable = [
        'academic_term_id',
        'title',
        'scheduled_date',
        'start_time',
        'end_time',
        'location',
        'church',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_date' => 'date',
            'start_time' => 'datetime',
            'end_time' => 'datetime',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(FellowshipAttendance::class);
    }

    public function pastors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'fellowship_schedule_pastor', 'fellowship_schedule_id', 'pastor_id')
            ->withTimestamps();
    }

    public function caregroups(): HasMany
    {
        return $this->hasMany(Caregroup::class);
    }

    public function scopeForCurrentUser($query): void
    {
        $query->whereHas('attendances', function ($q): void {
            $q->where('user_id', auth()->id());
        });
    }

    public function scopeForTerm($query, int $termId): void
    {
        $query->where('academic_term_id', $termId);
    }

    public function scopeUpcoming($query, int $limit = 5): void
    {
        $query->where('scheduled_date', '>=', now()->toDateString())
            ->orderBy('scheduled_date')
            ->orderBy('start_time')
            ->limit($limit);
    }
}
