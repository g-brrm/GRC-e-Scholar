<?php

use App\Livewire\Departments;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createModalPresentationSuperAdmin(): User
{
    $user = User::factory()->create([
        'name' => 'Modal Super Admin',
        'user_code' => 'MODAL-SAD-01',
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    $user->assignRole('superadmin');

    return $user;
}

function createModalPresentationScholarshipHead(): User
{
    $user = User::factory()->create([
        'name' => 'Modal Scholarship Head',
        'user_code' => 'MODAL-SCH-HEAD-01',
        'status' => 'active',
        'scholarship_position' => 'scholar_head',
        'email_verified_at' => now(),
    ]);

    $user->assignRole('admin');

    return $user;
}

function modalPresentationXpath(TestResponse $response): DOMXPath
{
    $previousErrorHandling = libxml_use_internal_errors(true);
    $document = new DOMDocument;
    $document->loadHTML((string) $response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
    libxml_clear_errors();
    libxml_use_internal_errors($previousErrorHandling);

    return new DOMXPath($document);
}

test('custom form modal uses the shared modal presentation tokens', function (): void {
    $response = $this->actingAs(createModalPresentationSuperAdmin())
        ->get(route('academic-year-semester'))
        ->assertOk();

    $xpath = modalPresentationXpath($response);
    $backdrop = $xpath->query('//div[@x-show="showTermModal"]')?->item(0);
    $dialog = $xpath->query('//div[@x-show="showTermModal"]//div[@role="dialog" and @aria-modal="true"]')?->item(0);

    expect($backdrop)->toBeInstanceOf(DOMElement::class)
        ->and($dialog)->toBeInstanceOf(DOMElement::class);

    $backdropClasses = preg_split('/\s+/', trim($backdrop->getAttribute('class'))) ?: [];
    $dialogClasses = preg_split('/\s+/', trim($dialog->getAttribute('class'))) ?: [];
    $header = $xpath->query('.//div[contains(concat(" ", normalize-space(@class), " "), " grc-modal-header ")]', $dialog)?->item(0);

    expect($header)->toBeInstanceOf(DOMElement::class);

    expect($backdropClasses)
        ->toContain('grc-modal-backdrop')
        ->and($dialogClasses)
        ->toContain('grc-modal-shell')
        ->and($xpath->query('.//button[normalize-space(.)="×"]', $dialog)?->length)
        ->toBe(0);
});

test('alpine modal visibility is not overridden by the shared backdrop', function (): void {
    $css = file_get_contents(resource_path('css/app.css'))
        .file_get_contents(resource_path('css/queueing-reference.css'));
    preg_match('/\.grc-modal-backdrop\s*\{(?<rules>[^}]*)\}/s', $css, $matches);

    expect($css)->toContain('[x-cloak]')
        ->and($matches['rules'] ?? '')->toContain('display: flex;')
        ->not->toContain('display: flex !important;');
});

test('flux form modal uses the same corner radius without a built in close button', function (): void {
    $response = $this->actingAs(createModalPresentationScholarshipHead())
        ->get(route('academic-year-semester', ['tab' => 'renewal-windows']))
        ->assertOk();

    $xpath = modalPresentationXpath($response);
    $dialog = $xpath->query('//dialog[@data-modal="renewal-window-form"]')?->item(0);

    expect($dialog)->toBeInstanceOf(DOMElement::class);

    $classes = preg_split('/\s+/', trim($dialog->getAttribute('class'))) ?: [];

    expect($classes)
        ->toContain('grc-modal-shell')
        ->not->toContain('rounded-2xl!')
        ->and($xpath->query('.//button[@aria-label="Close modal"]', $dialog)?->length)
        ->toBe(0);
});

test('closed Flux modal shells stay out of layout flow when a shell overrides display', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toMatch('/\[data-flux-modal\]\s*>\s*dialog\.grc-modal-shell:not\(\[open\]\)\s*\{\s*display:\s*none !important;/');
});

test('admin devotion review uses the shared centered modal overlay', function (): void {
    $source = file_get_contents(resource_path('views/livewire/admin-devotion-notebooks.blade.php'));

    expect($source)
        ->toContain("@teleport('body')")
        ->toContain('x-show="showReviewModal"')
        ->toContain('class="grc-modal-backdrop z-50"')
        ->toContain('class="grc-modal-frame mx-auto max-w-3xl"')
        ->toContain('class="grc-modal-shell"');
});

test('roles permission modal constrains the matrix and keeps its footer visible', function (): void {
    $response = $this->actingAs(createModalPresentationSuperAdmin())
        ->get(route('roles-permissions'))
        ->assertOk();

    $xpath = modalPresentationXpath($response);
    $dialog = $xpath->query('//div[@role="dialog" and @aria-modal="true" and @aria-labelledby="roleModalTitle"]')?->item(0);
    $body = $xpath->query('.//div[@data-role-modal-body="true"]', $dialog)?->item(0);
    $footer = $xpath->query('.//div[@data-role-modal-footer="true"]', $dialog)?->item(0);

    expect($dialog)->toBeInstanceOf(DOMElement::class)
        ->and($body)->toBeInstanceOf(DOMElement::class)
        ->and($footer)->toBeInstanceOf(DOMElement::class);

    $dialogClasses = preg_split('/\s+/', trim($dialog->getAttribute('class'))) ?: [];
    $bodyClasses = preg_split('/\s+/', trim($body->getAttribute('class'))) ?: [];
    $footerClasses = preg_split('/\s+/', trim($footer->getAttribute('class'))) ?: [];

    expect($dialogClasses)
        ->toContain('grc-modal-shell')
        ->toContain('max-h-[calc(100dvh-2rem)]')
        ->toContain('flex-col')
        ->toContain('overflow-hidden')
        ->and($bodyClasses)
        ->toContain('min-h-0')
        ->toContain('flex-1')
        ->toContain('overflow-y-auto')
        ->and($footerClasses)
        ->toContain('shrink-0')
        ->toContain('grc-modal-footer');
});

test('secondary create action includes a semantic icon', function (): void {
    $response = $this->actingAs(createModalPresentationSuperAdmin())
        ->get(route('academic-year-semester'))
        ->assertOk();

    $xpath = modalPresentationXpath($response);
    $button = $xpath->query('//button[contains(normalize-space(.), "Create & create another")]')?->item(0);

    expect($button)->toBeInstanceOf(DOMElement::class)
        ->and($xpath->query('.//*[local-name()="svg"]', $button)?->length)
        ->toBe(1);
});

test('filter reset actions use the shared accessible icon-only control', function (): void {
    $views = [
        'activity-logs.blade.php',
        'administrators.blade.php',
        'attendance-logs.blade.php',
        'attendance-terminals.blade.php',
        'department-terminal-access.blade.php',
        'departments.blade.php',
        'duty-schedules.blade.php',
        'fellowship-schedules.blade.php',
        'permissions.blade.php',
        'renewal-requests.blade.php',
        'reports.blade.php',
        'roles.blade.php',
        'scholarship-scanner-assignments.blade.php',
        'scholarship-scholars.blade.php',
        'scholarship-vouchers.blade.php',
        'teams.blade.php',
        'user-access.blade.php',
        'user-management/managed-role-users.blade.php',
        'review-queues/updating-approval-queue.blade.php',
    ];

    foreach ($views as $view) {
        expect(file_get_contents(resource_path("views/livewire/{$view}")))
            ->toContain('<x-filter-clear-button');
    }

    $component = file_get_contents(resource_path('views/components/filter-clear-button.blade.php'));

    expect($component)
        ->toContain('<svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">')
        ->toContain('inline-flex size-10 shrink-0 items-center justify-center text-white')
        ->not->toContain('<flux:icon.funnel')
        ->not->toContain('<flux:button');

    $response = $this->actingAs(createModalPresentationSuperAdmin())
        ->get(route('administrators'))
        ->assertOk();

    $xpath = modalPresentationXpath($response);
    $button = $xpath->query('//button[@aria-label="Clear filters"]')?->item(0);

    expect($button)->toBeInstanceOf(DOMElement::class)
        ->and(trim($button->textContent))->toBe('')
        ->and($xpath->query('.//*[local-name()="svg"]', $button)?->length)
        ->toBe(1);
});

test('confirm modals and status pills stay text-only', function (): void {
    $confirmViews = [
        'academic-year-semester.blade.php',
        'admin-gratis-hours.blade.php',
        'administrators.blade.php',
        'department-terminal-access.blade.php',
        'departments.blade.php',
        'fellowship-schedules.blade.php',
        'permissions.blade.php',
        'renewal-windows.blade.php',
        'roles.blade.php',
        'user-management/managed-role-users.blade.php',
    ];

    foreach ($confirmViews as $view) {
        $source = file_get_contents(resource_path("views/livewire/{$view}"));

        if (str_contains($source, '<x-confirm-modal')) {
            continue;
        }

        if ($view === 'renewal-windows.blade.php') {
            expect($source)
                ->toContain('name="renewal-window-delete"')
                ->toContain('<flux:modal')
                ->toContain('variant="danger"');

            continue;
        }

        $sections = preg_split('/(?=<div\b[^>]*x-show=")/', $source) ?: [];
        $confirmSections = array_values(array_filter(
            $sections,
            static fn (string $section): bool => str_contains($section, 'grc-modal-confirm-shell'),
        ));

        expect($confirmSections)->not->toBeEmpty();

        foreach ($confirmSections as $section) {
            expect($section)
                ->not->toContain('<svg')
                ->not->toContain('flux:icon');
        }
    }

    $statusViews = [
        'academic-year-semester.blade.php',
        'admin-gratis-hours.blade.php',
        'administrators.blade.php',
        'attendance-logs.blade.php',
        'department-terminal-access.blade.php',
        'employee-attendance.blade.php',
        'fellowship-schedules.blade.php',
        'student-attendance.blade.php',
        'user-access.blade.php',
        'user-management/managed-role-users.blade.php',
    ];

    foreach ($statusViews as $view) {
        $source = file_get_contents(resource_path("views/livewire/{$view}"));
        preg_match_all('/<span\b[^>]*class="[^"]*\b(?:grc-status-badge|active-badge|inactive-badge|gh-badge)\b[^"]*"[^>]*>(.*?)<\/span>/s', $source, $matches);

        foreach ($matches[1] as $statusContent) {
            expect($statusContent)
                ->not->toContain('<svg')
                ->not->toContain('<path')
                ->not->toContain('flux:icon');
        }
    }
});

test('managed user form uses the shared modal shell for required field markers', function (): void {
    $managedUsers = file_get_contents(resource_path('views/livewire/user-management/managed-role-users.blade.php'));

    expect($managedUsers)
        ->toContain('class="grc-modal-shell w-[95vw] max-w-3xl"')
        ->toContain('<label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">First Name</label>')
        ->toContain('<input type="text" required maxlength="255" wire:model.defer="firstName"')
        ->toContain('<label class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">Last Name</label>')
        ->toContain('<input type="text" required maxlength="255" wire:model.defer="lastName"')
        ->toContain('wire:model.defer="userCode"');
});

test('password modal fields use viewable inputs and shared required markers', function (): void {
    $managedUsers = file_get_contents(resource_path('views/livewire/user-management/managed-role-users.blade.php'));
    $administrators = file_get_contents(resource_path('views/livewire/administrators.blade.php'));
    $formDropdown = file_get_contents(resource_path('views/components/form-dropdown.blade.php'));
    $confirmModal = file_get_contents(resource_path('views/components/confirm-modal.blade.php'));
    $css = file_get_contents(resource_path('css/app.css'));

    expect($managedUsers)
        ->not->toContain('<input type="password"')
        ->toContain('type="password" wire:model.defer="password" autocomplete="new-password" viewable')
        ->toContain('type="password" wire:model.defer="password_confirmation" autocomplete="new-password" viewable')
        ->toContain('block min-h-10 text-sm font-semibold');

    expect($administrators)
        ->not->toContain('<input type="password"')
        ->toContain('type="password" wire:model.defer="password" autocomplete="new-password" viewable')
        ->toContain('type="password" wire:model.defer="password_confirmation" autocomplete="new-password" viewable')
        ->toContain('Primary system role <span class="text-rose-500" aria-hidden="true">*</span>');

    expect($formDropdown)
        ->toContain("'required' => false")
        ->toContain('if ($required)')
        ->toContain('text-rose-500');

    expect($css)
        ->toContain('label:not(:has(.text-rose-500)):has(+ input[required])::after')
        ->toContain('[data-flux-field]:has([required]) > [data-flux-label]')
        ->toContain("input[type='password']")
        ->toContain('padding-inline-end: 2.5rem !important;')
        ->toContain(".grc-modal-shell [data-flux-input] input[type='password'][data-flux-control]")
        ->not->toContain('button:not([aria-label]):not([aria-haspopup]) > svg');

    expect($confirmModal)
        ->not->toContain('<svg')
        ->not->toContain('flux:icon');
});

test('all colored tags share the clean tag presentation contract', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('.grc-tag.grc-tag')
        ->toContain('[data-flux-badge]')
        ->toContain('gap: 0 !important')
        ->toContain('border: 0 !important');

    $tagViews = [
        'academic-year-semester.blade.php',
        'admin-devotion-notebooks.blade.php',
        'admin-grade-slips.blade.php',
        'admin-gratis-hours.blade.php',
        'attendance-terminal.blade.php',
        'dashboard.blade.php',
        'employee-dashboard.blade.php',
        'renewal-requests.blade.php',
        'renewal-windows.blade.php',
        'roles.blade.php',
        'student-renewal.blade.php',
        'user-access.blade.php',
        'user-management/managed-role-users.blade.php',
        'review-queues/devotion-notebook-queue.blade.php',
        'review-queues/grade-slip-queue.blade.php',
        'review-queues/renewal-approval-queue.blade.php',
    ];

    foreach ($tagViews as $view) {
        $source = file_get_contents(resource_path("views/livewire/{$view}"));

        expect($source)
            ->toMatch('/grc-tag|<flux:badge\b/');
    }
});

test('shared modals use the queueing system Flux surface contract', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('background: rgb(0 0 0 / 42%) !important;')
        ->toContain('backdrop-filter: blur(4px);')
        ->toContain('border-radius: 0.75rem !important;')
        ->toContain('padding: 1.5rem !important;')
        ->toContain('.grc-modal-shell > .grc-modal-header')
        ->toContain('margin-bottom: 1.5rem !important;')
        ->toContain('border-top: 0 !important;');
});

test('modal forms use the shared shell padding only', function (): void {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)
        ->toContain('.grc-modal-shell > form')
        ->toContain('padding: 0 !important;');
});

test('opening a server modal closes sibling modal state', function (): void {
    $department = Department::query()->create(['name' => 'Modal Department']);

    $component = Livewire::actingAs(createModalPresentationScholarshipHead())
        ->test(Departments::class)
        ->set('showDepartmentModal', true)
        ->call('confirmDeleteDepartment', $department->id);

    $component
        ->assertSet('showDepartmentModal', false)
        ->assertSet('showDeleteDepartmentModal', true)
        ->assertSet('showDeleteSelectedDepartmentsModal', false);
});
