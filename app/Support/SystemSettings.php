<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;

final class SystemSettings
{
    private const CACHE_PREFIX = 'system_setting:';

    public static function string(string $key, string $default): string
    {
        $value = self::getRaw($key);

        if ($value === null || trim($value) === '') {
            return $default;
        }

        return $value;
    }

    public static function integer(string $key, int $default, int $minimum = 1): int
    {
        $value = self::getRaw($key);

        if ($value === null || trim($value) === '') {
            return max($default, $minimum);
        }

        return max((int) $value, $minimum);
    }

    public static function set(
        string $key,
        string $value,
        string $type = 'string',
        string $group = 'general',
        ?string $description = null,
        ?int $updatedBy = null,
    ): void {
        SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'group' => $group,
                'description' => $description,
                'updated_by' => $updatedBy,
            ]
        );

        self::forget($key);
    }

    public static function forget(string $key): void
    {
        Cache::forget(self::cacheKey($key));
    }

    private static function getRaw(string $key): ?string
    {
        return Cache::remember(self::cacheKey($key), now()->addMinutes(5), function () use ($key): ?string {
            return SystemSetting::query()
                ->where('key', $key)
                ->value('value');
        });
    }

    private static function cacheKey(string $key): string
    {
        return self::CACHE_PREFIX.$key;
    }
}
