<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Caregroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'fellowship_schedule_id',
        'name',
    ];

    public function fellowshipSchedule(): BelongsTo
    {
        return $this->belongsTo(FellowshipSchedule::class);
    }

    public function leaders(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'caregroup_leader', 'caregroup_id', 'leader_id')
            ->withTimestamps();
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'caregroup_student', 'caregroup_id', 'student_id')
            ->withTimestamps();
    }
}
