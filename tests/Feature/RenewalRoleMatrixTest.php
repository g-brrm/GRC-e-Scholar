<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function (): void {
    $this->seed(RolesAndPermissionsSeeder::class);
});

function createRenewalMatrixUser(string $fullName, string $userCode, string $role, ?string $position = null): User
{
    [$firstName, $lastName] = array_pad(explode(' ', $fullName, 2), 2, 'User');

    $user = User::factory()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'name' => $fullName,
        'user_code' => $userCode,
        'status' => 'active',
        'email_verified_at' => now(),
        'scholarship_position' => $position,
    ]);

    assignTestPrimaryRole($user, $role);

    return $user->fresh();
}

test('admin position separates shared operations from final renewal authority', function (): void {
    $head = createRenewalMatrixUser('Renewal Head', 'RWM-0001', 'admin', 'scholar_head');
    $assistant = createRenewalMatrixUser('Renewal Assistant', 'RWM-0004', 'admin', 'assistant');
    $admin = createRenewalMatrixUser('Unpositioned Admin', 'RWM-0005', 'admin');

    $expectedPermissions = [
        'renewal.window.manage',
        'renewal.requests.review',
        'requirements.update.own',
        'requirements.verify.group',
        'requirements.verify.pastoral',
        'duty.advance.approve',
        'scholar.compliance.view.department',
    ];

    foreach ($expectedPermissions as $permission) {
        expect($head->can($permission))->toBeTrue()
            ->and($assistant->can($permission))->toBeTrue()
            ->and($admin->can($permission))->toBeFalse();
    }

    expect($head->can('renewal.requests.approve'))->toBeTrue()
        ->and($head->can('vouchers.manage'))->toBeTrue()
        ->and($assistant->can('renewal.requests.approve'))->toBeFalse()
        ->and($assistant->can('vouchers.manage'))->toBeTrue()
        ->and($assistant->canFinalizeRenewal())->toBeFalse()
        ->and($assistant->canManageVoucherLifecycle())->toBeFalse()
        ->and($admin->can('renewal.window.manage'))->toBeFalse()
        ->and($admin->can('renewal.requests.review'))->toBeFalse()
        ->and($admin->can('requirements.verify.group'))->toBeFalse()
        ->and($admin->can('renewal.requests.approve'))->toBeFalse()
        ->and($admin->can('vouchers.manage'))->toBeFalse();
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
    ];

    foreach ($pastorRestrictedPermissions as $permission) {
        expect($pastor->can($permission))->toBeFalse();
    }
});
