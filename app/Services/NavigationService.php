<?php

namespace App\Services;

use App\Models\User;

class NavigationService
{
    /**
     * Get the full menu tree filtered by the given user's permissions and roles.
     *
     * @return array<int, array{heading: string, items: array}>
     */
    public function menuFor(?User $user): array
    {
        $menu = match (true) {
            $user?->isSuperAdmin() => $this->superAdminMenuItems(),
            $user?->hasRole('admin') => $this->adminMenuItems($user),
            default => $this->roleMenuItems($user),
        };

        return collect($menu)
            ->map(function (array $group) use ($user): array {
                $group['items'] = collect($group['items'])
                    ->map(fn (array $item): ?array => $this->filterItem($user, $item))
                    ->filter()
                    ->values()
                    ->all();

                return $group;
            })
            ->filter(fn (array $group): bool => ! empty($group['items']))
            ->values()
            ->all();
    }

    /**
     * Get up to 5 role-aware bottom tab items for the mobile app shell,
     * derived strictly from menuFor() so permissions stay single-source.
     *
     * @return list<array{label: string, route: ?string, routes: list<string>, icon: string, is_sheet?: bool}>
     */
    public function bottomTabsFor(?User $user): array
    {
        $menu = $this->menuFor($user);
        $leaves = $this->flattenMenuItems($menu);

        if ($leaves === []) {
            return [];
        }

        $byRoute = collect($leaves)->keyBy('route');

        $pick = function (array $specs) use ($byRoute): array {
            $tabs = [];

            foreach ($specs as $spec) {
                $match = $byRoute->get($spec['route']);

                if ($match === null) {
                    continue;
                }

                $tabs[] = [
                    'label' => $spec['label'],
                    'route' => $match['route'],
                    'routes' => array_values(array_unique([
                        ...($match['routes'] ?? [$match['route']]),
                        ...($spec['extra_routes'] ?? []),
                    ])),
                    'icon' => $spec['icon'] ?? $match['icon'],
                ];
            }

            return $tabs;
        };

        $moreTab = [
            'label' => 'More',
            'route' => null,
            'routes' => [],
            'icon' => 'bars-3',
            'is_sheet' => true,
        ];

        if ($user?->isSuperAdmin() || $user?->hasRole('admin')) {
            $homeRoute = $byRoute->has('dashboard.admin')
                ? 'dashboard.admin'
                : ($byRoute->has('scholarship.dashboard') ? 'scholarship.dashboard' : 'dashboard');

            $tabs = $pick([
                ['route' => $homeRoute, 'label' => 'Home', 'icon' => 'home', 'extra_routes' => ['dashboard', 'dashboard.admin', 'scholarship.dashboard']],
                ['route' => 'admin.queues.updating-approvals', 'label' => 'Queues', 'icon' => 'queue-list', 'extra_routes' => [
                    'admin.queues.updating-approvals',
                    'admin.queues.renewal-approvals',
                    'admin.queues.devotion-notebooks',
                    'admin.queues.advance-duty',
                    'admin.queues.fellowship-attendance',
                    'admin.queues.caregroup-attendance',
                    'admin.queues.grade-slips',
                ]],
                ['route' => 'scholarship.scholars', 'label' => 'Scholars', 'icon' => 'users'],
                ['route' => 'attendance-logs', 'label' => 'Logs', 'icon' => 'qr-code', 'extra_routes' => [
                    'attendance-terminals',
                    'attendance-terminal',
                    'scholarship.attendance.terminal',
                    'scholarship.attendance.station',
                ]],
            ]);

            if (count($leaves) > count($tabs)) {
                $tabs[] = $moreTab;
            }

            return array_slice($tabs, 0, 5);
        }

        if ($user?->hasRole('department_head')) {
            return $pick([
                ['route' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'extra_routes' => ['department_head.dashboard']],
                ['route' => 'attendance-terminal', 'label' => 'Scan', 'icon' => 'qr-code', 'extra_routes' => ['scholarship.attendance.station']],
                ['route' => 'duty-schedules', 'label' => 'Duty', 'icon' => 'calendar-days', 'extra_routes' => ['duty-assignments', 'admin.queues.advance-duty', 'admin.gratis-hours']],
                ['route' => 'attendance-logs', 'label' => 'Logs', 'icon' => 'clipboard-document-list'],
                ['route' => 'admin.reports', 'label' => 'Reports', 'icon' => 'chart-bar'],
            ]);
        }

        if ($user?->hasRole('student')) {
            $tabs = $pick([
                ['route' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'extra_routes' => ['student.dashboard']],
                ['route' => 'student.compliance', 'label' => 'Compliance', 'icon' => 'clipboard-document-check'],
                ['route' => 'student.applications', 'label' => 'Apply', 'icon' => 'document-check'],
                ['route' => 'student.attendance-qr', 'label' => 'QR', 'icon' => 'qr-code'],
                ['route' => 'student.vouchers', 'label' => 'Vouchers', 'icon' => 'ticket'],
            ]);

            return $tabs;
        }

        if ($user?->hasRole('cell_group_leader')) {
            return $pick([
                ['route' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'extra_routes' => ['cell_leader.dashboard']],
                ['route' => 'admin.queues.caregroup-attendance', 'label' => 'Caregroup', 'icon' => 'heart', 'extra_routes' => ['admin.fellowship-caregroup']],
                ['route' => 'admin.queues.devotion-notebooks', 'label' => 'Devotion', 'icon' => 'book-open'],
                ['route' => 'scholarship.attendance.terminal', 'label' => 'Scanner', 'icon' => 'qr-code'],
            ]);
        }

        if ($user?->hasRole('pastor')) {
            return $pick([
                ['route' => 'dashboard', 'label' => 'Home', 'icon' => 'home', 'extra_routes' => ['pastor.dashboard']],
                ['route' => 'pastor.fellowship', 'label' => 'Fellowship', 'icon' => 'heart'],
                ['route' => 'pastor.cell-leaders', 'label' => 'Leaders', 'icon' => 'user-group'],
                ['route' => 'pastor.schedules', 'label' => 'Schedules', 'icon' => 'calendar-days'],
                ['route' => 'scholarship.attendance.terminal', 'label' => 'Scanner', 'icon' => 'qr-code'],
            ]);
        }

        $shortLabels = [
            'Dashboard' => 'Home',
            'Scan Terminal' => 'Scan',
            'Duty Logs' => 'Logs',
            'Attendance Logs' => 'Logs',
            'Attendance Terminals' => 'Terminals',
            'Scholarship Attendance Terminal' => 'Scanner',
            'Gratis Duty' => 'Duty',
            'Reports & Exports' => 'Reports',
            'My QR' => 'QR',
        ];

        $needsMore = count($leaves) > 5;
        $limit = $needsMore ? 4 : 5;
        $tabs = [];

        foreach (array_slice($leaves, 0, $limit) as $item) {
            $tabs[] = [
                'label' => $shortLabels[$item['label']] ?? $item['label'],
                'route' => $item['route'],
                'routes' => $item['routes'] ?? [$item['route']],
                'icon' => $item['icon'],
            ];
        }

        if ($needsMore) {
            $tabs[] = $moreTab;
        }

        return $tabs;
    }

