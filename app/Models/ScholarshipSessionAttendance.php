<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipSessionAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'scholarship_attendance_session_id',
        'user_id',
        'scanned_by',
        'scanned_at',
    ];

    protected function casts(): array
    {
        return ['scanned_at' => 'datetime'];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ScholarshipAttendanceSession::class, 'scholarship_attendance_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
