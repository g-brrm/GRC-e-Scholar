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
        $password = env('SUPER_ADMIN_PASSWORD');

        if (app()->environment(['production', 'staging']) && blank($password)) {
            throw new \RuntimeException('SUPER_ADMIN_PASSWORD must be configured before seeding a non-local environment.');
        }

        $password ??= 'ChangeMe123!';

        $superAdmin = User::query()->firstOrNew(['email' => $email]);
        $superAdmin->fill([
            'first_name' => 'GRC',
            'middle_name' => null,
            'last_name' => 'Super Admin',
            'name' => 'GRC Super Admin',
            'user_code' => 'GRC-SA-0001',
            'department_id' => null,
            'status' => 'active',
            'email_verified_at' => now(),
            'password_decision_required' => false,
            'password_decision_made_at' => now(),
        ]);

        if (! $superAdmin->exists) {
            $superAdmin->password = Hash::make($password);
        }

        $superAdmin->save();

        $superAdmin->syncRoles(['superadmin']);
        $this->call(InitializeSuperAdminTeamSeeder::class);
    }
}
