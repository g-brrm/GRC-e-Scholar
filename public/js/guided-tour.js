(() => {
    const STORAGE_PREFIX = 'grc-scholar-tour-seen-';
    let activeTour = null;

    const MODULE_GUIDE = {
        '/dashboard': {
            title: 'Dashboard',
            description: 'Your main overview showing current status, key numbers, and items that need attention.',
        },
        '/admin-dashboard': {
            title: 'Dashboard',
            description: 'System-wide overview of scholars, attendance activity, pending reviews, and current term status.',
        },
        '/scholarship-dashboard': {
            title: 'Scholarship Dashboard',
            description: 'Track scholarship applications, compliance progress, and pending operator reviews.',
        },
        '/department-head/dashboard': {
            title: 'Department Dashboard',
            description: 'Monitor your department’s assigned scholars, gratis duty schedules, and attendance logs.',
        },
        '/cell-leader/dashboard': {
            title: 'Cell Leader Dashboard',
            description: 'Overview of your caregroup members, attendance verification, and devotion submissions.',
        },
        '/pastor/dashboard': {
            title: 'Pastor Home',
            description: 'Overview of your upcoming fellowships, pending attendance verifications, and cell leader submissions.',
        },
        '/pastor/cell-leaders': {
            title: 'My Cell Leaders',
            description: 'Submit your church’s cell leader list for Scholarship Office approval and track submission status.',
        },
        '/pastor/fellowship': {
            title: 'Fellowship Verification',
            description: 'Verify or undo student fellowship attendance for your church’s scheduled sessions.',
        },
        '/pastor/schedules': {
            title: 'Fellowship Schedules',
            description: 'Create and edit fellowship schedules for your church and jump right into scanning.',
        },
        '/student/dashboard': {
            title: 'Student Dashboard',
            description: 'Check your scholarship status, compliance checklist, upcoming duties, and notifications.',
        },
        '/employee/dashboard': {
            title: 'Employee Dashboard',
            description: 'View your daily attendance, assigned duties, and quick access to your QR code.',
        },
        '/scholarship/scholars': {
            title: 'Scholars',
            description: 'Search scholar profiles, add or import students, view compliance history, and export lists.',
        },
        '/teams': {
            title: 'Teams',
            description: 'Organize staff and admin groups to manage responsibilities across the system.',
        },
        '/user-management': {
            title: 'Staff & Employees',
            description: 'Create and manage administrator, staff, and employee accounts and reset access when needed.',
        },
        '/roles-permissions': {
            title: 'Roles & Permissions',
            description: 'Control which modules and actions each role is allowed to access.',
        },
        '/attendance-terminals': {
            title: 'Attendance Terminals',
            description: 'Open and manage QR scanning terminals for recording daily duty and session attendance.',
        },
        '/attendance-terminal': {
            title: 'Scan Terminal',
            description: 'Scan student or employee QR codes to record time-in and time-out entries.',
        },
        '/scholarship/attendance-terminal': {
            title: 'Scholarship Attendance Terminal',
            description: 'Scan attendance for scheduled fellowship and scholarship events.',
        },
        '/attendance-logs': {
            title: 'Attendance Logs',
            description: 'Review, filter, and print recorded attendance entries and duty logs.',
        },
        '/duty-schedules': {
            title: 'Gratis Duty',
            description: 'Manage gratis duty schedules, student assignments, advance duty requests, and hours.',
        },
        '/admin/fellowship-caregroup': {
            title: 'Fellowship',
            description: 'Manage fellowship schedules, caregroups, and attendance verification records.',
        },
        '/admin/fellowship-schedules': {
            title: 'Fellowship Schedules',
            description: 'Create and update fellowship sessions and assign responsible staff.',
        },
        '/admin/queues/fellowship-attendance': {
            title: 'Fellowship Verification',
            description: 'Review and verify submitted fellowship attendance records.',
        },
        '/admin/queues/caregroup-attendance': {
            title: 'Caregroup Verification',
            description: 'Verify caregroup attendance entries for your assigned members.',
        },
        '/admin/queues/devotion-notebooks': {
            title: 'Devotion',
            description: 'Review submitted devotion notebooks and mark them approved or returned with remarks.',
        },
        '/community-service': {
            title: 'Community Service',
            description: 'Assign community service hours and track student completion.',
        },
        '/admin/queues/updating-approvals': {
            title: 'Updating',
            description: 'Review and process student scholarship updating applications and periods.',
        },
        '/admin/queues/renewal-approvals': {
            title: 'Renewal',
            description: 'Review scholarship renewal requests, submitted documents, and grade slips.',
        },
        '/scholarship/vouchers': {
            title: 'Vouchers',
            description: 'Issue, track, and verify scholarship vouchers for approved renewals.',
        },
        '/scholarship/scanners': {
            title: 'Scanner Assignments',
            description: 'Assign authorized users who can scan QR attendance during scholarship events.',
        },
        '/departments': {
            title: 'Departments',
            description: 'Manage academic and administrative departments and terminal access.',
        },
        '/academic-year-semester': {
            title: 'Academic Year & Semester',
            description: 'Create, switch, and manage the active academic term used across the whole system.',
        },
        '/reports': {
            title: 'Reports & Exports',
            description: 'Generate operational reports and export filtered data for review or filing.',
        },
        '/admin/activity-logs': {
            title: 'Activity Logs',
            description: 'Audit trail of important system actions, approvals, overrides, and account changes.',
        },
        '/student/compliance': {
            title: 'My Compliance',
            description: 'Track your gratis hours, fellowship, caregroup, devotion notebook, and grade slip progress.',
        },
        '/student/applications': {
            title: 'Applications',
            description: 'Submit and monitor your scholarship updating and renewal applications.',
        },
        '/student/attendance-qr': {
            title: 'Attendance & QR',
            description: 'View your personal QR code for scanning and check your recorded attendance logs.',
        },
        '/student/vouchers': {
            title: 'My Vouchers',
            description: 'Access your issued scholarship vouchers and check their status.',
        },
        '/employee/attendance': {
            title: 'Attendance',
            description: 'Review your recorded attendance history and daily logs.',
        },
        '/profile/qr-code': {
            title: 'My QR',
            description: 'Show your personal QR code when scanning in at attendance terminals.',
        },
    };

    // In-page content guides for key modules (Student, Department Head, Pastor, Cell Leader, Superadmin).
    const PAGE_CONTENT_GUIDE = {
        // ── Student modules (complete) ──
        '/student/compliance': {
            intro: 'See all your scholarship requirements in one place: gratis hours, fellowship, caregroup, devotion notebook, and grade slip.',
            tabs: 'Switch between compliance items here to view details or submit what is missing.',
            stats: 'Check your completed vs. remaining requirement progress here.',
            table: 'Review your recorded entries, verification statuses, and any reviewer remarks.',
        },
        '/student/gratis-hours': {
            intro: 'Track your rendered gratis duty hours for the active term.',
            stats: 'Check how many hours you have rendered and how many are still required.',
            table: 'Each row shows the date, department, hours credited, and verification status.',
        },
        '/student/fellowships': {
            intro: 'Monitor your fellowship attendance and upcoming scheduled sessions.',
            stats: 'Check your attended count against the term requirement.',
            table: 'Review your fellowship attendance history and verification status.',
        },
        '/student/caregroup': {
            intro: 'View your assigned caregroup and verify your attendance records.',
            table: 'See each meeting date and whether your cell leader has verified it.',
        },
        '/student/devotion-notebook': {
            intro: 'Submit your devotion notebook entries and track approval feedback.',
            action: 'Use the upload or submit button to send your latest devotion notebook.',
            table: 'Check review status and read any remarks from your cell leader or reviewer.',
        },
        '/student/grade-slip': {
            intro: 'Upload your grade slip for scholarship verification and renewal.',
            action: 'Submit a clear photo or PDF of your grade slip using the primary button.',
            table: 'Track whether your uploaded grade slip is pending, approved, or returned.',
        },
        '/student/applications': {
            intro: 'Access both your scholarship updating and renewal applications from this hub.',
            tabs: 'Switch between Updating and Renewal to check eligibility and submit documents.',
            table: 'Track application status, submission dates, and reviewer remarks.',
        },
        '/student/updating': {
            intro: 'Complete your scholarship updating application for the current term.',
            action: 'Review your details carefully, then submit when the updating period is open.',
            table: 'Monitor your updating status and any corrections requested.',
        },
        '/student/renewal': {
            intro: 'Apply for scholarship renewal by uploading required documents before the deadline.',
            action: 'Upload each required file and submit once everything is complete.',
            table: 'Check document review status and resubmit any returned items promptly.',
        },
        '/student/attendance-qr': {
            intro: 'Your QR code and attendance log hub for scanning in at terminals.',
            tabs: 'Switch between your personal QR code and your recorded attendance logs.',
            action: 'Keep your QR code ready when checking in or out at a terminal.',
        },
        '/student/qr-code': {
            intro: 'Show this QR code to the terminal or scanner to log your attendance.',
            action: 'Increase screen brightness if the scanner has trouble reading the code.',
        },
        '/student/attendance': {
            intro: 'Review your recorded time-in and time-out entries.',
            filters: 'Filter by date or term to locate specific attendance records.',
            table: 'Confirm that all your scans were recorded accurately.',
        },
        '/student/vouchers': {
            intro: 'View your issued scholarship vouchers once your renewal is approved.',
            table: 'Check voucher codes, validity dates, and redemption status.',
        },

        // ── Department Head modules ──
        '/department-head/dashboard': {
            intro: 'Monitor your department’s scholars, duty activity, and pending actions.',
            stats: 'Quick summary of active duties, logs, and items needing review.',
            table: 'Review recent department activity and follow up on pending items.',
        },
        '/attendance-terminal': {
            intro: 'Use this terminal to scan QR codes and record student or employee duty attendance.',
            action: 'Enter or scan a student/employee ID to record Time In or Time Out immediately.',
            table: 'Confirm recent scans right here to verify entries were saved.',
        },
        '/duty-schedules': {
            intro: 'Manage gratis duty schedules, scholar assignments, and advance duty requests.',
            tabs: 'Switch between schedules, assignments, advance duty, and gratis hours.',
            action: 'Use the primary button to create a new duty schedule or assign scholars.',
            filters: 'Filter by status, date, or department to find the right schedule.',
            table: 'Review assigned scholars, hours, and duty status.',
        },
        '/attendance-logs': {
            intro: 'Inspect, filter, and print recorded attendance logs.',
            filters: 'Narrow results by date, role, department, or status before printing.',
            action: 'Use Print or Export when submitting attendance records.',
            table: 'Check each entry’s time-in, time-out, duration, and status.',
        },
        '/reports': {
            intro: 'Generate filtered operational reports and export summaries for filing.',
            filters: 'Set your term, date range, and filters before exporting.',
            action: 'Click Export to download the report matching your current filters.',
            table: 'Review the report rows before downloading or sharing.',
        },

        // ── Pastor modules ──
        '/admin/queues/fellowship-attendance': {
            intro: 'Verify student fellowship attendance records submitted for the active term.',
            filters: 'Filter by schedule, status, or search by student name or ID.',
            table: 'Approve valid records or return entries with a clear remark.',
        },
        '/admin/fellowship-schedules': {
            intro: 'Create and manage scheduled fellowship sessions and dates.',
            action: 'Use the add button to create a new fellowship session.',
            table: 'Check active sessions, dates, and assigned scanners.',
        },
        '/scholarship/scanners': {
            intro: 'Assign authorized staff or leaders who can scan QR attendance at fellowship events.',
            action: 'Add a scanner assignment so they can access the attendance terminal.',
            table: 'Manage active scanner assignments and remove access when no longer needed.',
        },
        '/scholarship/attendance-terminal': {
            intro: 'Scan student QR codes during scheduled fellowship or scholarship events.',
            action: 'Select the active session, then scan or type the student ID.',
            table: 'Verify each recorded scan in the recent attendance list below.',
        },

        // ── Cell Leader modules ──
        '/cell-leader/dashboard': {
            intro: 'Overview of your caregroup members, pending attendance, and devotion reviews.',
            stats: 'Keep an eye on pending items that need verification.',
            table: 'Review recent member submissions and jump directly to pending queues.',
        },
        '/pastor/dashboard': {
            intro: 'Overview of your church’s upcoming fellowships, pending attendance verification, and cell leader submissions.',
            stats: 'Track verified vs. unverified attendance and pending cell leader requests.',
            table: 'Jump straight into upcoming schedules or pending verifications.',
        },
        '/pastor/cell-leaders': {
            intro: 'Submit your church’s cell leaders manually or upload a CSV/Excel list for approval.',
            action: 'Use Manual Entry or Upload Excel / CSV to prepare your submission.',
            table: 'Track each submitted leader’s status and fix any returned entries.',
        },
        '/pastor/fellowship': {
            intro: 'Review and verify pending student attendance records for your church’s fellowships.',
            filters: 'Search by scholar name/ID, filter by schedule, or toggle between Pending and Verified.',
            table: 'Tap Verify to approve an attendance record or Undo to return it to pending.',
        },
        '/pastor/schedules': {
            intro: 'Manage upcoming and past fellowship schedules for your church.',
            action: 'Tap New Schedule to add a fellowship session with date, time, and location.',
            table: 'Each card lets you edit the schedule or jump directly to the QR scanner.',
        },
        '/admin/queues/caregroup-attendance': {
            intro: 'Verify caregroup attendance records for your assigned students.',
            filters: 'Search by student name/ID or filter by verification status.',
            table: 'Confirm present members and add remarks when returning an entry.',
        },
        '/admin/queues/devotion-notebooks': {
            intro: 'Review student devotion notebook submissions and record approval or feedback.',
            filters: 'Use search and status filters to focus on pending submissions first.',
            table: 'Open each submission to inspect it and approve or return with clear remarks.',
        },

        // ── Superadmin & Admin modules (complete) ──
        '/admin-dashboard': {
            intro: 'System-wide overview of scholars, attendance activity, pending reviews, and the active academic term.',
            stats: 'Key metrics showing total scholars, pending queues, and recent activity.',
            table: 'Jump into urgent items or review recent system activity here.',
        },
        '/scholarship-dashboard': {
            intro: 'Operator overview for tracking scholarship compliance, updating, and renewal queues.',
            stats: 'Monitor pending applications, readiness counts, and compliance totals.',
            table: 'Review recent scholarship items that need operator attention.',
        },
        '/teams': {
            intro: 'Organize staff and admin groups to manage team-based access and responsibilities.',
            action: 'Create a new team or add members from here.',
            table: 'Open a team to manage its members and roles.',
        },
        '/attendance-terminals': {
            intro: 'Manage and launch QR scanning terminals for daily duty and scholarship sessions.',
            action: 'Open a terminal or assign authorized scanners from this page.',
            table: 'Check active terminal statuses and quick-launch links.',
        },
        '/admin/fellowship-caregroup': {
            intro: 'Manage fellowship schedules, caregroups, and member assignments in one place.',
            tabs: 'Switch between fellowships, caregroups, and attendance sections.',
            action: 'Create a new schedule or caregroup using the primary button.',
            filters: 'Search or filter to locate a specific group or schedule.',
            table: 'Review schedules, leaders, members, and verification actions.',
        },
        '/community-service': {
            intro: 'Assign community service hours to scholars and track their completion progress.',
            action: 'Use the primary button to create a new community service assignment.',
            filters: 'Filter by status, term, or search by student name/ID.',
            table: 'Monitor rendered hours, active sessions, and completion status.',
        },
        '/admin/scholarship-periods': {
            intro: 'Configure updating periods and dates for each academic term.',
            action: 'Add or update a scholarship updating period here.',
            table: 'Only open periods accept student updating submissions.',
        },
        '/admin/renewal-windows': {
            intro: 'Set start and end dates for scholarship renewal filing windows.',
            action: 'Create or activate a renewal window for the current term.',
            table: 'Check which window is currently open for student submissions.',
        },
        '/admin/renewal-requests': {
            intro: 'Review submitted renewal requests and verify attached documents.',
            filters: 'Filter by status, term, or search to find specific scholars.',
            table: 'Open a request to inspect documents and record your decision.',
        },
        '/admin/devotion-notebooks': {
            intro: 'Track student devotion notebook submissions and review history.',
            filters: 'Filter by status, term, or search by student name/ID.',
            table: 'Approve valid notebooks or return them with clear remarks.',
        },
        '/admin/caregroup-attendance': {
            intro: 'Monitor caregroup attendance entries across leaders and terms.',
            filters: 'Filter by term, caregroup, or verification status.',
            table: 'Review attendance records and verification statuses.',
        },
        '/admin/scholarship-attendance-sessions': {
            intro: 'Manage scheduled scholarship attendance sessions and QR scanning windows.',
            action: 'Create a new session and assign scanners here.',
            table: 'Open, close, or review attendance records for each session.',
        },
        '/scholarship/vouchers/scan': {
            intro: 'Scan or enter a voucher code to verify and mark it redeemed.',
            action: 'Enter the code carefully and confirm redemption once verified.',
        },
        '/scholarship/scholars': {
            intro: 'Manage all scholar profiles, imports, statuses, and compliance records.',
            stats: 'Check total, active, and inactive scholar counts at a glance.',
            filters: 'Filter by year level, faction, department, or status to narrow the list.',
            action: 'Add a student, import a spreadsheet, or export the filtered list here.',
            table: 'Use the Actions menu on any row to inspect or update a scholar record.',
        },
        '/academic-year-semester': {
            intro: 'Control the active academic term that drives enrollments, logs, and renewals across the app.',
            action: 'Add a new academic term here and activate it carefully.',
            table: 'Only one term should be active at a time; check dates before switching.',
        },
        '/roles-permissions': {
            intro: 'Define what each role is allowed to see and do across the entire system.',
            tabs: 'Switch between Roles and Permissions to audit access levels.',
            table: 'Review permission assignments carefully before saving changes.',
        },
        '/admin/queues/updating-approvals': {
            intro: 'Process student scholarship updating applications for the current term.',
            filters: 'Filter by status or search by student name/ID to prioritize pending cases.',
            table: 'Open an application to review checklist readiness and record your decision.',
        },
        '/admin/queues/renewal-approvals': {
            intro: 'Review scholarship renewal requests and verify required documents.',
            filters: 'Narrow by status, term, or search to focus on pending renewals.',
            table: 'Review each request carefully before approving, returning, or overriding.',
        },
        '/scholarship/vouchers': {
            intro: 'Manage issued scholarship vouchers and monitor redemption status.',
            filters: 'Filter by status or search by voucher code or student.',
            table: 'Verify issued vouchers, expiry dates, and redemption history.',
        },
        '/user-management': {
            intro: 'Manage staff, administrator, and employee accounts and reset access when needed.',
            action: 'Add new staff/employee accounts or import batches from here.',
            table: 'Update roles, status, or reset credentials from each row’s menu.',
        },
        '/departments': {
            intro: 'Configure academic and administrative departments and terminal access.',
            action: 'Create a new department or update existing department assignments.',
            table: 'Manage department heads, delegates, and active status.',
        },
        '/admin/activity-logs': {
            intro: 'Inspect the audit trail of approvals, overrides, deletions, and account changes.',
            filters: 'Filter by module, user, action, or date to investigate events quickly.',
            table: 'Each row records who acted, what changed, and when it happened.',
        },
    };

    const DASHBOARD_PATHS = new Set([
        '/dashboard',
        '/admin-dashboard',
        '/scholarship-dashboard',
        '/department-head/dashboard',
        '/cell-leader/dashboard',
        '/pastor/dashboard',
        '/student/dashboard',
        '/employee/dashboard',
    ]);

    function isVisible(element) {
        if (!(element instanceof Element)) return false;
        const rect = element.getBoundingClientRect();
        const style = window.getComputedStyle(element);
        return rect.width > 0 && rect.height > 0 && style.visibility !== 'hidden' && style.display !== 'none';
    }

    function firstVisible(selectors, root = document) {
        for (const selector of selectors) {
            const element = root.querySelector(selector);
            if (isVisible(element)) return element;
        }
        return null;
    }

    function currentPath() {
        return window.location.pathname.replace(/\/+$/, '') || '/';
    }

    function detectScope() {
        if (document.querySelector('[data-test="login-button"]')) return 'login';
        if (window.location.pathname.startsWith('/onboarding')) return 'onboarding';
        const path = currentPath();
        if (PAGE_CONTENT_GUIDE[path]) return `page:${path}`;
        if (document.querySelector('[data-shell="admin"], .mobile-tab-bar')) return 'app';
        return null;
    }

    function normalizePath(href) {
        try {
            return new URL(href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
        } catch (_) {
            return null;
        }
    }

    function buildModuleSteps() {
        const steps = [];
        const seenPaths = new Set();

        const sidebar = document.querySelector('[data-shell="admin"]');
        if (isVisible(sidebar) && sidebar) {
            sidebar.querySelectorAll('a[href]').forEach((link) => {
                if (!isVisible(link)) return;
                const path = normalizePath(link.getAttribute('href'));
                if (!path || seenPaths.has(path)) return;
                const guide = MODULE_GUIDE[path];
                if (!guide) return;

                seenPaths.add(path);
                steps.push({
                    element: link,
                    popover: { title: guide.title, description: guide.description, side: 'right', align: 'center' },
                });
            });
            return steps;
        }

        const tabBar = document.querySelector('.mobile-tab-bar');
        if (isVisible(tabBar) && tabBar) {
            tabBar.querySelectorAll('a[href], button').forEach((item) => {
                if (!isVisible(item)) return;
                const href = item.getAttribute('href');
                if (href) {
                    const path = normalizePath(href);
                    if (!path || seenPaths.has(path)) return;
                    const guide = MODULE_GUIDE[path];
                    if (guide) {
                        seenPaths.add(path);
                        steps.push({
                            element: item,
                            popover: { title: guide.title, description: guide.description, side: 'top', align: 'center' },
                        });
                    }
                    return;
                }

                if (/more/i.test(item.textContent?.trim() ?? '')) {
                    steps.push({
                        element: item,
                        popover: {
                            title: 'More Modules',
                            description: 'Tap here to open the rest of your available modules, settings, and account options.',
                            side: 'top',
                            align: 'center',
                        },
                    });
                }
            });
        }

        return steps;
    }

    function buildPageContentSteps(path) {
        const guide = PAGE_CONTENT_GUIDE[path];
        if (!guide) return [];

        const area = document.querySelector('[data-content-area]') || document.querySelector('main') || document.body;
        const steps = [];
        const used = new Set();

        const push = (selectors, title, description, side = 'bottom', align = 'start') => {
            if (!description) return;
            const element = firstVisible(selectors, area);
            if (!element || used.has(element)) return;
            used.add(element);
            steps.push({ element, popover: { title, description, side, align } });
        };

        const pageTitle = MODULE_GUIDE[path]?.title || 'This Module';
        push(['h1', '[data-flux-heading]'], pageTitle, guide.intro, 'bottom', 'start');
        push(['[role="tablist"]', '.grc-tabs', 'nav[aria-label*="tab" i]'], 'Sections & Tabs', guide.tabs, 'bottom', 'start');
        push(['.grc-kpi-grid', '.grc-stats-grid', '[data-stats]', 'section > .grid'], 'Summary', guide.stats, 'bottom', 'start');
        push([
            'button[data-flux-button][variant="primary"]',
            'button.bg-red-600, button.bg-red-700, a.bg-red-600, a.bg-red-700',
            'form button[type="submit"]',
            '[data-test*="create"], [data-test*="add"], [data-test*="export"]',
        ], 'Main Action', guide.action, 'bottom', 'end');
        push([
            '[data-filters]',
            'input[type="search"]',
            'input[placeholder*="Search" i]',
            'input[placeholder*="search" i]',
            'select',
        ], 'Search & Filters', guide.filters, 'bottom', 'start');
        push([
            '.admin-table-panel',
            '[data-responsive-table]',
            'table',
            'form',
        ], 'Records & Content', guide.table, 'top', 'start');

        return steps;
    }

    function buildSteps(scope) {
        if (scope === 'login') {
            return [
                { selectors: ['input[name="email"]'], title: 'Student or Employee ID / Email', description: 'Sign in using your assigned Student ID, Employee ID, or verified email address.' },
                { selectors: ['input[name="password"]'], title: 'Your password', description: 'Enter your account password. First-time users will be guided through onboarding right after sign-in.' },
                { selectors: ['input[name="remember"]'], title: 'Remember me', description: 'Use this only on your personal device so you stay signed in between visits.' },
                { selectors: ['[data-test="login-button"]'], title: 'Sign in', description: 'Select Log in to open your GRC e-Scholar account.' },
            ]
                .map((s) => {
                    const element = firstVisible(s.selectors);
                    return element ? { element, popover: { title: s.title, description: s.description, side: 'bottom', align: 'start' } } : null;
                })
                .filter(Boolean);
        }

        if (scope === 'onboarding') {
            const heading = firstVisible(['main h1', '[data-flux-heading]', 'h1']);
            if (!heading) return [];
            return [{
                element: heading,
                popover: {
                    title: 'First-Time Account Setup',
                    description: 'Complete all 3 quick steps: choose your password, enter an active email, and verify the 6-digit code sent to your inbox.',
                    side: 'bottom',
                    align: 'center',
                },
            }];
        }

        const path = currentPath();
        const steps = [];

        if (scope.startsWith('page:')) {
            steps.push(...buildPageContentSteps(path));
            if (DASHBOARD_PATHS.has(path)) {
                steps.push(...buildModuleSteps());
            }
            return steps;
        }

        const heading = firstVisible(['[data-content-area] h1', 'main h1']);
        if (heading) {
            steps.push({
                element: heading,
                popover: {
                    title: 'Welcome to GRC e-Scholar',
                    description: 'Here is a quick walkthrough of the important modules available to your account.',
                    side: 'bottom',
                    align: 'start',
                },
            });
        }

        steps.push(...buildModuleSteps());

        const themeBtn = firstVisible(['[data-test="content-topbar-theme-toggle"]']);
        if (themeBtn) {
            steps.push({ element: themeBtn, popover: { title: 'Display Theme', description: 'Switch between dark and light mode anytime.', side: 'bottom', align: 'end' } });
        }

        const notifTarget = firstVisible(['[data-content-topbar] button:last-of-type', '[data-test="mobile-profile-trigger"]']);
        if (notifTarget && notifTarget !== themeBtn) {
            const isMobileProfile = notifTarget.matches('[data-test="mobile-profile-trigger"]');
            steps.push({
                element: notifTarget,
                popover: {
                    title: isMobileProfile ? 'Profile & Settings' : 'Notifications',
                    description: isMobileProfile
                        ? 'Open your profile menu to switch themes, change settings, install this app, or log out.'
                        : 'Check updates and alerts here whenever new actions need your attention.',
                    side: 'bottom',
                    align: 'end',
                },
            });
        }

        return steps;
    }

    function startTour(scope = detectScope(), automatic = false) {
        if (!scope) return;
        const driverFactory = window.driver?.js?.driver;
        if (typeof driverFactory !== 'function') return;
        if (activeTour?.isActive?.()) return;

        const storage = window.localStorage;
        const storageKey = `${STORAGE_PREFIX}${scope}`;

        if (automatic) {
            try {
                if (storage.getItem(storageKey) === '1') return;
            } catch (_) {
                return;
            }
        }

        const steps = buildSteps(scope);
        if (steps.length === 0) return;

        if (automatic) {
            try {
                storage.setItem(storageKey, '1');
            } catch (_) {
                // Ignore storage write errors (e.g. strict private browsing).
            }
        }

        const tour = driverFactory({
            showProgress: true,
            allowClose: true,
            overlayColor: 'rgba(15, 23, 42, 0.62)',
            nextBtnText: 'Next',
            prevBtnText: 'Back',
            doneBtnText: 'Done',
            onDestroyed: () => {
                if (activeTour === tour) activeTour = null;
            },
            steps,
        });

        activeTour = tour;
        tour.drive();
    }

    function scheduleAutoTour() {
        window.setTimeout(() => startTour(detectScope(), true), 450);
    }

    function bindReplayTriggers() {
        if (window.__grcTourClickBound) return;
        window.__grcTourClickBound = true;
        document.addEventListener('click', (event) => {
            const trigger = event.target instanceof Element
                ? event.target.closest('[data-guided-tour-trigger]')
                : null;
            if (!trigger) return;
            startTour(detectScope(), false);
        });
    }

    window.grcStartGuidedTour = (scope) => startTour(scope || detectScope(), false);

    function init() {
        bindReplayTriggers();
        scheduleAutoTour();
    }

    document.addEventListener('livewire:navigated', init);
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init, { once: true });
    } else {
        init();
    }
})();
