<?php

use App\Livewire\SystemSettings;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\SystemSettings as SystemSettingsStore;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createSystemSettingsSuperAdmin(): User
{
    $user = User::factory()->create([
        'first_name' => 'System',
        'last_name' => 'Admin',
        'name' => 'System Admin',
        'user_code' => 'SYS-0001',
        'status' => 'active',
    ]);

    $user->assignRole('superadmin');

    return $user;
}

test('system settings page is restricted to superadmin', function () {
    $superAdmin = createSystemSettingsSuperAdmin();
    $regularUser = User::factory()->create([
        'first_name' => 'Regular',
        'last_name' => 'User',
        'name' => 'Regular User',
        'user_code' => 'REG-0001',
        'status' => 'active',
    ]);

    $this->actingAs($superAdmin)
        ->get(route('system-settings'))
        ->assertOk()
        ->assertSee('System Settings');

    $this->actingAs($regularUser)
        ->get(route('system-settings'))
        ->assertForbidden();
});

test('superadmin can save system settings values', function () {
    $superAdmin = createSystemSettingsSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(SystemSettings::class)
        ->set('displayTimezone', 'UTC')
        ->set('tablePollingIntervalSeconds', 30)
        ->set('departmentTerminalDelegateLimit', 5)
        ->call('save')
        ->assertSet('noticeType', 'success')
        ->assertSet('notice', 'System settings updated successfully.');

    expect(SystemSetting::query()->where('key', 'app.display_timezone')->value('value'))->toBe('UTC');
    expect(SystemSetting::query()->where('key', 'app.table_polling_interval_seconds')->value('value'))->toBe('30');
    expect(SystemSetting::query()->where('key', 'app.department_terminal_delegate_limit')->value('value'))->toBe('5');

    expect(SystemSettingsStore::string('app.display_timezone', 'Asia/Manila'))->toBe('UTC');
    expect(SystemSettingsStore::integer('app.table_polling_interval_seconds', 10, 1))->toBe(30);
    expect(SystemSettingsStore::integer('app.department_terminal_delegate_limit', 2, 1))->toBe(5);
});