    /**
     * @param  array<int, array{heading: string, items: array}>  $menu
     * @return list<array<string, mixed>>
     */
    private function flattenMenuItems(array $menu): array
    {
        $leaves = [];

        $walk = function (array $items) use (&$walk, &$leaves): void {
            foreach ($items as $item) {
                if (! empty($item['children'])) {
                    $walk($item['children']);

                    continue;
                }

                if (! empty($item['route'])) {
                    $leaves[] = $item;
                }
            }
        };

        foreach ($menu as $group) {
            $walk($group['items'] ?? []);
        }

        return $leaves;
    }

    /**
     * @return array<int, array{heading: string, items: array<int, array<string, mixed>>}>
     */
    private function adminMenuItems(User $user): array
    {
        $menu = $this->superAdminMenuItems();

        $dashboardRoute = $user->hasEffectivePermission('scholarship.dashboard.access')
            ? 'scholarship.dashboard'
            : 'dashboard.admin';

        foreach ($menu as &$group) {
            if ($group['heading'] === 'Overview') {
                $group['items'] = [
                    $this->item(
                        'Dashboard',
                        $dashboardRoute,
                        'home',
                        ['scholarship.dashboard.access', 'admin.panel.access'],
                        ['dashboard', 'dashboard.admin', 'scholarship.dashboard'],
                    ),
                ];
            }
        }
        unset($group);

        return $menu;
    }

