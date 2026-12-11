<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DepartmentSeeder::class,
            RoleAccountsSeeder::class,
            DefaultSuperAdminSeeder::class,
        ]);

        if (app()->environment('local') && filter_var(env('DUMMY_SEED', true), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(DummyDataSeeder::class);
        }
    }
}
