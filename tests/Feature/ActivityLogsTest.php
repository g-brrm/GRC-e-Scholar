<?php

use App\Livewire\ActivityLogs;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function activityLogsUser(string $role, string $code): User
{
    $user = User::factory()->create([
        'name' => "Activity Logs {$role}",
        'first_name' => 'Activity Logs',
        'last_name' => $role,
        'user_code' => $code,
        'status' => 'active',
        'email_verified_at' => now(),
        'onboarding_completed_at' => now(),
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('superadmin can browse read-only audit activity without private request details', function (): void {
    $superAdmin = activityLogsUser('superadmin', 'ACTIVITY-LOGS-SUPERADMIN');
    $actor = activityLogsUser('admin', 'ACTIVITY-LOGS-ACTOR');

    AuditLog::query()->create([
        'user_id' => $actor->id,
        'module' => 'renewal',
        'action' => 'approved',
        'target_type' => 'App\\Models\\RenewalRequest',
        'target_id' => '35',
        'context' => ['private_note' => 'do not expose this context'],
        'ip_address' => '192.0.2.12',
        'user_agent' => 'private test agent',
        'created_at' => now(),
    ]);

    $this->actingAs($superAdmin)
        ->get(route('admin.activity-logs'))
        ->assertOk()
        ->assertSee('Activity Logs')
        ->assertSee('Renewal')
        ->assertSee('Approved')
        ->assertSee('Activity Logs admin')
        ->assertSee('RenewalRequest 35')
        ->assertDontSee('do not expose this context')
        ->assertDontSee('192.0.2.12')
        ->assertDontSee('private test agent');

    Livewire::actingAs($superAdmin)
        ->test(ActivityLogs::class)
        ->set('search', 'approved')
        ->set('moduleFilter', 'renewal')
        ->call('applyFilters')
        ->assertSee('RenewalRequest 35')
        ->set('search', 'not-a-recorded-action')
        ->call('applyFilters')
        ->assertSee('No activity found');
});

test('activity logs are not available to other roles', function (): void {
    $this->actingAs(activityLogsUser('admin', 'ACTIVITY-LOGS-ADMIN'))
        ->get(route('admin.activity-logs'))
        ->assertForbidden();
});

test('activity log filters update live without an apply button', function (): void {
    $view = file_get_contents(resource_path('views/livewire/activity-logs.blade.php'));

    expect($view)
        ->toContain('wire:model.live.debounce.300ms="search"')
        ->toContain('wire:model.live="moduleFilter"')
        ->toContain('wire:model.live="dateFrom"')
        ->toContain('wire:model.live="dateTo"')
        ->not->toContain('wire:submit="applyFilters"')
        ->not->toContain('>Apply</flux:button>');
});
