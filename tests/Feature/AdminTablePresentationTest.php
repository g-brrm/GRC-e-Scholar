<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;

test('attendance empty state uses the shared table presentation', function (): void {
    $html = Blade::render(
        '<x-attendance-empty-state icon="calendar-days" title="No pending records." description="Everything has been reviewed." />',
    );

    expect($html)
        ->toContain('data-attendance-empty-state')
        ->toContain('No pending records.')
        ->toContain('Everything has been reviewed.')
        ->toContain('size-12');
});

test('attendance pagination matches the queueing table controls', function (): void {
    $paginator = new LengthAwarePaginator(
        new Collection(range(1, 15)),
        1088,
        15,
        1,
        ['path' => '/admin/test', 'pageName' => 'page'],
    );

    $html = Blade::render(
        '<x-attendance-pagination :paginator="$paginator" />',
        ['paginator' => $paginator],
    );

    expect($html)
        ->toContain('data-attendance-pagination')
        ->toContain('Showing 1 to 15 of 1088 results')
        ->toContain('Page 1 of 73')
        ->toContain('aria-label="Previous page"')
        ->toContain('aria-label="Go to page 1"')
        ->toContain('aria-label="Go to page 2"')
        ->toContain('aria-label="Go to page 3"')
        ->toContain('aria-label="Go to page 73"')
        ->toContain('&hellip;')
        ->not->toContain('aria-label="Go to page 36"')
        ->toContain('wire:click="nextPage(\'page\')"')
        ->toContain('border-red-500 bg-red-500 text-white');
});

test('admin action dropdowns use the queueing Flux presentation contract', function (): void {
    $css = file_get_contents(resource_path('css/queueing-reference.css'));

    expect($css)
        ->toContain('.light .neu-btn-outline')
        ->toContain('.dark .neu-btn-outline')
        ->toContain('background: rgba(255, 255, 255, 0.05) !important;');

    $views = [
        'academic-year-semester.blade.php',
        'administrators.blade.php',
        'department-terminal-access.blade.php',
        'departments.blade.php',
        'fellowship-schedules.blade.php',
        'permissions.blade.php',
        'renewal-windows.blade.php',
        'roles.blade.php',
        'teams.blade.php',
        'user-access.blade.php',
        'user-management/managed-role-users-list.blade.php',
    ];

    foreach ($views as $view) {
        $html = file_get_contents(resource_path("views/livewire/{$view}"));

        expect($html)
            ->toContain('<flux:dropdown position="bottom">')
            ->toContain('icon="ellipsis-horizontal" class="neu-btn-outline"')
            ->toContain('<flux:menu>')
            ->not->toContain('table-action-dropdown');
    }
});

test('filter dropdown components render native select controls', function (): void {
    foreach (['filter-dropdown.blade.php', 'form-dropdown.blade.php'] as $component) {
        $html = file_get_contents(resource_path("views/components/{$component}"));

        expect($html)
            ->toContain('<select')
            ->toContain('grc-filter-select')
            ->not->toContain('grc-filter-menu')
            ->not->toContain('x-data');
    }
});

test('admin action controls do not add a scholarship-specific CSS implementation', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->not->toContain('table-action-dropdown')
        ->not->toContain('table-action-trigger');
});

test('shared tables and modals keep the queueing presentation contract', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));
    $students = file_get_contents(resource_path('views/livewire/user-management/managed-role-users-list.blade.php'));

    expect($css)
        ->toContain('.admin-table-panel [data-flux-cell] > [data-flux-dropdown]')
        ->toContain('display: inline-flex !important;')
        ->toContain('backdrop-filter: blur(8px) !important;')
        ->toContain('max-width: 36rem !important;')
        ->toContain('border-radius: 12px !important;')
        ->toContain("th[data-col='academic-term-added']")
        ->toContain('width: 220px;')
        ->toContain('[data-flux-button]');

    expect($students)
        ->toContain('<flux:table.column data-col="academic-term-added">Academic Term Added</flux:table.column>')
        ->toContain('<flux:table.cell data-col="academic-term-added">');
});

