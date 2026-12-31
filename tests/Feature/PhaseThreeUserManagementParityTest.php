<?php

it('adds phase three parity wiring for administrators students and employees', function () {
    $managedUsersClass = file_get_contents(app_path('Livewire/UserManagement/ManagedRoleUsers.php'));
    $managedUsersView = file_get_contents(resource_path('views/livewire/user-management/managed-role-users-list.blade.php'));
    $managedUsersShellView = file_get_contents(resource_path('views/livewire/user-management/managed-role-users.blade.php'));
    $administratorsClass = file_get_contents(app_path('Livewire/Administrators.php'));
    $administratorsView = file_get_contents(resource_path('views/livewire/administrators.blade.php'));

    expect($managedUsersClass)
        ->toContain('public array $selectedUserIds = [];')
        ->toContain('public function clearFilters(): void')
        ->toContain('public function confirmDeleteSelectedUsers(): void')
        ->toContain('public function proceedDeleteSelectedUsers(): void');

    expect($managedUsersView)
        ->toContain('wire:model.live="selectedUserIds"')
        ->toContain('wire:model.live="selectPage"')
        ->toContain('Delete selected')
        ->toContain('showDeleteSelectedUsersModal');
    expect($managedUsersShellView)
        ->toContain('wire:click="clearFilters"');

    expect($administratorsClass)
        ->toContain('public array $selectedAdministratorIds = [];')
        ->toContain('public function clearFilters(): void')
        ->toContain('public function confirmDeleteSelectedAdministrators(): void')
        ->toContain('public function proceedDeleteSelectedAdministrators(): void')
        ->toContain("whereDoesntHave('roles', fn (Builder \$query): Builder => \$query->where('name', 'superadmin'))");

    expect($administratorsView)
        ->toContain('wire:model.live="selectedAdministratorIds"')
        ->toContain('wire:model.live="selectPage"')
        ->toContain('Delete Selected')
        ->toContain('wire:click="clearFilters"')
        ->toContain("route('users.qr.show', \$administrator)")
        ->toContain('showDeleteSelectedAdministratorsModal');
});
