<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DefaultSuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPER_ADMIN_EMAIL', 'superadmin@grc-attendance.local');
        $password = env('SUPER_ADMIN_PASSWORD', 'ChangeMe123!');

        $superAdmin = User::updateOrCreate(
            ['email' => $email],
            [
                'first_name' => 'GRC',
                'middle_name' => null,
                'last_name' => 'Super Admin',
                'name' => 'GRC Super Admin',
                'user_code' => 'GRC-SA-0001',
                'department_id' => null,
                'status' => 'active',
                'email_verified_at' => now(),
                'password' => Hash::make($password),
                'password_decision_required' => false,
                'password_decision_made_at' => now(),
            ]
        );

        $superAdmin->syncRoles(['superadmin']);
        $this->call(InitializeSuperAdminTeamSeeder::class);
    }
}
