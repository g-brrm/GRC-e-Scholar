<?php

namespace Database\Factories;

use App\Models\ScholarshipRuleSet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipRuleSet>
 */
class ScholarshipRuleSetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_term_id' => null,
            'purpose' => null,
            'version' => fake()->unique()->numberBetween(1, 1000),
            'gratis_required_hours' => 60,
            'fellowship_required_count' => 4,
            'caregroup_required_count' => 8,
            'devotion_required_months' => 4,
            'maximum_gwa' => 2.50,
            'is_active' => true,
            'effective_from' => now(),
            'published_at' => now(),
            'configuration' => null,
            'created_by' => null,
        ];
    }
}
