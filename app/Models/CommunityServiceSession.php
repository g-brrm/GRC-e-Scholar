<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityServiceSession extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_VOIDED = 'voided';

    protected $fillable = [
        'community_service_assignment_id',
        'time_in',
        'time_out',
        'rendered_hours',
        'status',
        'time_in_scanner_id',
        'time_out_scanner_id',
        'method',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'time_in' => 'datetime',
            'time_out' => 'datetime',
            'rendered_hours' => 'decimal:2',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(CommunityServiceAssignment::class, 'community_service_assignment_id');
    }

    public function timeInScanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'time_in_scanner_id');
    }

    public function timeOutScanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'time_out_scanner_id');
    }
}
