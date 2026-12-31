<?php

function buttonAuditSource(string $path): string
{
    return file_get_contents(resource_path("views/{$path}"));
}

function buttonAuditTags(string $source, string $action): array
{
    preg_match_all('/<(?:flux:button|flux:menu\.item|button)\b(?:(?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>/i', $source, $matches);

    return array_values(array_filter(
        $matches[0] ?? [],
        static fn (string $tag): bool => str_contains($tag, $action),
    ));
}

function expectButtonAuditGuard(string $path, string $action, string $target): void
{
    $tags = buttonAuditTags(buttonAuditSource($path), $action);

    expect($tags)->not->toBeEmpty();

    foreach ($tags as $tag) {
        expect($tag)
            ->toContain('wire:loading.attr="disabled"')
            ->toContain('wire:target="'.$target.'"');
    }
}

function expectFormAuditGuard(string $path, string $action, string $target): void
{
    $source = buttonAuditSource($path);
    preg_match_all(
        '/<form\b[^>]*wire:submit(?:\.prevent)?="'.preg_quote($action, '/').'"[^>]*>([\s\S]*?)<\/form>/i',
        $source,
        $forms,
    );

    expect($forms[1] ?? [])->not->toBeEmpty();

    foreach ($forms[1] as $form) {
        preg_match_all('/<(?:flux:button|button)\b(?:(?:"[^"]*"|\'[^\']*\'|[^>"\'])*)>/i', $form, $buttons);
        $submitButtons = array_values(array_filter(
            $buttons[0] ?? [],
            static fn (string $tag): bool => (bool) preg_match('/\btype="submit"/i', $tag),
        ));

        expect($submitButtons)->not->toBeEmpty();

        foreach ($submitButtons as $button) {
            expect($button)
                ->toContain('wire:loading.attr="disabled"')
                ->toContain('wire:target="'.$target.'"');
        }
    }
}

test('sidebar logo toggle uses native button semantics', function (): void {
    $source = buttonAuditSource('components/app-logo.blade.php');

    expect($source)
        ->toContain('<button')
        ->toContain('type="button"')
        ->toContain('$dispatch(\'flux-sidebar-toggle\')')
        ->not->toContain('role="button"');
});

test('QR print action uses a script hook instead of inline JavaScript', function (): void {
    $source = buttonAuditSource('users/qr-code.blade.php');

    expect($source)
        ->toContain('data-qr-print')
        ->toContain("addEventListener('click'")
        ->toContain('window.print()')
        ->not->toContain('onclick="window.print()"');
});

test('shared attendance pagination guards each pagination request', function (): void {
    $source = buttonAuditSource('components/attendance-pagination.blade.php');

    expectButtonAuditGuard($source = 'components/attendance-pagination.blade.php', 'previousPage(\'{{ $pageName }}\')', 'previousPage');
    expectButtonAuditGuard($source, 'gotoPage({{ $page }}, \'{{ $pageName }}\')', 'gotoPage');
    expectButtonAuditGuard($source, 'nextPage(\'{{ $pageName }}\')', 'nextPage');
});

test('attendance terminal pagination guards each pagination request', function (): void {
    $path = 'livewire/attendance-terminal.blade.php';

    expectButtonAuditGuard($path, 'previousPage', 'previousPage');
    expectButtonAuditGuard($path, 'gotoPage({{ $currentPage }})', 'gotoPage');
    expectButtonAuditGuard($path, 'nextPage', 'nextPage');
});

test('legacy Super Admin native buttons declare their button type', function (): void {
    foreach ([
        'pages/super-admin/academic-year-semester.blade.php',
        'pages/super-admin/placeholder.blade.php',
    ] as $path) {
        preg_match_all('/<button\b([^>]*)>/i', buttonAuditSource($path), $matches);

        expect($matches[0] ?? [])->not->toBeEmpty();

        foreach ($matches[1] as $attributes) {
            expect($attributes)->toMatch('/\btype="button"/i');
        }
    }
});

