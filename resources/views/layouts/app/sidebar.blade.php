<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    @php
        $user = auth()->user();
        $isStudentPortalUser = ($user?->hasRole('student') ?? false) && ($user?->can('portal.student.access') ?? false);
        $isEmployeePortalUser = ($user?->hasRole('employee') ?? false) && ($user?->can('portal.employee.access') ?? false);
        $dashboardRoute = $isStudentPortalUser
            ? route('student.dashboard')
            : ($isEmployeePortalUser ? route('employee.dashboard') : route('dashboard'));
        $isDashboardCurrent = $isStudentPortalUser
            ? request()->routeIs('student.dashboard')
            : ($isEmployeePortalUser ? request()->routeIs('employee.dashboard') : request()->routeIs('dashboard', 'dashboard.admin'));

        $canManageAcademicTerms = $user?->can('academic_terms.manage') ?? false;
        $canManageDepartments = $user?->can('departments.manage') ?? false;
        $canManageAdministrators = $user?->can('users.admins.manage') ?? false;
        $canManageUserAccess = $user?->can('user_access.manage') ?? false;
        $canManageRoles = $user?->can('roles.manage') ?? false;
        $canManagePermissions = $user?->can('permissions.manage') ?? false;
        $canManageStudents = $user?->can('users.students.manage') ?? false;
        $canManageEmployees = $user?->can('users.employees.manage') ?? false;
        $canManageDepartmentTerminalAccess = $user?->can('attendance.terminal.assign.department') ?? false;
        $canManageAttendanceTerminal = $user?->can('attendance_terminal.manage') ?? false;
        $canManageAttendanceLogs = ($user?->can('attendance_logs.manage') ?? false)
            || ($user?->can('attendance.logs.view.all') ?? false)
            || ($user?->can('attendance.logs.view.department') ?? false);

        $showAdministrationGroup = $canManageDepartments
            || $canManageAdministrators
            || $canManageUserAccess
            || $canManageRoles
            || $canManagePermissions;

        $showUserManagementGroup = $canManageStudents || $canManageEmployees;

        $showAttendanceGroup = $canManageDepartmentTerminalAccess
            || $canManageAttendanceTerminal
            || $canManageAttendanceLogs;
    @endphp
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible class="flux-no-scrollbar z-60 border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header class="min-h-12 in-data-flux-sidebar-collapsed-desktop:justify-center">
                <a
                    href="#"
                    x-data
                    @click.prevent="
                        const sidebar = $el.closest('[data-flux-sidebar]');
                        const collapse = sidebar?.querySelector('[data-flux-sidebar-collapse]');
                        const collapseButton = collapse?.querySelector('button') ?? collapse;
                        collapseButton?.click();
                    "
                    class="mx-auto flex h-10 w-[170px] items-center justify-center overflow-hidden in-data-flux-sidebar-collapsed-desktop:w-10"
                    title="Toggle sidebar"
                >
                    <img
                        src="{{ asset('logo/attendance_logo.png') }}"
                        alt="Attendance Logo"
                        class="h-full w-full object-contain object-center not-in-data-flux-sidebar-collapsed-desktop:block in-data-flux-sidebar-collapsed-desktop:hidden"
                    />
                    <img
                        src="{{ asset('logo/grc-logo-only.ico') }}"
                        alt="GRC Logo"
                        class="mx-auto size-8 object-contain object-center in-data-flux-sidebar-collapsed-desktop:object-right not-in-data-flux-sidebar-collapsed-desktop:hidden in-data-flux-sidebar-collapsed-desktop:block"
                    />
                </a>
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <div class="mx-2 border-b border-zinc-200 dark:border-zinc-700"></div>

            <flux:sidebar.nav class="mt-1">
                <div class="not-in-data-flux-sidebar-collapsed-desktop:block in-data-flux-sidebar-collapsed-desktop:hidden">
                    <flux:sidebar.group :heading="__('Main')" class="grid">
                        <flux:sidebar.item
                            icon="home"
                            :href="$dashboardRoute"
                            :current="$isDashboardCurrent"
                            wire:navigate
                        >
                            Dashboard
                        </flux:sidebar.item>
                    </flux:sidebar.group>

                    @if ($isStudentPortalUser)
                        <flux:sidebar.group :heading="__('Student')" class="grid">
                            <flux:sidebar.item icon="clipboard-document-list" :href="route('student.attendance')" :current="request()->routeIs('student.attendance')" wire:navigate>My Attendance</flux:sidebar.item>
                            <flux:sidebar.item icon="qr-code" :href="route('profile.qr-code')">My QR Code</flux:sidebar.item>
                        </flux:sidebar.group>
                    @endif

                    @if ($isEmployeePortalUser)
                        <flux:sidebar.group :heading="__('Employee')" class="grid">
                            <flux:sidebar.item icon="clipboard-document-list" :href="route('employee.attendance')" :current="request()->routeIs('employee.attendance')" wire:navigate>My Attendance</flux:sidebar.item>
                            <flux:sidebar.item icon="qr-code" :href="route('profile.qr-code')">My QR Code</flux:sidebar.item>
                        </flux:sidebar.group>
                    @endif

                    @if ($canManageAcademicTerms)
                        <flux:sidebar.group :heading="__('System Settings')" class="grid">
                            <flux:sidebar.item icon="calendar-days" :href="route('academic-year-semester')" :current="request()->routeIs('academic-year-semester')" wire:navigate>Academic Year & Semester</flux:sidebar.item>
                        </flux:sidebar.group>
                    @endif

                    @if ($showAdministrationGroup)
                        <flux:sidebar.group :heading="__('Administration')" class="grid">
                            @if ($canManageDepartments)
                                <flux:sidebar.item icon="building-office-2" :href="route('departments')" :current="request()->routeIs('departments')" wire:navigate>Departments</flux:sidebar.item>
                            @endif
                            @if ($canManageAdministrators)
                                <flux:sidebar.item icon="shield-check" :href="route('administrators')" :current="request()->routeIs('administrators')" wire:navigate>Administrators</flux:sidebar.item>
                            @endif
                            @if ($canManageUserAccess)
                                <flux:sidebar.item icon="key" :href="route('user-access')" :current="request()->routeIs('user-access')" wire:navigate>User Access</flux:sidebar.item>
                            @endif
                            @if ($canManageRoles)
                                <flux:sidebar.item icon="user-group" :href="route('roles')" :current="request()->routeIs('roles')" wire:navigate>Roles</flux:sidebar.item>
                            @endif
                            @if ($canManagePermissions)
                                <flux:sidebar.item icon="lock-closed" :href="route('permissions')" :current="request()->routeIs('permissions')" wire:navigate>Permissions</flux:sidebar.item>
                            @endif
                        </flux:sidebar.group>
                    @endif

                    @if ($showUserManagementGroup)
                        <flux:sidebar.group :heading="__('User Management')" class="grid">
                            @if ($canManageStudents)
                                <flux:sidebar.item icon="academic-cap" :href="route('students')" :current="request()->routeIs('students')" wire:navigate>Students</flux:sidebar.item>
                            @endif
                            @if ($canManageEmployees)
                                <flux:sidebar.item icon="briefcase" :href="route('employees')" :current="request()->routeIs('employees')" wire:navigate>Employees</flux:sidebar.item>
                            @endif
                        </flux:sidebar.group>
                    @endif

                    @if ($showAttendanceGroup)
                        <flux:sidebar.group :heading="__('Attendance')" class="grid">
                            @if ($canManageDepartmentTerminalAccess)
                                <flux:sidebar.item icon="computer-desktop" :href="route('department-terminal-access')" :current="request()->routeIs('department-terminal-access')" wire:navigate>Department Terminal Access</flux:sidebar.item>
                            @endif
                            @if ($canManageAttendanceTerminal)
                                <flux:sidebar.item icon="device-phone-mobile" :href="route('attendance-terminal')" :current="request()->routeIs('attendance-terminal')" wire:navigate>Attendance Terminal</flux:sidebar.item>
                            @endif
                            @if ($canManageAttendanceLogs)
                                <flux:sidebar.item icon="clipboard-document-list" :href="route('attendance-logs')" :current="request()->routeIs('attendance-logs')" wire:navigate>Attendance Logs</flux:sidebar.item>
                            @endif
                        </flux:sidebar.group>
                    @endif
                </div>

                <div class="not-in-data-flux-sidebar-collapsed-desktop:hidden in-data-flux-sidebar-collapsed-desktop:flex in-data-flux-sidebar-collapsed-desktop:flex-col in-data-flux-sidebar-collapsed-desktop:items-center in-data-flux-sidebar-collapsed-desktop:gap-1">
                    <flux:sidebar.item
                        icon="home"
                        :href="$dashboardRoute"
                        :current="$isDashboardCurrent"
                        wire:navigate
                    >
                        Dashboard
                    </flux:sidebar.item>
                    @if ($isStudentPortalUser)
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('student.attendance')" :current="request()->routeIs('student.attendance')" wire:navigate>My Attendance</flux:sidebar.item>
                        <flux:sidebar.item icon="qr-code" :href="route('profile.qr-code')">My QR Code</flux:sidebar.item>
                    @endif
                    @if ($isEmployeePortalUser)
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('employee.attendance')" :current="request()->routeIs('employee.attendance')" wire:navigate>My Attendance</flux:sidebar.item>
                        <flux:sidebar.item icon="qr-code" :href="route('profile.qr-code')">My QR Code</flux:sidebar.item>
                    @endif
                    @if ($canManageAcademicTerms)
                        <flux:sidebar.item icon="calendar-days" :href="route('academic-year-semester')" :current="request()->routeIs('academic-year-semester')" wire:navigate>Academic Year & Semester</flux:sidebar.item>
                    @endif
                    @if ($canManageDepartments)
                        <flux:sidebar.item icon="building-office-2" :href="route('departments')" :current="request()->routeIs('departments')" wire:navigate>Departments</flux:sidebar.item>
                    @endif
                    @if ($canManageAdministrators)
                        <flux:sidebar.item icon="shield-check" :href="route('administrators')" :current="request()->routeIs('administrators')" wire:navigate>Administrators</flux:sidebar.item>
                    @endif
                    @if ($canManageUserAccess)
                        <flux:sidebar.item icon="key" :href="route('user-access')" :current="request()->routeIs('user-access')" wire:navigate>User Access</flux:sidebar.item>
                    @endif
                    @if ($canManageRoles)
                        <flux:sidebar.item icon="user-group" :href="route('roles')" :current="request()->routeIs('roles')" wire:navigate>Roles</flux:sidebar.item>
                    @endif
                    @if ($canManagePermissions)
                        <flux:sidebar.item icon="lock-closed" :href="route('permissions')" :current="request()->routeIs('permissions')" wire:navigate>Permissions</flux:sidebar.item>
                    @endif
                    @if ($canManageStudents)
                        <flux:sidebar.item icon="academic-cap" :href="route('students')" :current="request()->routeIs('students')" wire:navigate>Students</flux:sidebar.item>
                    @endif
                    @if ($canManageEmployees)
                        <flux:sidebar.item icon="briefcase" :href="route('employees')" :current="request()->routeIs('employees')" wire:navigate>Employees</flux:sidebar.item>
                    @endif
                    @if ($canManageDepartmentTerminalAccess)
                        <flux:sidebar.item icon="computer-desktop" :href="route('department-terminal-access')" :current="request()->routeIs('department-terminal-access')" wire:navigate>Department Terminal Access</flux:sidebar.item>
                    @endif
                    @if ($canManageAttendanceTerminal)
                        <flux:sidebar.item icon="device-phone-mobile" :href="route('attendance-terminal')" :current="request()->routeIs('attendance-terminal')" wire:navigate>Attendance Terminal</flux:sidebar.item>
                    @endif
                    @if ($canManageAttendanceLogs)
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('attendance-logs')" :current="request()->routeIs('attendance-logs')" wire:navigate>Attendance Logs</flux:sidebar.item>
                    @endif
                </div>
            </flux:sidebar.nav>

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <flux:header class="z-50 lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            <flux:spacer />
            <flux:dropdown position="top" align="end">
                <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />
                <flux:menu>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>Settings</flux:menu.item>
                    <flux:menu.separator />
                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full cursor-pointer" data-test="logout-button">Log out</flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <x-theme-toggle />

        @fluxScripts
    </body>
</html>