test('tables keep the desktop table contract on phones', function (): void {
    $css = file_get_contents(resource_path('css/queueing-reference.css'));
    $javascript = file_get_contents(resource_path('js/app.js'));
    $attendanceLogs = file_get_contents(resource_path('views/livewire/attendance-logs.blade.php'));
    $attendanceTerminal = file_get_contents(resource_path('views/livewire/attendance-terminal.blade.php'));
    $studentGratisHours = file_get_contents(resource_path('views/livewire/student-gratis-hours.blade.php'));
    $portalAttendance = file_get_contents(resource_path('views/portal/partials/attendance-log-table.blade.php'));
    $updatingQueue = file_get_contents(resource_path('views/livewire/review-queues/updating-approval-queue.blade.php'));

    expect($css)
        ->toContain('.admin-table-panel > .overflow-x-auto')
        ->toContain('[data-responsive-table="scroll"]')
        ->not->toContain('[data-responsive-table="cards"]')
        ->not->toContain('attr(data-column-label)');

    expect($javascript)
        ->toContain('hydrateResponsiveTableLabels')
        ->toContain('data-column-label')
        ->toContain("document.addEventListener('livewire:navigated'");

    expect($attendanceLogs)
        ->toContain('data-responsive-table="scroll"');

    expect($attendanceTerminal)
        ->toContain('data-responsive-table="scroll"');

    expect($studentGratisHours)
        ->toContain('data-responsive-table="scroll"')
        ->not->toContain('data-responsive-table="cards"');

    expect($portalAttendance)
        ->toContain('data-responsive-table="scroll"')
        ->not->toContain('data-responsive-table="cards"');

    expect($updatingQueue)
        ->toContain('data-responsive-table="scroll"');
});

test('all table families expose the reference surface contract', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('/* Reference table surface contract */')
        ->toContain('--reference-table-header')
        ->toContain('[data-bulk-action-surface]')
        ->toContain('[data-table-scroll-y]')
        ->toContain(':focus-visible');

    foreach ([
        'livewire/teams.blade.php',
        'livewire/attendance-review-table.blade.php',
        'portal/partials/attendance-log-table.blade.php',
        'pages/super-admin/academic-year-semester.blade.php',
        'pages/super-admin/placeholder.blade.php',
    ] as $view) {
        expect(file_get_contents(resource_path("views/{$view}")))
            ->toContain('data-responsive-table="scroll"');
    }
});

test('selection-enabled table toolbars render inside the shared table panel', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('data-table-selection-toolbar')
        ->toContain('.reference-table-toolbar');

    foreach ([
        'livewire/roles.blade.php',
        'livewire/permissions.blade.php',
        'livewire/departments.blade.php',
        'livewire/administrators.blade.php',
        'livewire/attendance-logs.blade.php',
        'livewire/user-management/managed-role-users-list.blade.php',
    ] as $view) {
        $html = file_get_contents(resource_path("views/{$view}"));

        expect($html)
            ->toContain('data-table-selection-toolbar')
            ->toContain('data-responsive-table="scroll"')
            ->toContain('role="region"')
            ->toMatch('/admin-table-panel[\s\S]*data-table-selection-toolbar/');
    }
});

test('shared bulk action menus use the scholars presentation by default', function (): void {
    $component = file_get_contents(resource_path('views/components/bulk-action-menu.blade.php'));

    expect($component)
        ->toContain("'bare' => true");
});

test('admin tables use the shared full-width desktop contract and scroll container', function (): void {
    $css = file_get_contents(resource_path('css/queueing-reference.css'));

    expect($css)
        ->toContain('.admin-table-panel :is([data-flux-table], table)')
        ->toContain('width: 100% !important;')
        ->toContain('min-width: 100% !important;')
        ->toContain('@media (max-width: 639px)');

    foreach ([
        'livewire/employee-attendance.blade.php',
        'livewire/fellowship-schedules.blade.php',
        'livewire/roles.blade.php',
        'livewire/student-attendance.blade.php',
        'livewire/student-caregroup.blade.php',
        'livewire/user-access.blade.php',
    ] as $view) {
        $html = file_get_contents(resource_path("views/{$view}"));

        expect($html)
            ->toContain('admin-table-panel')
            ->toContain('overflow-x-auto')
            ->toContain('<flux:table');
    }
});

test('active data tables use the shared in-table empty state', function (): void {
    $views = [
        'livewire/attendance-terminal.blade.php',
        'livewire/review-queues/updating-approval-queue.blade.php',
        'portal/partials/attendance-log-table.blade.php',
    ];

    foreach ($views as $view) {
        expect(file_get_contents(resource_path("views/{$view}")))
            ->toContain('<x-attendance-empty-state');
    }
});

