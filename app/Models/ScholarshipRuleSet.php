<?php

namespace App\Models;

use App\Enums\ScholarshipApplicationPurpose;
use Database\Factories\ScholarshipRuleSetFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScholarshipRuleSet extends Model
{
    /** @use HasFactory<ScholarshipRuleSetFactory> */
    use HasFactory;

    protected $fillable = [
        'academic_term_id',
        'purpose',
        'version',
        'gratis_required_hours',
        'fellowship_required_count',
        'caregroup_required_count',
        'devotion_required_months',
        'maximum_gwa',
        'is_active',
        'effective_from',
        'published_at',
        'configuration',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'academic_term_id' => 'integer',
            'version' => 'integer',
            'gratis_required_hours' => 'integer',
            'fellowship_required_count' => 'integer',
            'caregroup_required_count' => 'integer',
            'devotion_required_months' => 'integer',
            'maximum_gwa' => 'float',
            'is_active' => 'boolean',
            'effective_from' => 'datetime',
            'published_at' => 'datetime',
            'configuration' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function current(): self
    {
        return static::query()
            ->active()
            ->whereNull('academic_term_id')
            ->whereNull('purpose')
            ->orderByDesc('version')
            ->firstOrFail();
    }

    public static function forTermAndPurpose(int $termId, string $purpose): ?self
    {
        return static::query()
            ->active()
            ->where('academic_term_id', $termId)
            ->where('purpose', $purpose)
            ->whereNotNull('published_at')
            ->orderByDesc('version')
            ->first();
    }

    public static function resolveFor(int $termId, string $purpose): self
    {
        return static::forTermAndPurpose($termId, $purpose)
            ?? static::query()
                ->active()
                ->whereNull('academic_term_id')
                ->whereNull('purpose')
                ->orderByDesc('version')
                ->firstOrFail();
    }

    /**
     * @param  array{gratis_required_hours: int, fellowship_required_count: int, caregroup_required_count: int, devotion_required_months: int, maximum_gwa: float, configuration?: array<string, mixed>|null}  $values
     */
    public static function createPublished(
        int $termId,
        string $purpose,
        array $values,
        ?int $createdBy = null,
    ): self {
        ScholarshipApplicationPurpose::from($purpose);

        return static::query()->getConnection()->transaction(function () use ($termId, $purpose, $values, $createdBy): self {
            $current = static::query()
                ->where('academic_term_id', $termId)
                ->where('purpose', $purpose)
                ->active()
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            if ($current !== null && $current->matches($values)) {
                return $current;
            }

            static::query()
                ->where('academic_term_id', $termId)
                ->where('purpose', $purpose)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);

            return static::query()->create([
                ...$values,
                'academic_term_id' => $termId,
                'purpose' => $purpose,
                'version' => ((int) static::query()->max('version')) + 1,
                'is_active' => true,
                'effective_from' => now(),
                'published_at' => now(),
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'version' => $this->version,
            'academic_term_id' => $this->academic_term_id,
            'purpose' => $this->purpose,
            'gratis_required_hours' => $this->gratis_required_hours,
            'fellowship_required_count' => $this->fellowship_required_count,
            'caregroup_required_count' => $this->caregroup_required_count,
            'devotion_required_months' => $this->devotion_required_months,
            'maximum_gwa' => $this->maximum_gwa,
            'configuration' => $this->configuration ?? [],
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $ruleSet): void {
            if (! $ruleSet->published_at) {
                return;
            }

            $protectedColumns = [
                'academic_term_id',
                'purpose',
                'version',
                'gratis_required_hours',
                'fellowship_required_count',
                'caregroup_required_count',
                'devotion_required_months',
                'maximum_gwa',
                'effective_from',
                'published_at',
                'configuration',
                'created_by',
            ];

            if ($ruleSet->isDirty($protectedColumns)) {
                throw new \RuntimeException('Published scholarship rule versions are immutable. Publish a new version instead.');
            }
        });
    }

    /**
     * @param  array{gratis_required_hours: int, fellowship_required_count: int, caregroup_required_count: int, devotion_required_months: int, maximum_gwa: float}  $values
     */
    public static function createVersion(array $values, ?int $createdBy = null): self
    {
        return static::query()->getConnection()->transaction(function () use ($values, $createdBy): self {
            $current = static::query()
                ->active()
                ->whereNull('academic_term_id')
                ->whereNull('purpose')
                ->orderByDesc('version')
                ->lockForUpdate()
                ->first();

            if ($current !== null && $current->matches($values)) {
                return $current;
            }

            static::query()
                ->where('is_active', true)
                ->whereNull('academic_term_id')
                ->whereNull('purpose')
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);

            return static::query()->create([
                ...$values,
                'version' => ((int) static::query()->max('version')) + 1,
                'is_active' => true,
                'effective_from' => now(),
                'published_at' => now(),
                'created_by' => $createdBy,
            ]);
        });
    }

    /**
     * @param  array{gratis_required_hours: int, fellowship_required_count: int, caregroup_required_count: int, devotion_required_months: int, maximum_gwa: float}  $values
     */
    public function matches(array $values): bool
    {
        return $this->gratis_required_hours === $values['gratis_required_hours']
            && $this->fellowship_required_count === $values['fellowship_required_count']
            && $this->caregroup_required_count === $values['caregroup_required_count']
            && $this->devotion_required_months === $values['devotion_required_months']
            && abs($this->maximum_gwa - $values['maximum_gwa']) < 0.0001
            && (! array_key_exists('configuration', $values)
                || ($this->configuration ?? []) === ($values['configuration'] ?? []));
    }
}
