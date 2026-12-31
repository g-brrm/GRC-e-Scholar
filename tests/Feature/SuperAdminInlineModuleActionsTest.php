<?php

use App\Livewire\Administrators;
use App\Livewire\DepartmentTerminalAccess;
use App\Livewire\FellowshipCaregroup;
use App\Livewire\ReviewQueues\RenewalApprovalQueue;
use App\Livewire\ReviewQueues\UpdatingApprovalQueue;
use App\Livewire\RolesPermissions;
use App\Livewire\SystemSettings;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function inlineModuleSuperAdmin(): User
{
    $user = User::factory()->create([
        'first_name' => 'Inline',
        'last_name' => 'Admin',
        'name' => 'Inline Admin',
        'user_code' => 'INLINE-ADMIN',
    ]);
    $user->assignRole('superadmin');

    return $user->fresh();
}

test('superadmin can open management modules and reaches the Renewal finalization boundary', function (): void {
    $superAdmin = inlineModuleSuperAdmin();

    Livewire::actingAs($superAdmin)
        ->test(DepartmentTerminalAccess::class)
        ->assertStatus(200);

    Livewire::actingAs($superAdmin)
        ->test(FellowshipCaregroup::class)
        ->assertStatus(200);

    Livewire::actingAs($superAdmin)
        ->test(UpdatingApprovalQueue::class)
        ->assertStatus(200);

    Livewire::actingAs($superAdmin)
        ->test(RenewalApprovalQueue::class)
        ->assertStatus(200)
        ->call('approve')
        ->assertHasErrors(['reviewingItemId']);

    Livewire::actingAs($superAdmin)
        ->test(Administrators::class)
        ->call('openUserManagementModule', 'employees')
        ->assertSet('showUserManagementModal', true);

    Livewire::actingAs($superAdmin)
        ->test(RolesPermissions::class)
        ->assertSee('Role List')
        ->assertSee('Permission List');

    Livewire::actingAs($superAdmin)
        ->test(SystemSettings::class)
        ->call('openActivityLogs')
        ->assertSet('showActivityLogsModal', true);
});