    /**
     * @return array<int, array{heading: string, items: array<int, array<string, mixed>>}>
     */
    private function superAdminMenuItems(): array
    {
        return [
            $this->group('Overview', [
                $this->item('Dashboard', 'dashboard.admin', 'home', 'admin.panel.access', ['dashboard']),
            ]),
            $this->group('People & Access', [
                $this->item('Scholars', 'scholarship.scholars', 'users', 'scholarship.scholars.view', ['students']),
                $this->item('Teams', 'teams', 'user-group', 'teams.manage'),
                $this->item('Staff & Employees', 'user-management', 'users', ['users.admins.manage', 'users.employees.manage', 'user_access.manage'], ['administrators', 'employees', 'user-access']),
                $this->item('Roles & Permissions', 'roles-permissions', 'shield-check', ['roles.manage', 'permissions.manage'], ['roles', 'permissions']),
            ]),
            $this->group('Attendance & Duty', [
                $this->item('Attendance Terminals', 'attendance-terminals', 'qr-code', ['attendance_terminal.manage', 'attendance.terminal.use', 'scholarship.attendance.scan'], ['attendance-terminal', 'scholarship.attendance.terminal', 'scholarship.attendance.station']),
                $this->item('Attendance Logs', 'attendance-logs', 'clipboard-document-list', ['attendance.logs.view.all', 'attendance.reports.view', 'attendance_logs.manage', 'attendance.logs.view.department']),
                $this->item('Gratis Duty', 'duty-schedules', 'calendar-days', ['renewal.window.manage', 'duty.schedules.manage.department'], ['duty-assignments', 'admin.queues.advance-duty', 'admin.gratis-hours']),
            ]),
            $this->group('Fellowship & Compliance', [
                $this->item('Fellowship', 'admin.fellowship-caregroup', 'heart', 'fellowship.structure.manage', ['admin.fellowship-schedules', 'admin.queues.fellowship-attendance', 'admin.caregroup-attendance', 'admin.queues.caregroup-attendance', 'admin.scholarship-attendance-sessions', 'scholarship.scanners']),
                $this->item('Cell Leader Requests', 'admin.queues.cell-leader-requests', 'user-plus', 'users.cell_group_leaders.manage'),
                $this->item('Devotion', 'admin.queues.devotion-notebooks', 'book-open', 'devotion.notebooks.review', ['admin.devotion-notebooks']),
                $this->item('Community Service', 'community-service', 'hand-raised', 'scholarship.scholars.view'),
            ]),
            $this->group('Scholarship Workflow', [
                $this->item('Updating', 'admin.queues.updating-approvals', 'arrow-path', ['scholarship.applications.review', 'scholarship.applications.approve'], ['admin.scholarship-periods']),
                $this->item('Renewal', 'admin.queues.renewal-approvals', 'document-check', ['renewal.requests.review', 'renewal.requests.approve'], ['admin.renewal-windows', 'admin.renewal-requests', 'admin.queues.grade-slips', 'admin.grade-slips']),
                $this->item('Vouchers', 'scholarship.vouchers', 'ticket', 'renewal.requests.review'),
            ]),
            $this->group('System Setup & Audit', [
                $this->item('Departments', 'departments', 'building-office-2', 'departments.manage', ['department-terminal-access']),
                $this->item('Academic Year & Semester', 'academic-year-semester', 'academic-cap', 'academic_terms.manage'),
                $this->item('Reports & Exports', 'admin.reports', 'chart-bar', ['attendance.reports.view', 'scholarship.scholars.view']),
                $this->item('Activity Logs', 'admin.activity-logs', 'clipboard-document-list', 'audit.logs.view', [], ['superadmin']),
            ]),
        ];
    }

