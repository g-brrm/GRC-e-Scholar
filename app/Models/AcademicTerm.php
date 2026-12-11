<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class AcademicTerm extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_year_start',
        'academic_year_end',
        'semester',
        'starts_on',
        'ends_on',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'academic_year_start' => 'integer',
            'academic_year_end' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $academicTerm): void {
            if ((int) $academicTerm->academic_year_end < (int) $academicTerm->academic_year_start) {
                throw new RuntimeException('Academic year end must be greater than or equal to the academic year start.');
            }

            if ($academicTerm->starts_on && $academicTerm->ends_on && $academicTerm->ends_on->isBefore($academicTerm->starts_on)) {
                throw new RuntimeException('Term end date must be on or after the term start date.');
            }
        });

        static::creating(function (self $academicTerm): void {
            if (! static::query()->exists()) {
                $academicTerm->is_active = true;
            }
        });

        static::saved(function (self $academicTerm): void {
            if (! $academicTerm->is_active) {
                return;
            }

            static::query()
                ->whereKeyNot($academicTerm->getKey())
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);
        });
    }

    public static function active(): ?self
    {
        static::expirePastTerms();

        return static::query()
            ->where('is_active', true)
            ->first();
    }

    public static function activeId(): ?int
    {
        return static::active()?->getKey();
    }

    public static function expirePastTerms(): int
    {
        if (! Schema::hasTable('academic_terms') || ! Schema::hasColumn('academic_terms', 'ends_on')) {
            return 0;
        }

        return static::query()
            ->where('is_active', true)
            ->whereNotNull('ends_on')
            ->whereDate('ends_on', '<', today())
            ->update([
                'is_active' => false,
                'updated_at' => now(),
            ]);
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function getAcademicYearLabelAttribute(): string
    {
        return "{$this->academic_year_start}-{$this->academic_year_end}";
    }

    public function getLabelAttribute(): string
    {
        return "AY {$this->academic_year_label} - {$this->semester}";
    }
}
