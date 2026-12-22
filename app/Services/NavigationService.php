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
                $this->item('Devotion', 'admin.queues.devotion-notebooks', 'book-open', 'devotion.notebooks.review', ['admin.devotion-notebooks']),
                $this->item('Community Service', 'community-service', 'hand-raised', 'scholarship.scholars.view'),
            ]),
            $this->group('Scholarship Workflow', [
                $this->item('Updating', 'admin.queues.updating-approvals', 'arrow-path', ['scholarship.applications.review', 'scholarship.applications.approve'], ['admin.scholarship-periods']),
                $this->item('Renewal', 'admin.queues.renewal-approvals', 'document-check', ['renewal.requests.review', 'renewal.requests.approve'], ['admin.renewal-windows', 'admin.renewal-requests', 'admin.queues.grade-slips', 'admin.grade-slips', 'scholarship.vouchers']),
                $this->item('Vouchers', 'scholarship.vouchers', 'ticket', 'renewal.requests.review'),
                $this->item('Scan & Redeem Vouchers', 'scholarship.vouchers.scan', 'qr-code', 'vouchers.manage'),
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
            $this->item('Dashboard', 'dashboard', 'home', null, ['dashboard', 'dashboard.admin', 'student.dashboard', 'employee.dashboard']),
        ]);

        if ($user?->hasRole('department_head')) {
            return [
                $overview,
                $this->group('Department Operations', [
                    $this->item('Attendance Terminals', 'attendance-terminals', 'qr-code', ['attendance_terminal.manage', 'attendance.terminal.use', 'scholarship.attendance.scan'], ['attendance-terminal', 'scholarship.attendance.terminal', 'scholarship.attendance.station']),
                    $this->item('Attendance Logs', 'attendance-logs', 'clipboard-document-list', ['attendance.logs.view.department', 'attendance.logs.view.all', 'attendance.reports.view']),
                    $this->item('Gratis Duty', 'duty-schedules', 'calendar-days', ['duty.schedules.manage.department', 'renewal.window.manage'], ['duty-assignments', 'admin.queues.advance-duty', 'admin.gratis-hours']),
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
                    $this->item('Caregroup', 'admin.queues.caregroup-attendance', 'user-group', 'caregroup.attendance.verify'),
                    $this->item('Devotion', 'admin.queues.devotion-notebooks', 'book-open', 'devotion.notebooks.review'),
                    $this->item('Scholarship Attendance Terminal', 'scholarship.attendance.terminal', 'qr-code', 'scholarship.attendance.scan'),
                ]),
            ];
        }

        if ($user?->hasRole('pastor')) {
            return [
                $overview,
                $this->group('Fellowship Work', [
                    $this->item('Fellowship', 'admin.queues.fellowship-attendance', 'heart', ['requirements.verify.pastoral', 'fellowship.schedules.manage']),
                    $this->item('Fellowship Schedules', 'admin.fellowship-schedules', 'calendar-days', 'fellowship.schedules.manage'),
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
