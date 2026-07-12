<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionMatrix
{
    /**
     * @param  Collection<int, Permission>  $permissions
     * @return array<int, array{key: string, label: string, ids: array<int, int>, permissions: array<int, array{id: int, name: string}>}>
     */
    public function groupedPermissions(Collection $permissions): array
    {
        return $permissions
            ->groupBy(fn (Permission $permission): string => $this->groupKey($permission->name))
            ->sortKeys()
            ->map(function (Collection $group, string $groupKey): array {
                $items = $group
                    ->sortBy('name')
                    ->map(fn (Permission $permission): array => [
                        'id' => (int) $permission->id,
                        'name' => (string) $permission->name,
                    ])
                    ->values();

                return [
                    'key' => $groupKey,
                    'label' => $this->groupLabel($groupKey),
                    'ids' => $items->pluck('id')->all(),
                    'permissions' => $items->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Role>  $roles
     * @return array<string, array<int, int>>
     */
    public function rolePermissionMap(Collection $roles): array
    {
        return $roles
            ->mapWithKeys(fn (Role $role): array => [
                (string) $role->id => $role->permissions
                    ->pluck('id')
                    ->map(static fn (mixed $permissionId): int => (int) $permissionId)
                    ->unique()
                    ->values()
                    ->all(),
            ])
            ->all();
    }

    public function groupKey(string $permissionName): string
    {
        return Str::of($permissionName)
            ->before('.')
            ->replace('-', '_')
            ->toString();
    }

    public function groupLabel(string $groupKey): string
    {
        return Str::headline(str_replace('_', ' ', $groupKey));
    }
}