test('shared table system encodes the table decisions from the frontend references', function (): void {
    $css = file_get_contents(resource_path('css/queueing-reference.css'));
    $javascript = file_get_contents(resource_path('js/app.js'));
    $portalAttendance = file_get_contents(resource_path('views/portal/partials/attendance-log-table.blade.php'));

    expect($css)
        ->toContain('--table-cell-padding-y: 0.7rem;')
        ->toContain('[data-table-column-type="numeric"]')
        ->toContain('[data-table-empty]')
        ->toContain('[data-table-actions]')
        ->toContain('[data-responsive-table="scroll"] :is([data-flux-columns], thead)')
        ->toContain('@media (prefers-reduced-motion: reduce)');

    expect($javascript)
        ->toContain('getTableColumnType')
        ->toContain('data-table-column-type')
        ->toContain('data-table-empty')
        ->toContain('data-table-actions');

    expect($portalAttendance)
        ->not->toContain('odd:bg-white even:bg-cyan-50/30');
});

test('academic year columns stay aligned with their headers', function (): void {
    $javascript = file_get_contents(resource_path('js/app.js'));

    expect($javascript)
        ->toContain("if (/\\bacademic year\\b/i.test(label)) {\n        return null;\n    }");
});

test('updating approval queue keeps the desktop table layout on phones', function (): void {
    $queue = file_get_contents(resource_path('views/livewire/review-queues/updating-approval-queue.blade.php'));

    expect($queue)
        ->toContain('data-responsive-table="scroll"')
        ->toContain('overflow-x-auto')
        ->toContain('min-w-full')
        ->not->toContain('data-mobile-application-cards')
        ->not->toContain('data-updating-application-card');
});

test('shared head uses the queueing system tab icon', function (): void {
    $head = file_get_contents(resource_path('views/partials/head.blade.php'));

    expect($head)
        ->toContain("<link rel=\"icon\" href=\"{{ asset('images/GRC-LOGO-ONLY.ico') }}\" sizes=\"any\">")
        ->not->toContain("asset('logo/attendance_logo.png')");
});

test('scholarship shell uses the queueing visual contract', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));
    $referenceCss = file_get_contents(resource_path('css/queueing-reference.css'));
    $sidebar = file_get_contents(resource_path('views/layouts/app/sidebar.blade.php'));
    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

    expect($css)
        ->toContain("@import './queueing-reference.css';")
        ->toContain("@import 'tailwindcss';");

    expect($referenceCss)
        ->toContain('.admin-table-footer')
        ->toContain('--color-accent: #AB0A0A;');

    expect($sidebar)
        ->toContain('collapsible="desktop"')
        ->toContain('data-shell="admin"')
        ->toContain('kioskTheme')
        ->toContain('data-super-admin-sidebar-scroll');

    expect($layout)
        ->toContain('<flux:main class="flex min-w-0 flex-col">')
        ->toContain('<x-app-footer />');
});

test('action columns and sidebar profile use the queueing presentation contract', function (): void {
    $views = [
        'academic-year-semester.blade.php',
        'administrators.blade.php',
        'departments.blade.php',
        'department-terminal-access.blade.php',
        'fellowship-schedules.blade.php',
        'permissions.blade.php',
        'renewal-windows.blade.php',
        'roles.blade.php',
        'user-access.blade.php',
        'user-management/managed-role-users-list.blade.php',
        'admin-devotion-notebooks.blade.php',
        'admin-grade-slips.blade.php',
        'admin-gratis-hours.blade.php',
        'teams.blade.php',
        'review-queues/advance-duty-queue.blade.php',
        'review-queues/caregroup-attendance-queue.blade.php',
        'review-queues/devotion-notebook-queue.blade.php',
        'review-queues/fellowship-attendance-queue.blade.php',
        'review-queues/grade-slip-queue.blade.php',
        'review-queues/renewal-approval-queue.blade.php',
    ];

    foreach ($views as $view) {
        $html = file_get_contents(resource_path("views/livewire/{$view}"));

        expect($html)
            ->toContain('Actions</flux:table.column>')
            ->not->toContain('<flux:table.column align="center">Actions')
            ->not->toContain('uppercase tracking-wide">Action</th>');
    }

    $css = file_get_contents(resource_path('css/app.css'));
    $userMenu = file_get_contents(resource_path('views/components/desktop-user-menu.blade.php'));
    $sidebar = file_get_contents(resource_path('views/layouts/app/sidebar.blade.php'));

    expect($userMenu)
        ->toContain("@props(['showTeam' => true])")
        ->toContain(':src="auth()->user()->avatarUrl()"')
        ->toContain('data-test="sidebar-menu-button"')
        ->toContain('dark:hover:bg-white/10');

    expect($sidebar)
        ->toContain('data-poll-status-container')
        ->toContain('data-test="admin-theme-toggle"')
        ->not->toContain('<x-theme-toggle />');
});