test('high-risk Livewire buttons have action-specific loading guards', function (): void {
    $buttonGuards = [
        ['livewire/academic-year-semester.blade.php', 'saveTerm(true)', 'saveTerm'],
        ['livewire/admin-grade-slips.blade.php', 'verifySubmission', 'verifySubmission'],
        ['livewire/admin-grade-slips.blade.php', 'rejectSubmission', 'rejectSubmission'],
        ['livewire/admin-devotion-notebooks.blade.php', 'approveMonth(', 'approveMonth'],
        ['livewire/admin-devotion-notebooks.blade.php', 'rejectMonth(', 'rejectMonth'],
        ['livewire/admin-gratis-hours.blade.php', 'wire:click="verifyEntry(', 'verifyEntry'],
        ['livewire/admin-gratis-hours.blade.php', 'wire:click="unverifyEntry(', 'unverifyEntry'],
        ['livewire/admin-gratis-hours.blade.php', 'bulkVerifySelected', 'bulkVerifySelected'],
        ['livewire/admin-gratis-hours.blade.php', 'verifyAllPending', 'verifyAllPending'],
        ['livewire/admin-gratis-hours.blade.php', 'wire:click="save"', 'save'],
        ['livewire/admin-gratis-hours.blade.php', 'proceedDelete', 'proceedDelete'],
        ['livewire/administrators.blade.php', 'bulkSetAdministratorStatus(\'active\')', 'bulkSetAdministratorStatus'],
        ['livewire/administrators.blade.php', 'proceedDeleteAdministrator', 'proceedDeleteAdministrator'],
        ['livewire/administrators.blade.php', 'proceedResetAdministratorPassword', 'proceedResetAdministratorPassword'],
        ['livewire/administrators.blade.php', 'proceedResetAdministratorEmail', 'proceedResetAdministratorEmail'],
        ['livewire/administrators.blade.php', 'proceedDeleteSelectedAdministrators', 'proceedDeleteSelectedAdministrators'],
        ['livewire/attendance-review-table.blade.php', 'closeAttendanceSession(', 'closeAttendanceSession'],
        ['livewire/attendance-review-table.blade.php', 'proceedDeleteSchedule', 'proceedDeleteSchedule'],
        ['livewire/attendance-review-table.blade.php', 'proceedRevokeScanner', 'proceedRevokeScanner'],
        ['livewire/attendance-terminals.blade.php', 'grantGratisAccess(', 'grantGratisAccess'],
        ['livewire/attendance-terminals.blade.php', 'grantScannerArea(', 'grantScannerArea'],
        ['livewire/department-terminal-access.blade.php', 'proceedAccessConfirmation', 'proceedAccessConfirmation'],
        ['livewire/duty-schedules.blade.php', 'approveAdvanceDuty(', 'approveAdvanceDuty,verifyGratisHour'],
        ['livewire/duty-schedules.blade.php', 'verifyGratisHour(', 'approveAdvanceDuty,verifyGratisHour'],
        ['livewire/fellowship-caregroup.blade.php', 'savePastors', 'savePastors'],
        ['livewire/fellowship-schedules.blade.php', 'proceedDelete', 'proceedDelete'],
        ['livewire/onboarding-flow.blade.php', 'savePasswordDecision', 'savePasswordDecision'],
        ['livewire/renewal-requests.blade.php', 'approveRequest', 'approveRequest'],
        ['livewire/renewal-requests.blade.php', 'rejectRequest', 'rejectRequest'],
        ['livewire/review-queues/advance-duty-queue.blade.php', 'quickApprove(', 'quickApprove'],
        ['livewire/review-queues/caregroup-attendance-queue.blade.php', 'quickApprove(', 'quickApprove'],
        ['livewire/review-queues/devotion-notebook-queue.blade.php', 'quickApprove(', 'quickApprove'],
        ['livewire/review-queues/fellowship-attendance-queue.blade.php', 'quickApprove(', 'quickApprove'],
        ['livewire/review-queues/grade-slip-queue.blade.php', 'quickApprove(', 'quickApprove'],
        ['livewire/review-queues/renewal-approval-queue.blade.php', 'bulkVerifyDocuments(\'old_cor\')', 'bulkVerifyDocuments'],
        ['livewire/review-queues/renewal-approval-queue.blade.php', 'bulkVerifyDocuments(\'gradeslip\')', 'bulkVerifyDocuments'],
        ['livewire/review-queues/renewal-approval-queue.blade.php', 'quickApprove(', 'quickApprove'],
        ['livewire/review-queues/updating-approval-queue.blade.php', 'reverse\')"', 'requestUpdatingOverride'],
        ['livewire/review-queues/updating-approval-queue.blade.php', 'quickApprove(', 'quickApprove({{ $item->id }})'],
        ['livewire/scholarship-attendance-sessions.blade.php', 'closeAttendanceSession(', 'closeAttendanceSession'],
        ['livewire/scholarship-scanner-assignments.blade.php', 'proceedRevokeScanner', 'proceedRevokeScanner'],
        ['livewire/scholarship-scanner-assignments.blade.php', 'assignScanner(', 'assignScanner'],
        ['livewire/scholarship-scholars.blade.php', 'wire:click="export"', 'export'],
        ['livewire/scholarship-scholars.blade.php', 'bulkSetStatus(\'active\')', 'bulkSetStatus'],
        ['livewire/scholarship-scholars.blade.php', 'confirmBulkUpdate', 'confirmBulkUpdate'],
        ['livewire/scholarship-scholars.blade.php', 'proceedResetScholarPassword', 'proceedResetScholarPassword'],
        ['livewire/user-access.blade.php', 'bulkSetUserStatus(\'active\')', 'bulkSetUserStatus'],
        ['livewire/user-management/managed-role-users-list.blade.php', 'bulkSetUserStatus(\'active\')', 'bulkSetUserStatus'],
        ['livewire/user-management/managed-role-users.blade.php', 'proceedDeleteUser', 'proceedDeleteUser'],
        ['livewire/user-management/managed-role-users.blade.php', 'proceedResetUserPassword', 'proceedResetUserPassword'],
        ['livewire/user-management/managed-role-users.blade.php', 'proceedResetUserEmail', 'proceedResetUserEmail'],
        ['livewire/user-management/managed-role-users.blade.php', 'proceedDeleteSelectedUsers', 'proceedDeleteSelectedUsers'],
        ['pages/settings/⚡profile.blade.php', 'removeAvatar', 'removeAvatar'],
        ['pages/settings/⚡two-factor-setup-modal.blade.php', 'confirmTwoFactor', 'confirmTwoFactor'],
    ];

    foreach ($buttonGuards as [$path, $action, $target]) {
        expectButtonAuditGuard($path, $action, $target);
    }
});

