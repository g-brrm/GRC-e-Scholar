<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceLog extends Model
{
    use HasFactory;

    public const STATUS_ON_TIME = 'on_time';

    public const STATUS_LATE = 'late';

    public const STATUS_ABSENT = 'absent';

    public const METHOD_QR_SCAN = 'qr_scan';

    public const METHOD_MANUAL_ENTRY = 'manual_entry';

    public const METHOD_MANUAL_OVERRIDE = 'manual_override';

    protected $fillable = [
        'user_id',
        'academic_term_id',
        'log_date',
        'time_in',
        'time_out',
        'status',
        'recorded_by',
        'method',
        'scanner_user_id',
        'source_ip',
        'source_device',
        'scanned_at',
        'qr_token_id',
        'override_reason',
        'notes',
        'last_scan_hash',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'time_in' => 'datetime',
            'time_out' => 'datetime',
            'scanned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanner_user_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function qrToken(): BelongsTo
    {
        return $this->belongsTo(QrToken::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function scopeForScannerType(Builder $query, string $area): Builder
    {
        return $query->where(function (Builder $query) use ($area): void {
            $query
                ->whereHas('scanner.scholarshipScannerAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->where('area', $area))
                ->orWhere(function (Builder $query) use ($area): void {
                    $query
                        ->whereDoesntHave('scanner.scholarshipScannerAssignments')
                        ->whereHas('recorder.scholarshipScannerAssignments', fn (Builder $assignmentQuery): Builder => $assignmentQuery->where('area', $area));
                });
        });
    }

    public function scannerType(): string
    {
        foreach ([$this->scanner, $this->recorder] as $operator) {
            if ($operator === null) {
                continue;
            }

            $areas = $operator->scholarshipScannerAssignments
                ->pluck('area')
                ->filter()
                ->unique()
                ->values();

            if ($areas->isNotEmpty()) {
                return $areas->implode(', ');
            }
        }

        return '-';
    }
}
