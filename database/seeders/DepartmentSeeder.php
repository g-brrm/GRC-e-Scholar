<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Services\DepartmentDirectory;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    /**
     * Seed the application's departments.
     */
    public function run(): void
    {
        $directory = app(DepartmentDirectory::class);
        $departments = [
            ['code' => 'CLINIC', 'name' => 'Clinic'],
            ['code' => 'GUIDANCE', 'name' => 'Guidance'],
            ['code' => 'OSA', 'name' => 'Osa'],
            ['code' => 'IT', 'name' => 'IT'],
            ['code' => 'REGISTRAR', 'name' => 'Registrar'],
            ['code' => 'CASHIER', 'name' => 'Cashier'],
            ['code' => 'ADMISSION', 'name' => 'Admission'],
            ['code' => 'RCE', 'name' => 'RCE'],
            ['code' => 'SCHOLAR', 'name' => 'Scholar'],
        ];

        foreach ($departments as $departmentData) {
            $department = Department::query()->where('code', $departmentData['code'])->first()
                ?? $directory->findByNameOrAlias($departmentData['name']);

            if ($department === null) {
                Department::query()->create([
                    'code' => $departmentData['code'],
                    'name' => $departmentData['name'],
                ]);

                continue;
            }

            $department->fill([
                'code' => $departmentData['code'],
                'name' => $departmentData['name'],
            ])->save();
        }
    }
}
