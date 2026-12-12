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
            default => $this->flatMenuItems($user),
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
     * Keep role-specific operators on short, flat task lists. An unpositioned
     * admin retains its existing management menu.
     *
     * @return array<int, array{heading: string, items: array<int, array<string, mixed>>}>
     */
    private function flatMenuItems(?User $user): array
    {
        if ($user?->hasRole('admin') && $user->scholarship_position === null) {
            return $this->flatManagementMenuItems();
        }

        $items = collect($this->legacyMenuItems())
            ->flatMap(fn (array $group): array => $group['items'])
            ->values();

        $pick = function (string $route, ?string $label = null) use ($items): ?array {
            $candidates = $items->where('route', $route);

            if ($label !== null) {
                $candidates = $candidates->where('label', $label);
            }

            return $candidates->first(fn (array $item): bool => ! ($item['scholarship_workspace'] ?? false))
                ?? $candidates->first();
        };

        $rename = static function (?array $item, string $label, array $routes = []): ?array {
            if ($item === null) {
                return null;
            }

            $item['label'] = $label;
            $item['title'] = $label;
            $item['routes'] = array_values(array_unique([
                $item['route'] ?? null,
                ...($item['routes'] ?? []),
                ...$routes,
            ]));

            return $item;
        };

        $group = static fn (string $heading, array $groupItems): array => [
            'heading' => $heading,
            'items' => array_values(array_filter($groupItems)),
        ];

        $dashboard = $pick('dashboard');

        $voucher = [
            'label' => 'Vouchers',
            'title' => 'Scholarship Vouchers',
            'route' => 'scholarship.vouchers',
            'routes' => ['scholarship.vouchers', 'admin.queues.renewal-approvals'],
            'icon' => 'ticket',
            'can' => ['renewal.requests.review', 'renewal.requests.approve'],
            'roles' => null,
        ];

        return [
            $group('Overview', [$dashboard]),
            ...$this->flatRoleMenu($user, $pick, $rename, $group, $voucher),
        ];
    }

    /**
     * @param  callable(string, ?string): ?array  $pick
     * @param  callable(?array, string, array): ?array  $rename
     * @param  callable(string, array): array  $group
     * @param  array<string, mixed>  $voucher
     * @return array<int, array{heading: string, items: array<int, array<string, mixed>>}>
     */
    private function flatRoleMenu(
        ?User $user,
        callable $pick,
        callable $rename,
        callable $group,
        array $voucher,
    ): array {
        if ($user?->isScholarshipOperator()) {
            $operational = static function (?array $item): ?array {
                if ($item === null) {
                    return null;
                }

                $item['roles'] = null;

                return $item;
            };

            $attendance = $operational($rename($pick('attendance-terminal'), 'Attendance', [
                'scholarship.attendance.station',
                'scholarship.attendance.terminal',
                'admin.scholarship-attendance-sessions',
                'attendance-logs',
            ]));

            if ($attendance !== null) {
                $attendance['route'] = 'scholarship.attendance.station';
            }

            return [
                $group('Scholarship Operations', [
                    $operational($rename($pick('scholarship.scholars'), 'Scholars', ['students'])),
                    $attendance,
                ]),
            ];
        }

        if ($user?->hasRole('student')) {
            return [
                $group('Scholarship Portal', [
                    $rename($pick('student.attendance'), 'Attendance'),
                    [
                        'label' => 'My QR Code',
                        'title' => 'My QR Code',
                        'route' => 'student.qr-code',
                        'routes' => ['student.qr-code'],
                        'icon' => 'qr-code',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    $rename($pick('student.fellowships'), 'Fellowships'),
                    $rename($pick('student.gratis-hours'), 'Gratis Hours'),
                    $rename($pick('student.caregroup'), 'Caregroup'),
                    $rename($pick('student.devotion-notebook'), 'Devotion'),
                    $rename($pick('student.grade-slip'), 'Grades'),
                    [
                        'label' => 'My Vouchers',
                        'route' => 'student.vouchers',
                        'routes' => ['student.vouchers'],
                        'icon' => 'ticket',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    [
                        'label' => 'Updating',
                        'title' => 'Updating',
                        'route' => 'student.updating',
                        'routes' => ['student.updating'],
                        'icon' => 'arrow-path',
                        'can' => 'portal.student.access',
                        'roles' => ['student'],
                    ],
                    $rename($pick('student.renewal'), 'Renewal'),
                ]),
            ];
        }

        if ($user?->hasRole('employee')) {
            return [
                $group('Employee Work', [
                    $rename($pick('employee.attendance'), 'Attendance'),
                    [
                        'label' => 'Gratis Duty',
                        'title' => 'Gratis Duty Schedules',
                        'route' => 'duty-schedules',
                        'routes' => ['duty-schedules', 'scholarship.attendance.terminal'],
                        'icon' => 'calendar-days',
                        'can' => 'portal.employee.access',
                        'roles' => ['employee'],
                    ],
                    $rename($pick('scholarship.attendance.terminal'), 'Scholarship Attendance Terminal'),
                    $rename($pick('profile.qr-code', 'My QR'), 'My QR'),
                ]),
            ];
        }

        if ($user?->hasRole('cell_group_leader')) {
            return [
                $group('Caregroup Work', [
                    $rename($pick('admin.queues.caregroup-attendance'), 'Caregroup'),
                    $rename($pick('admin.queues.devotion-notebooks'), 'Devotion'),
                    $rename($pick('scholarship.attendance.terminal'), 'Scholarship Attendance Terminal'),
                ]),
            ];
        }

        if ($user?->hasRole('pastor')) {
            $schedule = $rename($pick('admin.fellowship-schedules'), 'Fellowship Schedules');
            $scannerAssignments = $rename($pick('scholarship.scanners'), 'Scanner Assignments');

            if ($schedule !== null) {
                $schedule['roles'] = null;
            }

            if ($scannerAssignments !== null) {
                $scannerAssignments['roles'] = null;
            }

            return [
                $group('Fellowship Work', [
                    $rename($pick('admin.queues.fellowship-attendance'), 'Fellowship'),
                    $schedule,
                    $scannerAssignments,
                    $rename($pick('scholarship.attendance.terminal'), 'Scholarship Attendance Terminal'),
                ]),
            ];
        }

        return [];
    }

    /**
     * Keep the unpositioned admin role's current one-click module list.
     *
     * @return array<int, array{heading: string, items: array<int, array<string, mixed>>}>
     */
    private function flatManagementMenuItems(): array
    {
        $groups = collect($this->allMenuItems())->keyBy('heading');

        $flatten = function (array $items) use (&$flatten): array {
            return collect($items)
                ->flatMap(fn (array $item): array => isset($item['children'])
                    ? $flatten($item['children'])
                    : [$item])
                ->values()
                ->all();
        };

        return $groups
            ->reject(fn (array $group): bool => in_array($group['heading'], ['My Scholarship', 'Employee Work'], true))
            ->map(function (array $group) use ($flatten): array {
                $group['items'] = collect($flatten($group['items']))
                    ->reject(fn (array $item): bool => ($item['route'] ?? null) === 'admin.queues.advance-duty')
                    ->map(function (array $item): array {
                        if (($item['route'] ?? null) === 'admin.fellowship-caregroup') {
                            $item['label'] = 'Fellowship';
                            $item['title'] = 'Fellowship Structure';
                        }

                        return $item;
                    })
                    ->values()
                    ->all();

                return $group;
            })
            ->values()
            ->all();
    }

    /** @return array<int, array{heading: string, items: array<int, array<string, mixed>>}> */
    private function adminMenuItems(User $user): array
    {
        $menu = $this->superAdminMenuItems();

        $dashboardRoute = $user->hasEffectivePermission('scholarship.dashboard.access')
            ? 'scholarship.dashboard'
            : 'dashboard.admin';

        foreach ($menu as &$group) {
            if ($group['heading'] === 'Overview') {
                $group['items'] = [
                    [
                        'label' => 'Dashboard',
                        'title' => 'Dashboard',
                        'route' => $dashboardRoute,
                        'routes' => ['dashboard', 'dashboard.admin', 'scholarship.dashboard'],
                        'icon' => 'home',
                        'can' => ['scholarship.dashboard.access', 'admin.panel.access'],
                        'roles' => null,
                    ],
                ];
            }
        }
        unset($group);

        return $menu;
    }

    /** @return array<int, array{heading: string, items: array<int, array<string, mixed>>}> */
    private function superAdminMenuItems(): array
    {
        $item = static fn (string $label, string $route, string $icon, array|string|null $permissions, array $routes = []): array => [
            'label' => $label,
            'title' => $label,
            'route' => $route,
            'routes' => array_values(array_unique([$route, ...$routes])),
            'icon' => $icon,
            'can' => $permissions,
            'roles' => null,
        ];
        $group = static fn (string $heading, array $items): array => ['heading' => $heading, 'items' => $items];

        return [
            $group('Overview', [
                $item('Dashboard', 'dashboard.admin', 'home', 'admin.panel.access', ['dashboard']),
            ]),
            $group('Scholarship Operations', [
                $item('Scholars', 'scholarship.scholars', 'users', 'scholarship.scholars.view', ['students']),
                $item('Teams', 'teams', 'user-group', 'teams.manage'),
                $item('Departments', 'departments', 'building-office-2', 'departments.manage', ['department-terminal-access']),
                $item('Gratis Duty', 'duty-schedules', 'calendar-days', ['renewal.window.manage', 'duty.schedules.manage.department'], ['duty-assignments', 'admin.queues.advance-duty', 'admin.gratis-hours']),
                $item('Fellowship', 'admin.fellowship-caregroup', 'heart', 'fellowship.structure.manage', ['admin.fellowship-schedules', 'admin.queues.fellowship-attendance', 'admin.caregroup-attendance', 'admin.queues.caregroup-attendance', 'admin.scholarship-attendance-sessions', 'scholarship.scanners']),
                $item('Attendance Terminals', 'attendance-terminals', 'qr-code', ['attendance_terminal.manage', 'attendance.terminal.use', 'scholarship.attendance.scan'], ['attendance-terminal', 'scholarship.attendance.terminal', 'scholarship.attendance.station']),
                $item('Attendance Logs', 'attendance-logs', 'clipboard-document-list', ['attendance.logs.view.all', 'attendance.reports.view', 'attendance_logs.manage', 'attendance.logs.view.department']),
                $item('Devotion', 'admin.queues.devotion-notebooks', 'book-open', 'devotion.notebooks.review', ['admin.devotion-notebooks']),
                $item('Community Service', 'community-service', 'hand-raised', 'scholarship.scholars.view'),
                $item('Updating', 'admin.queues.updating-approvals', 'arrow-path', ['scholarship.applications.review', 'scholarship.applications.approve'], ['admin.scholarship-periods']),
                $item('Renewal', 'admin.queues.renewal-approvals', 'document-check', ['renewal.requests.review', 'renewal.requests.approve'], ['admin.renewal-windows', 'admin.renewal-requests', 'admin.queues.grade-slips', 'admin.grade-slips', 'scholarship.vouchers']),
                $item('Vouchers', 'scholarship.vouchers', 'ticket', 'renewal.requests.review'),
            ]),
            $group('System Management', [
                $item('Academic Year & Semester', 'academic-year-semester', 'academic-cap', 'academic_terms.manage'),
                $item('User Management', 'user-management', 'users', ['users.admins.manage', 'users.employees.manage', 'user_access.manage'], ['administrators', 'employees', 'user-access']),
                $item('Roles & Permissions', 'roles-permissions', 'shield-check', ['roles.manage', 'permissions.manage'], ['roles', 'permissions']),
            ]),
        ];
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
        $legacyGroups = collect($this->legacyMenuItems());
        $items = $legacyGroups->flatMap(fn (array $group): array => $group['items'])->values();

        $pick = function (string $route, ?string $label = null) use ($items): array {
            $candidates = $items->where('route', $route);

            if ($label !== null) {
                $candidates = $candidates->where('label', $label);
            }

            return $candidates->first(fn (array $item): bool => ! ($item['scholarship_workspace'] ?? false))
                ?? $candidates->first();
        };

        $adminPick = function (string $route, ?string $label = null) use ($pick): array {
            $item = $pick($route, $label);

            if ($item !== []) {
                $item['roles'] = null;
            }

            return $item;
        };

        $group = static fn (string $heading, array $groupItems): array => [
            'heading' => $heading,
            'items' => array_values(array_filter($groupItems)),
        ];

        $branch = static function (string $label, string $icon, array $children): array {
            $children = array_values(array_filter($children));
            $routes = collect($children)
                ->flatMap(fn (array $child): array => [
                    $child['route'] ?? null,
                    ...($child['routes'] ?? []),
                ])
                ->filter()
                ->unique()
                ->values()
                ->all();

            return [
                'label' => $label,
                'title' => $label,
                'route' => null,
                'routes' => $routes,
                'icon' => $icon,
                'can' => null,
                'roles' => null,
                'children' => $children,
            ];
        };

        $module = static function (
            array $item,
            string $label,
            array $routes,
            array|string|null $permissions = null,
        ): array {
            if ($item === []) {
                return [];
            }

            $item['label'] = $label;
            $item['title'] = $label;
            $item['routes'] = collect([
                $item['route'] ?? null,
                ...($item['routes'] ?? []),
                ...$routes,
            ])->filter()->unique()->values()->all();
            $item['roles'] = null;

            if ($permissions !== null) {
                $item['can'] = $permissions;
            }

            unset($item['children']);

            return $item;
        };

        $dutySchedules = $pick('duty-schedules');
        $dutySchedules['can'] = ['renewal.window.manage', 'portal.employee.access', 'duty.schedules.manage.department'];
        $dutySchedules['roles'] = null;

        $studentUpdating = [
            'label' => 'Updating',
            'route' => 'student.updating',
            'icon' => 'arrow-path',
            'can' => 'portal.student.access',
            'roles' => ['student'],
        ];

        $scholars = $pick('students');
        $scholars['label'] = 'Scholars';
        $scholars['title'] = 'Scholars';

        $fellowshipStructure = $adminPick('admin.fellowship-caregroup');
        $fellowshipModule = $module(
            $fellowshipStructure,
            'Fellowship',
            [
                'admin.fellowship-schedules',
                'admin.queues.fellowship-attendance',
                'admin.scholarship-attendance-sessions',
                'scholarship.scanners',
                'admin.caregroup-attendance',
                'admin.queues.caregroup-attendance',
            ],
            [
                'fellowship.structure.manage',
                'fellowship.schedules.manage',
                'requirements.verify.group',
                'requirements.verify.pastoral',
                'fellowship.attendance.manage',
                'caregroup.attendance.verify',
            ],
        );
        $attendanceModule = $module(
            $pick('attendance-logs'),
            'Attendance',
            [
                'admin.gratis-hours',
                'attendance-terminal',
                'scholarship.attendance.terminal',
                'admin.scholarship-attendance-sessions',
                'scholarship.scanners',
                'attendance-logs',
            ],
            [
                'gratis.hours.manage',
                'gratis.hours.verify',
                'attendance_terminal.manage',
                'attendance.logs.view.all',
                'attendance.logs.view.department',
                'attendance_logs.manage',
                'scholarship.attendance.sessions.manage',
                'scholarship.scanners.manage',
            ],
        );
        $devotionModule = $module(
            $pick('admin.devotion-notebooks'),
            'Devotion',
            ['admin.queues.devotion-notebooks'],
            'devotion.notebooks.review',
        );
        $gradeSlipModule = $module(
            $pick('admin.grade-slips'),
            'Grade Slips',
            ['admin.queues.grade-slips'],
            'grade.slips.verify',
        );
        $updatingModule = $module(
            $adminPick('admin.scholarship-periods'),
            'Updating',
            ['admin.queues.updating-approvals'],
            [
                'renewal.window.manage',
                'scholarship.applications.review',
                'scholarship.applications.approve',
            ],
        );
        $renewalModule = $module(
            $pick('admin.renewal-requests'),
            'Renewal',
            [
                'admin.renewal-windows',
                'admin.queues.renewal-approvals',
                'scholarship.vouchers',
            ],
            [
                'renewal.window.view',
                'renewal.window.manage',
                'renewal.requests.review',
                'renewal.requests.approve',
                'vouchers.manage',
            ],
        );

        $attendanceTerminal = $module(
            $pick('attendance-terminal'),
            'Attendance Terminal',
            ['scholarship.attendance.station'],
            ['attendance_terminal.manage', 'attendance.terminal.use'],
        );

        $scholarshipTerminal = $module(
            $pick('scholarship.attendance.terminal'),
            'Scholarship Attendance Terminal',
            [],
            ['scholarship.attendance.scan'],
        );

        return [
            $group('Overview', [$pick('dashboard')]),
            $group('Scholar Management', [
                $scholars,
            ]),
            $group('Department & Duty Management', [
                $pick('departments'),
                $pick('department-terminal-access'),
                $dutySchedules,
            ]),
            $group('Attendance', [
                $fellowshipModule,
                $attendanceTerminal,
                $scholarshipTerminal,
                $attendanceModule,
            ]),
            $group('Requirements', [
                $devotionModule,
                $gradeSlipModule,
            ]),
            $group('Scholarship Lifecycle', [
                $updatingModule,
                $renewalModule,
            ]),
            $group('Configuration', [
                $pick('academic-year-semester'),
                $pick('teams'),
            ]),
            $group('People & Access', [
                $pick('administrators'),
                $pick('employees'),
                $pick('user-access'),
                $pick('roles-permissions'),
            ]),
            $group('My Scholarship', [
                $branch('My Progress', 'chart-bar', [
                    $pick('student.attendance'),
                    $pick('profile.qr-code', 'My QR Code'),
                    $pick('student.fellowships'),
                    $pick('student.gratis-hours'),
                    $pick('student.caregroup'),
                    $pick('student.devotion-notebook'),
                    $pick('student.grade-slip'),
                    $studentUpdating,
                    $pick('student.renewal'),
                ]),
            ]),
            $group('Employee Work', [
                $branch('My Department', 'building-office-2', [
                    $pick('employee.attendance'),
                    $pick('duty-schedules'),
                    $pick('scholarship.attendance.terminal'),
                    $pick('profile.qr-code', 'My QR'),
                ]),
            ]),
        ];
    }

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

    private function legacyMenuItems(): array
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
                        'roles' => ['superadmin', 'scholarship_head', 'scholarship_assistant'],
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
                        'label' => 'Vouchers',
                        'title' => 'Scholarship Vouchers',
                        'route' => 'scholarship.vouchers',
                        'icon' => 'ticket',
                        'can' => ['renewal.requests.review', 'renewal.requests.approve'],
                        'roles' => ['superadmin', 'scholarship_head', 'scholarship_assistant'],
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
                        'roles' => ['superadmin', 'scholarship_head'],
                        'scholarship_workspace' => true,
                    ],
                    [
                        'label' => 'Attendance Sessions',
                        'route' => 'admin.scholarship-attendance-sessions',
                        'icon' => 'calendar-days',
                        'can' => 'scholarship.attendance.sessions.manage',
                        'roles' => ['superadmin', 'scholarship_head', 'scholarship_assistant'],
                    ],
                    [
                        'label' => 'Scholarship Periods',
                        'route' => 'admin.scholarship-periods',
                        'icon' => 'calendar-days',
                        'can' => 'renewal.window.manage',
                        'roles' => ['superadmin', 'scholarship_head', 'scholarship_assistant'],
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
                    [
                        'label' => 'My Vouchers',
                        'route' => 'student.vouchers',
                        'routes' => ['student.vouchers'],
                        'icon' => 'ticket',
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
                        'label' => 'Roles & Permissions',
                        'title' => 'Roles and Permissions',
                        'route' => 'roles-permissions',
                        'routes' => ['roles', 'permissions'],
                        'icon' => 'shield-check',
                        'can' => ['roles.manage', 'permissions.manage'],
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
                        'label' => 'Fellowship',
                        'route' => 'admin.fellowship-caregroup',
                        'icon' => 'user-group',
                        'can' => 'fellowship.structure.manage',
                        'roles' => null,
                    ],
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
                        'can' => ['requirements.verify.group', 'requirements.verify.pastoral', 'fellowship.attendance.manage'],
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
                        'label' => 'Renewal Queue',
                        'title' => 'Renewal Approval Queue',
                        'route' => 'admin.queues.renewal-approvals',
                        'icon' => 'document-check',
                        'can' => ['renewal.requests.review', 'renewal.requests.approve'],
                        'roles' => null,
                    ],
                    [
                        'label' => 'Updating Queue',
                        'title' => 'Updating Approval Queue',
                        'route' => 'admin.queues.updating-approvals',
                        'icon' => 'clipboard-document-check',
                        'can' => ['scholarship.applications.review', 'scholarship.applications.approve'],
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
                        'label' => 'Scholarship Attendance Terminal',
                        'route' => 'scholarship.attendance.terminal',
                        'icon' => 'device-phone-mobile',
                        'can' => 'scholarship.attendance.scan',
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
                    [
                        'label' => 'Duty Schedules',
                        'route' => 'duty-schedules',
                        'icon' => 'calendar-days',
                        'can' => ['renewal.window.manage', 'duty.schedules.manage.department'],
                        'roles' => null,
                    ],
                    [
                        'label' => 'Student Duty Assignments',
                        'route' => 'duty-assignments',
                        'icon' => 'clipboard-document-check',
                        'can' => ['renewal.window.manage', 'duty.schedules.manage.department'],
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
                    [
                        'label' => 'Duty Schedules',
                        'route' => 'duty-schedules',
                        'icon' => 'calendar-days',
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

            $hasAny = collect($permissions)->contains(fn (string $p): bool => $user->hasEffectivePermission($p));

            if (! $hasAny) {
                return false;
            }
        }

        return true;
    }
}
