<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CourseMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourseMessage>
 */
class CourseMessageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'user_id' => User::factory()->student(),
            'body' => fake()->sentence(),
        ];
    }
}
