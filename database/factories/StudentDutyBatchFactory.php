<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\StudentDutyBatch;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<StudentDutyBatch>
 */
class StudentDutyBatchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsOn = fake()->dateTimeBetween('-1 month', '+1 month');

        return [
            'academic_term_id' => AcademicTerm::factory(),
            'batch_number' => fake()->numberBetween(1, 2),
            'starts_on' => $startsOn,
            'ends_on' => Carbon::instance($startsOn)->addDays(30),
            'created_by' => null,
        ];
    }
}
