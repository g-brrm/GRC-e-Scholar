<?php

use App\Livewire\GlobalSearch;
use App\Models\User;
use App\Services\NavigationService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function mobileNavUser(string $role, string $code): User
{
    $user = User::factory()->create([
        'name' => ucfirst(str_replace('_', ' ', $role)).' User',
        'user_code' => $code,
    ]);

    $user->assignRole($role);

    return $user;
}

test('student gets the five exact mobile bottom tabs', function (): void {
    $student = mobileNavUser('student', 'MOB-STUDENT');
    $tabs = app(NavigationService::class)->bottomTabsFor($student);

    expect(array_column($tabs, 'label'))
        ->toBe(['Home', 'Compliance', 'Apply', 'QR', 'Vouchers']);

    expect(collect($tabs)->contains(fn (array $tab): bool => (bool) ($tab['is_sheet'] ?? false)))
        ->toBeFalse();
});

test('superadmin gets four core mobile tabs plus More sheet', function (): void {
    $superAdmin = mobileNavUser('superadmin', 'MOB-SUPERADMIN');
    $tabs = app(NavigationService::class)->bottomTabsFor($superAdmin);

    expect(array_column($tabs, 'label'))
        ->toBe(['Home', 'Queues', 'Scholars', 'Logs', 'More']);

    expect($tabs[4]['is_sheet'] ?? false)->toBeTrue();
});

test('cell group leader and pastor get focused mobile bottom tabs', function (): void {
    $leader = mobileNavUser('cell_group_leader', 'MOB-LEADER');
    $pastor = mobileNavUser('pastor', 'MOB-PASTOR');

    expect(array_column(app(NavigationService::class)->bottomTabsFor($leader), 'label'))
        ->toBe(['Home', 'Caregroup', 'Devotion', 'Scanner']);

    expect(array_column(app(NavigationService::class)->bottomTabsFor($pastor), 'label'))
        ->toBe(['Home', 'Fellowship', 'Leaders', 'Schedules', 'Scanner']);
});

test('rendered app shell exposes mobile header, bottom tab bar, and safe-area viewport', function (): void {
    $student = mobileNavUser('student', 'MOB-STUDENT-VIEW');

    $this->actingAs($student)
        ->get(route('student.dashboard'))
        ->assertOk()
        ->assertSee('viewport-fit=cover', false)
        ->assertSee('min-h-dvh', false)
        ->assertSee('data-mobile-app-header', false)
        ->assertSee('data-mobile-tab-bar', false)
        ->assertSee('data-mobile-page-title', false)
        ->assertSee('data-mobile-global-search', false);
});

test('rendered admin shell exposes More bottom sheet and embedded search', function (): void {
    $superAdmin = mobileNavUser('superadmin', 'MOB-ADMIN-VIEW');

    $this->actingAs($superAdmin)
        ->get(route('dashboard.admin'))
        ->assertOk()
        ->assertSee('data-mobile-sheet-trigger="more"', false)
        ->assertSee('More Modules', false)
        ->assertSee('data-test="mobile-global-search-input"', false);
});

test('embedded global search omits desktop toggle button', function (): void {
    $superAdmin = mobileNavUser('superadmin', 'MOB-EMBED-SEARCH');

    Livewire::actingAs($superAdmin)
        ->test(GlobalSearch::class, ['embedded' => true])
        ->assertSee('data-mobile-global-search', false)
        ->assertSee('data-test="mobile-global-search-input"', false)
        ->assertDontSee('data-test="sidebar-global-search"', false)
        ->set('query', 'scholars')
        ->assertSee('Scholars', false);
});
