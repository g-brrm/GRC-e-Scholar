<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\UserPasswordGenerator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RoleAccountsSeeder extends Seeder
{
    private const ACCOUNTS = [
        [
            'role' => 'superadmin',
            'email' => 'role.superadmin@grc-attendance.local',
            'user_code' => 'ROLE-SA-0001',
            'first_name' => 'Role',
            'last_name' => 'Super Admin',
        ],
        [
            'role' => 'admin',
            'email' => 'role.admin@grc-attendance.local',
            'user_code' => 'ROLE-ADM-0001',
            'first_name' => 'Role',
            'last_name' => 'Admin',
        ],
        [
            'role' => 'admin',
            'email' => 'sean.lian.maristela@grc-attendance.local',
            'user_code' => 'GRC-ADM-SEAN-0001',
            'first_name' => 'Sean',
            'middle_name' => 'Lian M',
            'last_name' => 'Maristela',
            'password' => 'password',
        ],
        [
            'role' => 'department_head',
            'email' => 'role.department-head@grc-attendance.local',
            'user_code' => 'ROLE-DH-0001',
            'first_name' => 'Role',
            'last_name' => 'Department Head',
        ],
        [
            'role' => 'cell_group_leader',
            'email' => 'role.cell-group-leader@grc-attendance.local',
            'user_code' => 'ROLE-CGL-0001',
            'first_name' => 'Role',
            'last_name' => 'Cell Group Leader',
        ],
        [
            'role' => 'pastor',
            'email' => 'role.pastor@grc-attendance.local',
            'user_code' => 'ROLE-PST-0001',
            'first_name' => 'Role',
            'last_name' => 'Pastor',
        ],
        [
            'role' => 'employee',
            'email' => 'role.employee@grc-attendance.local',
            'user_code' => 'GRC1126-901',
            'first_name' => 'Role',
            'last_name' => 'Employee',
        ],
        [
            'role' => 'student',
            'email' => 'role.student@grc-attendance.local',
            'user_code' => 'ROLE-STU-0001',
            'first_name' => 'Role',
            'last_name' => 'Student',
        ],
        [
            'role' => 'admin',
            'scholarship_position' => 'scholar_head',
            'email' => 'role.scholarship-head@grc-attendance.local',
            'user_code' => 'ROLE-SCH-HEAD-0001',
            'first_name' => 'Role',
            'last_name' => 'Scholarship Head',
        ],
        [
            'role' => 'admin',
            'scholarship_position' => 'assistant',
            'email' => 'role.scholarship-assistant@grc-attendance.local',
            'user_code' => 'ROLE-SCH-ASST-0001',
            'first_name' => 'Role',
            'last_name' => 'Scholarship Assistant',
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('RoleAccountsSeeder is restricted to local and testing environments.');

            return;
        }

        foreach (self::ACCOUNTS as $account) {
            $role = Role::query()
                ->where('name', $account['role'])
                ->where('guard_name', 'web')
                ->firstOrFail();
            $user = User::query()->firstOrNew(['email' => $account['email']]);
            $isNew = ! $user->exists;

            $user->fill([
                'first_name' => $account['first_name'],
                'middle_name' => $account['middle_name'] ?? null,
                'last_name' => $account['last_name'],
                'name' => trim(implode(' ', array_filter([
                    $account['first_name'],
                    $account['middle_name'] ?? null,
                    $account['last_name'],
                ]))),
                'email' => $account['email'],
                'user_code' => $account['user_code'],
                'department_id' => null,
                'status' => 'active',
                'scholarship_position' => $account['scholarship_position'] ?? null,
            ]);

            $temporaryPassword = null;

            if ($isNew) {
                $temporaryPassword = $account['password'] ?? UserPasswordGenerator::generate();
                $user->password = Hash::make($temporaryPassword);
            }

            $user->forceFill([
                'email_verified_at' => now(),
                'onboarding_completed_at' => now(),
                'password_decision_required' => false,
                'password_decision_made_at' => now(),
            ])->save();

            $user->syncRoles([$role]);

            if ($temporaryPassword !== null) {
                $this->command?->info(sprintf(
                    'Created %-18s %s | password: %s',
                    $account['role'],
                    $account['email'],
                    $temporaryPassword,
                ));
            } else {
                $this->command?->line(sprintf(
                    'Existing %-17s %s | password unchanged',
                    $account['role'],
                    $account['email'],
                ));
            }
        }
    }
}
