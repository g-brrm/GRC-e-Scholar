<?php

it('adds bulk delete wiring to phase one superadmin modules', function () {
    $departmentsClass = file_get_contents(app_path('Livewire/Departments.php'));
    $rolesClass = file_get_contents(app_path('Livewire/Roles.php'));
    $permissionsClass = file_get_contents(app_path('Livewire/Permissions.php'));

    $departmentsView = file_get_contents(resource_path('views/livewire/departments.blade.php'));
    $rolesView = file_get_contents(resource_path('views/livewire/roles.blade.php'));
    $permissionsView = file_get_contents(resource_path('views/livewire/permissions.blade.php'));

    expect($departmentsClass)
        ->toContain('selectedDepartmentIds')
        ->toContain('confirmDeleteSelectedDepartments')
        ->toContain('proceedDeleteSelectedDepartments');

    expect($rolesClass)
        ->toContain('selectedRoleIds')
        ->toContain('confirmDeleteSelectedRoles')
        ->toContain('proceedDeleteSelectedRoles');

    expect($permissionsClass)
        ->toContain('selectedPermissionIds')
        ->toContain('confirmDeleteSelectedPermissions')
        ->toContain('proceedDeleteSelectedPermissions');

    expect($departmentsView)
        ->toContain('wire:model.live="selectedDepartmentIds"')
        ->toContain('Delete Selected');

    expect($rolesView)
        ->toContain('wire:model.live="selectedRoleIds"')
        ->toContain('Delete Selected');

    expect($permissionsView)
        ->toContain('wire:model.live="selectedPermissionIds"')
        ->toContain('Delete Selected');
});
