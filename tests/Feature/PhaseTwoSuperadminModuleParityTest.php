<?php

it('adds phase two superadmin wiring parity for user access and department terminal access', function () {
    $userAccessClass = file_get_contents(app_path('Livewire/UserAccess.php'));
    $userAccessView = file_get_contents(resource_path('views/livewire/user-access.blade.php'));
    $departmentTerminalAccessClass = file_get_contents(app_path('Livewire/DepartmentTerminalAccess.php'));
    $departmentTerminalAccessView = file_get_contents(resource_path('views/livewire/department-terminal-access.blade.php'));

    expect($userAccessClass)
        ->toContain('public function clearFilters(): void')
        ->toContain("\$this->roleFilter = 'all';");

    expect($userAccessView)
        ->toContain('Clear Filters')
        ->toContain('wire:click="clearFilters"')
        ->toContain('>Updated<');

    expect($departmentTerminalAccessClass)
        ->toContain("'delegateCapLabel' => \$this->delegateCapLabel()")
        ->toContain("'isDepartmentDelegateCapReached' => \$this->isDepartmentDelegateCapReached()")
        ->toContain('private function delegateCapLabel(): string')
        ->toContain('private function isDepartmentDelegateCapReached(): bool')
        ->toContain('private function resolveScopedDepartmentId(): ?int');

    expect($departmentTerminalAccessView)
        ->toContain('{{ $delegateCapLabel }}')
        ->toContain('@if ($canViewAllDepartments)')
        ->toContain("{{ \$canViewAllDepartments ? 'md:col-span-4' : 'md:col-span-3' }}");
});