    /**
     * Flat, role-specific menus for non-admin users.
     *
     * @return array<int, array{heading: string, items: array<int, array<string, mixed>>}>
     */
    private function roleMenuItems(?User $user): array
    {
        $overview = $this->group('Overview', [
            $this->item('Dashboard', 'dashboard', 'home', null, ['dashboard', 'dashboard.admin', 'department_head.dashboard', 'cell_leader.dashboard', 'pastor.dashboard', 'student.dashboard', 'employee.dashboard']),
        ]);

        if ($user?->hasRole('department_head')) {
            return [
                $overview,
                $this->group('Department Operations', [
                    $this->item('Scan Terminal', 'attendance-terminal', 'qr-code', ['attendance_terminal.manage', 'attendance.terminal.use'], ['attendance-terminal', 'scholarship.attendance.station']),
                    $this->item('Gratis Duty', 'duty-schedules', 'calendar-days', ['duty.schedules.manage.department', 'renewal.window.manage'], ['duty-assignments', 'admin.queues.advance-duty', 'admin.gratis-hours']),
                    $this->item('Duty Logs', 'attendance-logs', 'clipboard-document-list', ['attendance.logs.view.department', 'attendance.logs.view.all', 'attendance.reports.view']),
                    $this->item('Reports & Exports', 'admin.reports', 'chart-bar', ['attendance.reports.view', 'scholarship.scholars.view', 'attendance.logs.view.department']),
                ]),
            ];
        }

        if ($user?->hasRole('student')) {
            return [
                $overview,
                $this->group('Scholarship Portal', [
                    $this->item('My Compliance', 'student.compliance', 'clipboard-document-check', 'portal.student.access', ['student.gratis-hours', 'student.fellowships', 'student.caregroup', 'student.devotion-notebook', 'student.grade-slip'], ['student']),
                    $this->item('Applications', 'student.applications', 'document-check', 'portal.student.access', ['student.updating', 'student.renewal'], ['student']),
                    $this->item('Attendance & QR', 'student.attendance-qr', 'qr-code', 'portal.student.access', ['student.qr-code', 'student.attendance'], ['student']),
                    $this->item('My Vouchers', 'student.vouchers', 'ticket', 'portal.student.access', [], ['student']),
                ]),
            ];
        }

        if ($user?->hasRole('employee')) {
            return [
                $overview,
                $this->group('Employee Work', [
                    $this->item('Attendance', 'employee.attendance', 'clock', 'portal.employee.access', [], ['employee']),
                    $this->item('Gratis Duty', 'duty-schedules', 'calendar-days', 'portal.employee.access', ['scholarship.attendance.terminal'], ['employee'], 'Gratis Duty Schedules'),
                    $this->item('Scholarship Attendance Terminal', 'scholarship.attendance.terminal', 'qr-code', 'scholarship.attendance.scan'),
                    $this->item('My QR', 'profile.qr-code', 'qr-code', 'portal.employee.access', [], ['employee']),
                ]),
            ];
        }

        if ($user?->hasRole('cell_group_leader')) {
            return [
                $overview,
                $this->group('Caregroup Work', [
                    $this->item('Caregroup', 'admin.queues.caregroup-attendance', 'user-group', 'caregroup.attendance.verify', ['admin.fellowship-caregroup']),
                    $this->item('Devotion', 'admin.queues.devotion-notebooks', 'book-open', 'devotion.notebooks.review'),
                    $this->item('Scholarship Attendance Terminal', 'scholarship.attendance.terminal', 'qr-code', 'scholarship.attendance.scan'),
                ]),
            ];
        }

        if ($user?->hasRole('pastor')) {
            return [
                $overview,
                $this->group('Fellowship Work', [
                    $this->item('Fellowship', 'pastor.fellowship', 'heart', ['requirements.verify.pastoral']),
                    $this->item('My Cell Leaders', 'pastor.cell-leaders', 'user-group', 'cell_leader_requests.submit'),
                    $this->item('Fellowship Schedules', 'pastor.schedules', 'calendar-days', 'fellowship.schedules.manage'),
                    $this->item('Scanner Assignments', 'scholarship.scanners', 'qr-code', 'scholarship.scanners.manage'),
                    $this->item('Scholarship Attendance Terminal', 'scholarship.attendance.terminal', 'qr-code', 'scholarship.attendance.scan'),
                ]),
            ];
        }

        return [$overview];
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array{heading: string, items: array<int, array<string, mixed>>}
     */
    private function group(string $heading, array $items): array
    {
        return [
            'heading' => $heading,
            'items' => array_values(array_filter($items)),
        ];
    }

    /**
     * @param  array<int, string>|string|null  $permissions
     * @param  array<int, string>  $routes
     * @param  array<int, string>|string|null  $roles
     * @return array<string, mixed>
     */
    private function item(
        string $label,
        string $route,
        string $icon,
        array|string|null $permissions = null,
        array $routes = [],
        array|string|null $roles = null,
        ?string $title = null,
    ): array {
        return [
            'label' => $label,
            'title' => $title ?? $label,
            'route' => $route,
            'routes' => array_values(array_unique([$route, ...$routes])),
            'icon' => $icon,
            'can' => $permissions,
            'roles' => $roles,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    private function filterItem(?User $user, array $item): ?array
    {
        if (array_key_exists('children', $item)) {
            $item['children'] = collect($item['children'])
                ->map(fn (array $child): ?array => $this->filterItem($user, $child))
                ->filter()
                ->values()
                ->all();

            if ($item['children'] === []) {
                return null;
            }

            $item['routes'] = collect($item['children'])
                ->flatMap(fn (array $child): array => [
                    $child['route'] ?? null,
                    ...($child['routes'] ?? []),
                ])
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        return $this->isItemVisible($user, $item) ? $item : null;
    }

    /**
     * Determine whether a menu item is visible to the given user.
     *
     * Rules:
     *   - If the item requires roles (string|array), the user must have at least one (AND with can).
     *   - If the item requires permissions (string|array), the user must have at least one (OR within array, AND with roles).
     *   - An item with neither roles nor can is visible to all authenticated users.
     */
    private function isItemVisible(?User $user, array $item): bool
    {
        if ($user === null) {
            return false;
        }

        if (! empty($item['roles'])) {
            $roles = is_array($item['roles']) ? $item['roles'] : [$item['roles']];

            if (! $user->hasRole($roles)) {
                return false;
            }
        }

        if (! empty($item['can'])) {
            $permissions = is_array($item['can']) ? $item['can'] : [$item['can']];

            $hasAny = collect($permissions)->contains(fn (string $p): bool => $user->hasEffectivePermission($p));

            if (! $hasAny) {
                return false;
            }
        }

        return true;
    }
}
