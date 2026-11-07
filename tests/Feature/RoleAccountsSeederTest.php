<?php

use App\Models\User;
use Database\Seeders\RoleAccountsSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

test('role accounts seeder creates one local account per role without duplicates', function (): void {
    $accounts = [
        'superadmin' => 'role.superadmin@grc-attendance.local',
        'admin' => 'role.admin@grc-attendance.local',
        'department_head' => 'role.department-head@grc-attendance.local',
        'cell_group_leader' => 'role.cell-group-leader@grc-attendance.local',
        'pastor' => 'role.pastor@grc-attendance.local',
        'employee' => 'role.employee@grc-attendance.local',
        'student' => 'role.student@grc-attendance.local',
    ];

    $this->seed([
        RolesAndPermissionsSeeder::class,
        RoleAccountsSeeder::class,
    ]);

    foreach ($accounts as $role => $email) {
        $user = User::query()->where('email', $email)->first();

        expect($user)->not->toBeNull()
            ->and($user->hasRole($role))->toBeTrue()
            ->and($user->status)->toBe('active')
            ->and($user->onboarding_completed_at)->not->toBeNull();
    }

    $sean = User::query()->where('email', 'sean.lian.maristela@grc-attendance.local')->first();

    expect($sean)->not->toBeNull()
        ->and($sean?->name)->toBe('Sean Lian M Maristela')
        ->and($sean?->hasRole('admin'))->toBeTrue()
        ->and(Hash::check('password', (string) $sean?->password))->toBeTrue();

    $this->seed(RoleAccountsSeeder::class);

    expect(User::query()->whereIn('email', array_values($accounts))->count())->toBe(count($accounts));
});
