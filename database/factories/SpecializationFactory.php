<?php

namespace Database\Factories;

use App\Models\College;
use App\Models\Specialization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Specialization>
 */
class SpecializationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'college_id' => College::factory(),
            'name' => fake()->unique()->words(3, true),
        ];
    }
}