test('high-risk Livewire forms guard their submit controls', function (): void {
    $formGuards = [
        ['livewire/academic-year-semester.blade.php', 'saveTerm', 'saveTerm'],
        ['livewire/administrators.blade.php', 'saveAdministrator', 'saveAdministrator'],
        ['livewire/departments.blade.php', 'saveDepartment', 'saveDepartment'],
        ['livewire/fellowship-caregroup.blade.php', 'saveCaregroup', 'saveCaregroup'],
        ['livewire/fellowship-schedules.blade.php', 'save', 'save'],
        ['livewire/review-queues/renewal-approval-queue.blade.php', 'proceedBulkReject', 'proceedBulkReject'],
        ['livewire/review-queues/updating-approval-queue.blade.php', 'proceedBulkReject', 'proceedBulkReject'],
        ['livewire/user-access.blade.php', 'saveAccount', 'saveAccount'],
        ['livewire/user-access.blade.php', 'createUser', 'createUser'],
        ['livewire/user-management/managed-role-users.blade.php', 'saveUser', 'saveUser'],
        ['livewire/user-management/managed-role-users.blade.php', 'processImport', 'processImport,importFile'],
        ['livewire/student-devotion-notebook.blade.php', 'uploadDevotion', 'uploadDevotion'],
        ['pages/settings/⚡delete-user-modal.blade.php', 'deleteUser', 'deleteUser'],
        ['pages/settings/⚡notifications.blade.php', 'savePreferences', 'savePreferences'],
        ['pages/settings/⚡profile.blade.php', 'updateProfileInformation', 'updateProfileInformation'],
        ['pages/settings/⚡security.blade.php', 'updatePassword', 'updatePassword'],
    ];

    foreach ($formGuards as [$path, $action, $target]) {
        expectFormAuditGuard($path, $action, $target);
    }
});
