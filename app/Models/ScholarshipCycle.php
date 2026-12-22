<?php

namespace App\Models;

use App\Enums\ScholarshipApplicationPurpose;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScholarshipCycle extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_term_id',
        'renewal_window_id',
        'purpose',
        'opens_at',
        'closes_at',
        'is_active',
        'auto_approve_updating',
        'auto_approve_renewal',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'academic_term_id' => 'integer',
            'renewal_window_id' => 'integer',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'is_active' => 'boolean',
            'auto_approve_updating' => 'boolean',
            'auto_approve_renewal' => 'boolean',
        ];
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function renewalWindow(): BelongsTo
    {
        return $this->belongsTo(RenewalWindow::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatingApplications(): HasMany
    {
        return $this->hasMany(UpdatingApplication::class);
    }

    public function isUpdating(): bool
    {
        return in_array($this->purpose, [
            ScholarshipApplicationPurpose::UpdatingMidterm->value,
            ScholarshipApplicationPurpose::UpdatingFinals->value,
        ], true);
    }

    public function isRenewal(): bool
    {
        return $this->purpose === ScholarshipApplicationPurpose::Renewal->value;
    }

    public function isOpen(CarbonInterface $at): bool
    {
        return $this->is_active
            && $at->greaterThanOrEqualTo($this->opens_at)
            && $at->lessThan($this->closes_at);
    }
}
