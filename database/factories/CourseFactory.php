<?php

namespace Database\Factories;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Models\Specialization;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'teacher_id' => Teacher::factory(),
            'specialization_id' => Specialization::factory(),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'image_url' => null,
            'status' => CourseStatus::Unavailable,
            'type' => CourseType::Theoretical,
        ];
    }

    public function available(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CourseStatus::Available,
        ]);
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CourseStatus::Unavailable,
        ]);
    }
}
