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
        $menu = $this->allMenuItems();

        return collect($menu)
            ->map(function (array $group) use ($user): array {
                $group['items'] = collect($group['items'])
                    ->filter(fn (array $item): bool => $this->isItemVisible($user, $item))
                    ->values()
                    ->all();

                return $group;
            })
            ->filter(fn (array $group): bool => ! empty($group['items']))
            ->values()
            ->all();
    }

    /**
     * Define ALL menu items organized by groups.
     *
     * Each group:
     *   - heading: string   (translation key for the group header)
     *   - items: array of item hashes
     *
     * Each item:
     *   - label:  string          (translation key)
     *   - title:  string|null     (optional full label for the item tooltip)
     *   - route:  string          (named route – must exist in routes/web.php)
     *   - routes: string[]|null   (optional extra route names that should mark this item as "current")
     *   - icon:   string          (Flux UI icon name)
     *   - can:    string|string[]|null  (permission(s) – OR logic within array)
     *   - roles:  string|string[]|null  (role(s) – user must have at least one)
     *
     * @return array<int, array{heading: string, items: array}>
     */
    private function allMenuItems(): array
    {
        return [
            // ──────────────────────────────────────────────
            // 1. Main — always visible to authenticated users
            // ──────────────────────────────────────────────
            [
                'heading' => 'Main',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'route' => 'dashboard',
                        'routes' => ['dashboard', 'dashboard.admin', 'scholarship.dashboard', 'student.dashboard', 'employee.dashboard'],
                        'icon' => 'home',
                        'can' => null,
                        'roles' => null,
                        'scholarship_workspace' => true,
                    ],
                ],
            ],

            // ──────────────────────────────────────────────
            // Scholarship Workspace
            // ──────────────────────────────────────────────
            [
                'heading' => 'Scholarship Workspace',
                'items' => [
                    [
                        'label' => 'Scholars',
                        'route' => 'scholarship.scholars',
                        'icon' => 'users',
                        'can' => 'scholarship.scholars.view',
                        'roles' => ['scholarship_head', 'scholarship_assistant'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Renewal Requests',
                        'route' => 'admin.renewal-requests',
                        'icon' => 'document-check',
                        'can' => 'renewal.requests.review',
                        'roles' => ['scholarship_head', 'scholarship_assistant'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Renewal Window',
                        'route' => 'admin.renewal-windows',
                        'icon' => 'arrow-path-rounded-square',
                        'can' => 'renewal.window.manage',
                        'roles' => ['scholarship_head', 'scholarship_assistant'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Document Review',
                        'route' => 'admin.queues.grade-slips',
                        'routes' => ['admin.queues.grade-slips', 'admin.queues.devotion-notebooks'],
                        'icon' => 'document-magnifying-glass',
                        'can' => 'scholarship.documents.review',
                        'roles' => ['scholarship_head', 'scholarship_assistant'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Gratis Management',
                        'route' => 'admin.gratis-hours',
                        'icon' => 'clock',
                        'can' => 'gratis.hours.manage',
                        'roles' => ['scholarship_head', 'scholarship_assistant'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Fellowship Records',
                        'route' => 'admin.queues.fellowship-attendance',
                        'icon' => 'user-group',
                        'can' => 'fellowship.attendance.manage',
                        'roles' => ['scholarship_head', 'scholarship_assistant'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Fellowship Schedules',
                        'route' => 'admin.fellowship-schedules',
                        'icon' => 'calendar',
                        'can' => 'fellowship.schedules.manage',
                        'roles' => ['scholarship_head', 'scholarship_assistant'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Caregroup Records',
                        'route' => 'admin.caregroup-attendance',
                        'icon' => 'heart',
                        'can' => 'caregroup.attendance.verify',
                        'roles' => ['scholarship_head', 'scholarship_assistant'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Scanner Assignments',
                        'route' => 'scholarship.scanners',
                        'icon' => 'device-phone-mobile',
                        'can' => 'scholarship.scanners.manage',
                        'roles' => ['scholarship_head'],
                        'scholarship_workspace' => true,
                    ],
                ],
            ],

            // ──────────────────────────────────────────────
            // 2. Student Portal
            // ──────────────────────────────────────────────
            [
                'heading' => 'Student Portal',
                'items' => [
                    [
                        'label' => 'My Attendance',
                        'route' => 'student.attendance',
                        'icon' => 'clipboard-document-list',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    [
                        'label' => 'My QR Code',
                        'route' => 'profile.qr-code',
                        'icon' => 'qr-code',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    [
                        'label' => 'Fellowship Schedules',
                        'route' => 'student.fellowships',
                        'routes' => ['student.fellowships'],
                        'icon' => 'calendar',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    [
                        'label' => 'Gratis Hours',
                        'route' => 'student.gratis-hours',
                        'routes' => ['student.gratis-hours'],
                        'icon' => 'clock',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    [
                        'label' => 'Caregroup Attendance',
                        'route' => 'student.caregroup',
                        'routes' => ['student.caregroup'],
                        'icon' => 'heart',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    [
                        'label' => 'Devotion Notebook',
                        'route' => 'student.devotion-notebook',
                        'routes' => ['student.devotion-notebook'],
                        'icon' => 'book-open',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    [
                        'label' => 'Grade Slip',
                        'route' => 'student.grade-slip',
                        'routes' => ['student.grade-slip'],
                        'icon' => 'academic-cap',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    [
                        'label' => 'Renewal',
                        'route' => 'student.renewal',
                        'routes' => ['student.renewal'],
                        'icon' => 'arrow-path',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                ],
            ],

            // ──────────────────────────────────────────────
            // 3. System Settings
            // ──────────────────────────────────────────────
            [
                'heading' => 'System Settings',
                'items' => [
                    [
                        'label' => 'Academic Year & Semester',
                        'route' => 'academic-year-semester',
                        'icon' => 'calendar-days',
                        'can' => 'academic_terms.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'System Settings',
                        'route' => 'system-settings',
                        'icon' => 'wrench-screwdriver',
                        'can' => 'system_settings.manage',
                        'roles' => null,
                    ],
                ],
            ],

            // ──────────────────────────────────────────────
            // 4. Administration
            // ──────────────────────────────────────────────
            [
                'heading' => 'Administration',
                'items' => [
                    [
                        'label' => 'Departments',
                        'route' => 'departments',
                        'icon' => 'building-office-2',
                        'can' => 'departments.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Teams',
                        'route' => 'teams',
                        'icon' => 'user-group',
                        'can' => 'teams.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Administrators',
                        'route' => 'administrators',
                        'icon' => 'shield-check',
                        'can' => 'users.admins.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'User Access',
                        'route' => 'user-access',
                        'icon' => 'key',
                        'can' => 'user_access.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Roles',
                        'route' => 'roles',
                        'icon' => 'user-group',
                        'can' => 'roles.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Permissions',
                        'route' => 'permissions',
                        'icon' => 'lock-closed',
                        'can' => 'permissions.manage',
                        'roles' => null,
                    ],
                ],
            ],

            // ──────────────────────────────────────────────
            // 5. User Management
            // ──────────────────────────────────────────────
            [
                'heading' => 'User Management',
                'items' => [
                    [
                        'label' => 'Students',
                        'route' => 'students',
                        'icon' => 'academic-cap',
                        'can' => 'users.students.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Employees',
                        'route' => 'employees',
                        'icon' => 'briefcase',
                        'can' => 'users.employees.manage',
                        'roles' => null,
                    ],
                ],
            ],

            // ──────────────────────────────────────────────
            // 6. Scholarship Compliance
            // ──────────────────────────────────────────────
            [
                'heading' => 'Scholarship Compliance',
                'items' => [
                    [
                        'label' => 'Cell Group Leaders',
                        'route' => 'cell-group-leaders',
                        'icon' => 'users',
                        'can' => 'users.cell_group_leaders.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Pastors',
                        'route' => 'pastors',
                        'icon' => 'user',
                        'can' => 'users.pastors.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Fellowship Schedules',
                        'route' => 'admin.fellowship-schedules',
                        'icon' => 'calendar',
                        'can' => 'fellowship.schedules.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Gratis Management',
                        'title' => 'Gratis Hours Management',
                        'route' => 'admin.gratis-hours',
                        'icon' => 'clock',
                        'can' => 'gratis.hours.manage',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Devotion Records',
                        'title' => 'Devotion Notebook Records',
                        'route' => 'admin.devotion-notebooks',
                        'icon' => 'book-open',
                        'can' => 'devotion.notebooks.review',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Grade Slip Records',
                        'title' => 'Grade Slip Records',
                        'route' => 'admin.grade-slips',
                        'icon' => 'academic-cap',
                        'can' => 'grade.slips.verify',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Caregroup Records',
                        'title' => 'Caregroup Attendance Records',
                        'route' => 'admin.caregroup-attendance',
                        'icon' => 'heart',
                        'can' => 'caregroup.attendance.verify',
                        'roles' => null,
                    ],
                ],
            ],

            // ──────────────────────────────────────────────
            // 7. Review Queues
            // ──────────────────────────────────────────────
            [
                'heading' => 'Review Queues',
                'items' => [
                    [
                        'label' => 'Fellowship Verify',
                        'title' => 'Fellowship Attendance Verification',
                        'route' => 'admin.queues.fellowship-attendance',
                        'icon' => 'clipboard-document-check',
                        'can' => ['requirements.verify.group', 'fellowship.attendance.manage'],
                        'roles' => null,
                    ],
                    [
                        'label' => 'Caregroup Verify',
                        'title' => 'Caregroup Attendance Verification',
                        'route' => 'admin.queues.caregroup-attendance',
                        'icon' => 'heart',
                        'can' => 'caregroup.attendance.verify',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Devotion Queue',
                        'title' => 'Devotion Notebook Approval Queue',
                        'route' => 'admin.queues.devotion-notebooks',
                        'icon' => 'book-open',
                        'can' => 'devotion.notebooks.review',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Grade Slip Queue',
                        'title' => 'Grade Slip Verification Queue',
                        'route' => 'admin.queues.grade-slips',
                        'icon' => 'academic-cap',
                        'can' => 'grade.slips.verify',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Advance Duty Queue',
                        'title' => 'Advance Duty Approval Queue',
                        'route' => 'admin.queues.advance-duty',
                        'icon' => 'arrow-trending-up',
                        'can' => 'duty.advance.approve',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Beadle Credit Queue',
                        'title' => 'Beadle Credit Approval Queue',
                        'route' => 'admin.queues.beadle-credits',
                        'icon' => 'credit-card',
                        'can' => 'beadle.credits.approve',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Renewal Queue',
                        'title' => 'Renewal Approval Queue',
                        'route' => 'admin.queues.renewal-approvals',
                        'icon' => 'document-check',
                        'can' => ['renewal.requests.review', 'renewal.requests.approve'],
                        'roles' => null,
                    ],
                ],
            ],

            // ──────────────────────────────────────────────
            // 8. Attendance
            // ──────────────────────────────────────────────
            [
                'heading' => 'Attendance',
                'items' => [
                    [
                        'label' => 'Department Terminal Access',
                        'route' => 'department-terminal-access',
                        'icon' => 'computer-desktop',
                        'can' => 'attendance.terminal.assign.department',
                        'roles' => null,
                    ],
                    [
                        'label' => 'Attendance Terminal',
                        'route' => 'attendance-terminal',
                        'icon' => 'device-phone-mobile',
                        'can' => ['attendance_terminal.manage', 'attendance.terminal.use'],
                        'roles' => null,
                    ],
                    [
                        'label' => 'Attendance Logs',
                        'route' => 'attendance-logs',
                        'icon' => 'clipboard-document-list',
                        'can' => [
                            'attendance_logs.manage',
                            'attendance.logs.view.all',
                            'attendance.logs.view.department',
                        ],
                        'roles' => null,
                    ],
                    // TODO: Attendance Reports — route('attendance.reports') not yet defined
                    // ['label' => 'Attendance Reports', 'route' => 'attendance.reports', 'icon' => 'chart-bar', 'can' => 'attendance.reports.view'],
                ],
            ],

            // ──────────────────────────────────────────────
            // 9. Renewals
            // ──────────────────────────────────────────────
            [
                'heading' => 'Renewals',
                'items' => [
                    ['label' => 'Renewal Management', 'route' => 'admin.renewal-windows', 'icon' => 'arrow-path-rounded-square', 'can' => 'renewal.window.manage'],
                    ['label' => 'Renewal Records', 'title' => 'Renewal Request Records', 'route' => 'admin.renewal-requests', 'icon' => 'document-check', 'can' => ['renewal.requests.review', 'renewal.requests.approve']],
                ],
            ],

            // ──────────────────────────────────────────────
            // 10. Employee Tools
            // ──────────────────────────────────────────────
            [
                'heading' => 'Employee Tools',
                'items' => [
                    [
                        'label' => 'Attendance',
                        'route' => 'employee.attendance',
                        'routes' => ['employee.attendance'],
                        'icon' => 'clock',
                        'can' => 'portal.employee.access',
                        'roles' => ['employee'],
                    ],
                    [
                        'label' => 'My QR',
                        'route' => 'profile.qr-code',
                        'icon' => 'qr-code',
                        'can' => 'portal.employee.access',
                        'roles' => ['employee'],
                    ],
                ],
            ],

            // TODO: Audit Logs — route('audit-logs') not yet defined
            // ['label' => 'Audit Logs', 'route' => 'audit-logs', 'icon' => 'document-text', 'can' => 'audit.logs.view'],
        ];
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

        if (
            $user->hasAnyRole(['scholarship_head', 'scholarship_assistant'])
            && ($item['scholarship_workspace'] ?? false)
            && ! ($item['label'] === 'Dashboard' || ($item['label'] === 'Scanner Assignments' && $user->hasRole('scholarship_head')))
        ) {
            return false;
        }

        // ── Roles check (AND with permissions below) ──
        if (! empty($item['roles'])) {
            $roles = is_array($item['roles']) ? $item['roles'] : [$item['roles']];

            if (! $user->hasRole($roles)) {
                return false;
            }
        }

        // ── Permissions check (OR logic within array) ──
        if (! empty($item['can'])) {
            $permissions = is_array($item['can']) ? $item['can'] : [$item['can']];

            $hasAny = collect($permissions)->contains(fn (string $p): bool => $user->can($p));

            if (! $hasAny) {
                return false;
            }
        }

        return true;
    }
}
