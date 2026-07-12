<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createRenewalMatrixUser(string $fullName, string $userCode, string $role): User
{
    [$firstName, $lastName] = array_pad(explode(' ', $fullName, 2), 2, 'User');

    $user = User::factory()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'name' => $fullName,
        'user_code' => $userCode,
        'status' => 'active',
        'email_verified_at' => now(),
    ]);

    $user->assignRole($role);

    return $user->fresh();
}

test('admin owns renewal and updating authority in option one', function (): void {
    $admin = createRenewalMatrixUser('Renewal Admin', 'RWM-0001', 'admin');

    $expectedPermissions = [
        'renewal.window.manage',
        'renewal.requests.review',
        'renewal.requests.approve',
        'requirements.update.own',
        'requirements.verify.group',
        'requirements.verify.pastoral',
        'vouchers.manage',
        'duty.advance.approve',
        'beadle.credits.approve',
        'scholar.compliance.view.department',
    ];

    foreach ($expectedPermissions as $permission) {
        expect($admin->can($permission))->toBeTrue();
    }
});

test('cell group leader and pastor keep scoped renewal responsibilities', function (): void {
    $cellGroupLeader = createRenewalMatrixUser('Cell Leader', 'RWM-0002', 'cell_group_leader');
    $pastor = createRenewalMatrixUser('Pastor Reviewer', 'RWM-0003', 'pastor');

    $cellGroupLeaderPermissions = [
        'requirements.verify.group',
        'scholar.compliance.view.department',
    ];

    foreach ($cellGroupLeaderPermissions as $permission) {
        expect($cellGroupLeader->can($permission))->toBeTrue();
    }

    $cellGroupLeaderRestrictedPermissions = [
        'renewal.requests.approve',
        'vouchers.manage',
        'duty.advance.approve',
        'beadle.credits.approve',
    ];

    foreach ($cellGroupLeaderRestrictedPermissions as $permission) {
        expect($cellGroupLeader->can($permission))->toBeFalse();
    }

    $pastorPermissions = [
        'renewal.requests.review',
        'requirements.verify.pastoral',
        'scholar.compliance.view.department',
    ];

    foreach ($pastorPermissions as $permission) {
        expect($pastor->can($permission))->toBeTrue();
    }

    $pastorRestrictedPermissions = [
        'renewal.requests.approve',
        'vouchers.manage',
        'duty.advance.approve',
        'beadle.credits.approve',
    ];

    foreach ($pastorRestrictedPermissions as $permission) {
        expect($pastor->can($permission))->toBeFalse();
    }
});
