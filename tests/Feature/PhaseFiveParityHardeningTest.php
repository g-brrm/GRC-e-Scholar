<?php

it('hardens phase five superadmin-only academic term controls', function () {
    $managedUsersClass = file_get_contents(app_path('Livewire/UserManagement/ManagedRoleUsers.php'));
    $managedUsersView = file_get_contents(resource_path('views/livewire/user-management/managed-role-users-list.blade.php'));
    $attendanceLogsClass = file_get_contents(app_path('Livewire/AttendanceLogs.php'));
    $attendanceLogsView = file_get_contents(resource_path('views/livewire/attendance-logs.blade.php'));

    expect($managedUsersClass)
        ->toContain('if (! $this->canViewAcademicTermFilter()) {')
        ->toContain("\$this->termScope = 'current';")
        ->toContain("'canViewAcademicTermFilter' => \$this->canViewAcademicTermFilter()")
        ->toContain('private function canViewAcademicTermFilter(): bool');

    expect($managedUsersView)
        ->toContain('@if ($canViewAcademicTermFilter)')
        ->toContain('wire:model.live="termScope"');

    expect($attendanceLogsClass)
        ->toContain('if (! $this->canViewAcademicTermFilter()) {')
        ->toContain("\$this->termScope = 'active';")
        ->toContain("'canViewAcademicTermFilter' => \$this->canViewAcademicTermFilter()")
        ->toContain('private function canViewAcademicTermFilter(): bool');

    expect($attendanceLogsView)
        ->toContain('@if ($canViewAcademicTermFilter)')
        ->toContain('wire:model.live="termScope"');
});
