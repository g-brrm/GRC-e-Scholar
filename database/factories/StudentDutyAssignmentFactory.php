<?php

namespace Database\Factories;

use App\Models\AcademicTerm;
use App\Models\StudentDutyAssignment;
use App\Models\StudentDutyBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentDutyAssignment>
 */
class StudentDutyAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => User::factory(),
            'academic_term_id' => AcademicTerm::factory(),
            'duty_type' => 'advance_duty',
            'student_duty_batch_id' => null,
            'paper_reference' => fake()->bothify('ADV-####'),
            'starts_on' => null,
            'ends_on' => null,
            'notes' => null,
            'assigned_by' => null,
        ];
    }

    public function regularDuty(StudentDutyBatch $batch): static
    {
        return $this->state(fn (array $attributes): array => [
            'academic_term_id' => $batch->academic_term_id,
            'duty_type' => 'regular_duty',
            'student_duty_batch_id' => $batch->id,
            'paper_reference' => null,
            'starts_on' => $batch->starts_on,
            'ends_on' => $batch->ends_on,
        ]);
    }

    public function advanceDuty(?string $paperReference = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'duty_type' => 'advance_duty',
            'student_duty_batch_id' => null,
            'paper_reference' => $paperReference ?? fake()->bothify('ADV-####'),
        ]);
    }

    public function beadle(): static
    {
        return $this->state(fn (array $attributes): array => [
            'duty_type' => 'beadle',
            'student_duty_batch_id' => null,
            'paper_reference' => null,
        ]);
    }
}
