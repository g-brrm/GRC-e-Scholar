<?php

namespace App\Services;

use App\Support\PermissionMatrix;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\MemcachedStore;
use Illuminate\Cache\RedisStore;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

class PermissionAutoPopulateService
{
    /**
     * Cache tag for permission-related cache entries.
     */
    private const CACHE_TAG = 'permissions';

    /**
     * Cache TTL in seconds (1 hour).
     */
    private const CACHE_TTL = 3600;

    private readonly PermissionMatrix $permissionMatrix;

    public function __construct(?PermissionMatrix $permissionMatrix = null)
    {
        $this->permissionMatrix = $permissionMatrix ?? app(PermissionMatrix::class);
    }

    /**
     * Returns default permissions for a role.
     *
     * @return Collection<int, Permission>
     */
    public function getDefaultPermissionsForRole(int|string $roleId): Collection
    {
        $cacheKey = 'role_default_permissions.'.$roleId;

        return $this->cacheRemember($cacheKey, function () use ($roleId): Collection {
            $permissionIds = DB::table('role_has_permissions')
                ->where('role_id', (int) $roleId)
                ->pluck('permission_id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            if ($permissionIds === []) {
                return collect();
            }

            return Permission::query()
                ->whereIn('id', $permissionIds)
                ->orderBy('name')
                ->get();
        });
    }

    /**
     * Returns permissions grouped by group key for a role.
     *
     * @return array<int, array{key: string, label: string, ids: array<int, int>, permissions: array<int, array{id: int, name: string}>}>
     */
    public function getPermissionsByGroup(int|string $roleId): array
    {
        $key = 'role_permissions_grouped.'.$roleId;

        return $this->cacheRemember($key, function () use ($roleId): array {
            $permissions = $this->getDefaultPermissionsForRole($roleId);

            return $this->permissionMatrix->groupedPermissions($permissions);
        });
    }

    /**
     * Clear permission cache for a specific role.
     */
    public function clearPermissionCache(int|string $roleId): void
    {
        $keys = [
            'role_default_permissions.'.$roleId,
            'role_permissions_grouped.'.$roleId,
        ];

        foreach ($keys as $key) {
            if ($this->supportsTags()) {
                Cache::tags([self::CACHE_TAG])->forget($key);
            } else {
                Cache::forget($this->versionedKey($key));
            }
        }
    }

    /**
     * Clear all permission cache entries.
     *
     * Uses tag-based flush when the driver supports it (Redis, Memcached, Array).
     * Falls back to a version-key strategy: we increment a global version number
     * so all existing cache entries with an older version prefix are effectively
     * invalidated on next read (they'll miss and be re-cached under the new version).
     */
    public function clearAllPermissionCache(): void
    {
        if ($this->supportsTags()) {
            Cache::tags([self::CACHE_TAG])->flush();
        } else {
            Cache::increment($this->prefixedKey('version'));
        }
    }

    /**
     * Remember a value in cache, using tags if supported.
     */
    private function cacheRemember(string $key, callable $callback): mixed
    {
        if ($this->supportsTags()) {
            return Cache::tags([self::CACHE_TAG])->remember($key, self::CACHE_TTL, $callback);
        }

        return Cache::remember($this->versionedKey($key), self::CACHE_TTL, $callback);
    }

    /**
     * Check if the current cache driver supports tags.
     */
    private function supportsTags(): bool
    {
        $store = Cache::getStore();

        $tagSupporting = [
            RedisStore::class,
            MemcachedStore::class,
            ArrayStore::class,
        ];

        foreach ($tagSupporting as $class) {
            if ($store instanceof $class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build a prefixed key for non-tag-supporting cache drivers.
     */
    private function prefixedKey(string $key): string
    {
        return self::CACHE_TAG.'_'.$key;
    }

    /**
     * Build a versioned cache key for non-tag-supporting drivers.
     *
     * The version number is incremented on clearAllPermissionCache(),
     * which effectively invalidates all old entries without enumerating keys.
     * Default version is 1 when no version has been set yet.
     */
    private function versionedKey(string $key): string
    {
        $version = Cache::get($this->prefixedKey('version'), 1);

        return $this->prefixedKey('v'.$version.'_'.$key);
    }
}
