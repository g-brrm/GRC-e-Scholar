<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicTerm>
 */
class AcademicTermFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $academicYearStart = fake()->unique()->numberBetween(2000, 2100);

        return [
            'academic_year_start' => $academicYearStart,
            'academic_year_end' => $academicYearStart + 1,
            'semester' => fake()->randomElement(['1st Semester', '2nd Semester', 'Summer']),
            'starts_on' => null,
            'ends_on' => null,
            'is_active' => false,
        ];
    }
}
