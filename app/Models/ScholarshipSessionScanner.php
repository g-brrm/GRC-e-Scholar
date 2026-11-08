<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipSessionScanner extends Model
{
    use HasFactory;

    protected $fillable = [
        'scholarship_attendance_session_id',
        'user_id',
        'assigned_by',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ScholarshipAttendanceSession::class, 'scholarship_attendance_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
