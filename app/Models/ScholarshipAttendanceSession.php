<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScholarshipAttendanceSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_term_id',
        'fellowship_schedule_id',
        'context',
        'title',
        'meeting_date',
        'opens_at',
        'closes_at',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function fellowshipSchedule(): BelongsTo
    {
        return $this->belongsTo(FellowshipSchedule::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scanners(): HasMany
    {
        return $this->hasMany(ScholarshipSessionScanner::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ScholarshipSessionAttendance::class);
    }

    public function isOpen(CarbonInterface $at): bool
    {
        return $this->status === 'open'
            && $at->greaterThanOrEqualTo($this->opens_at)
            && $at->lessThan($this->closes_at);
    }
}
