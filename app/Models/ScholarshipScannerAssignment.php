<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipScannerAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'area',
        'permission_granted_by_assignment',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'permission_granted_by_assignment' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}
