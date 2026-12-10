<?php

namespace App\Services;

use App\Models\Department;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class DepartmentDirectory
{
    /** @var array<string, string> */
    private const CANONICAL_CODES = [
        'ADMISSION' => 'Admission',
        'CASHIER' => 'Cashier',
        'CLINIC' => 'Clinic',
        'GUIDANCE' => 'Guidance',
        'IT' => 'IT',
        'OSA' => 'OSA',
        'REGISTRAR' => 'Registrar',
        'RCE' => 'RCE',
        'SCHOLAR' => 'Scholar',
    ];

    /** @var array<string, string> */
    private const CANONICAL_NAME_CODES = [
        'admission' => 'ADMISSION',
        'cashier' => 'CASHIER',
        'clinic' => 'CLINIC',
        'guidance' => 'GUIDANCE',
        'it' => 'IT',
        'osa' => 'OSA',
        'registrar' => 'REGISTRAR',
        'rce' => 'RCE',
        'scholar' => 'SCHOLAR',
    ];

    /** @var array<string, string> */
    private const LEGACY_NAME_CODES = [
        'admission office' => 'ADMISSION',
        'guidance office' => 'GUIDANCE',
        'it office' => 'IT',
        'office of student affairs' => 'OSA',
        'registration office' => 'REGISTRAR',
        'scholarship office' => 'SCHOLAR',
    ];

    /**
     * Return one representative per department, keeping legacy record IDs attached.
     *
     * @return Collection<int, Department>
     */
    public function departments(): Collection
    {
        return Department::query()
            ->with('head:id,name')
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Department $department): string => self::groupKey(
                (string) $department->getRawOriginal('name'),
                (string) ($department->getRawOriginal('code') ?? ''),
            ))
            ->map(function (Collection $members, string $key): Department {
                $code = Str::startsWith($key, 'code:') ? Str::after($key, 'code:') : null;
                $canonicalName = $code === null ? null : self::CANONICAL_CODES[$code];
                $representative = $members->first(fn (Department $department): bool => Str::upper((string) $department->getRawOriginal('code')) === $code)
                    ?? ($canonicalName === null ? null : $members->first(fn (Department $department): bool => self::normalizeName((string) $department->getRawOriginal('name')) === self::normalizeName($canonicalName)))
                    ?? $members->first();

                $heads = $members
                    ->map(fn (Department $department) => $department->head)
                    ->filter()
                    ->unique('id')
                    ->values();

                $label = self::displayName(
                    (string) $representative->getRawOriginal('name'),
                    (string) ($representative->getRawOriginal('code') ?? ''),
                );
                $representative->setRelation('directoryMetadata', [
                    'label' => $label,
                    'ids' => $members->pluck('id')->map(static fn ($id): int => (int) $id)->all(),
                    'names' => $members
                        ->map(fn (Department $department): string => (string) $department->getRawOriginal('name'))
                        ->push($label)
                        ->unique()
                        ->values()
                        ->all(),
                    'users_count' => (int) $members->sum('users_count'),
                ]);
                $representative->setRelation('head', $heads->first());

                return $representative;
            })
            ->sortBy(fn (Department $department): string => Str::lower((string) $department->directory_label))
            ->values();
    }

    /** @return array<int, string> */
    public function options(): array
    {
        return $this->departments()
            ->mapWithKeys(fn (Department $department): array => [(int) $department->id => (string) $department->directory_label])
            ->all();
    }

    /** @return array<int, string> */
    public function optionsForDepartmentId(int $departmentId): array
    {
        $canonicalId = $this->canonicalDepartmentIdFor($departmentId);

        if ($canonicalId === null) {
            return [];
        }

        return collect($this->options())
            ->only($canonicalId)
            ->all();
    }

    /** @return array<int, int> */
    public function departmentIdsFor(int $departmentId): array
    {
        foreach ($this->departments() as $department) {
            $ids = (array) $department->directory_ids;
            if (in_array($departmentId, $ids, true)) {
                return $ids;
            }
        }

        return [];
    }

    public function canonicalDepartmentIdFor(int $departmentId): ?int
    {
        foreach ($this->departments() as $department) {
            if (in_array($departmentId, (array) $department->directory_ids, true)) {
                return (int) $department->id;
            }
        }

        return null;
    }

    /** @return array<string, int> */
    public function nameToCanonicalIdMap(): array
    {
        $map = [];

        foreach ($this->departments() as $department) {
            foreach ((array) $department->directory_names as $name) {
                $map[self::normalizeName((string) $name)] = (int) $department->id;
            }

            $map[self::normalizeName((string) $department->directory_label)] = (int) $department->id;
        }

        return $map;
    }

    public function findByNameOrAlias(string $name): ?Department
    {
        $normalizedName = self::normalizeName($name);

        foreach ($this->departments() as $department) {
            if (in_array($normalizedName, array_map(self::normalizeName(...), (array) $department->directory_names), true)
                || self::normalizeName((string) $department->directory_label) === $normalizedName
            ) {
                return $department;
            }
        }

        return null;
    }

    public static function displayName(string $name, string $code = ''): string
    {
        $normalizedName = self::normalizeName($name);
        $canonicalCode = self::LEGACY_NAME_CODES[$normalizedName] ?? self::CANONICAL_NAME_CODES[$normalizedName] ?? null;

        if ($canonicalCode !== null) {
            return self::CANONICAL_CODES[$canonicalCode];
        }

        $normalizedCode = Str::upper(trim($code));

        return trim($name) !== ''
            ? trim($name)
            : (self::CANONICAL_CODES[$normalizedCode] ?? '');
    }

    public static function canonicalName(string $name): string
    {
        return self::displayName(trim($name));
    }

    private static function groupKey(string $name, string $code): string
    {
        $normalizedCode = Str::upper(trim($code));
        if (isset(self::CANONICAL_CODES[$normalizedCode])) {
            return 'code:'.$normalizedCode;
        }

        $normalizedName = self::normalizeName($name);
        $legacyCode = self::LEGACY_NAME_CODES[$normalizedName] ?? self::CANONICAL_NAME_CODES[$normalizedName] ?? null;

        return $legacyCode === null
            ? 'name:'.self::normalizeName($name)
            : 'code:'.$legacyCode;
    }

    public static function normalizeName(string $name): string
    {
        return Str::lower(trim(preg_replace('/\s+/u', ' ', $name) ?? $name));
    }
}
