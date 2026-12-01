<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\SemesterProgramCourse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SemesterProgramCourse>
 */
class SemesterProgramCourseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => User::factory()->student(),
            'semester' => fake()->numberBetween(1, 8),
            'course_id' => Course::factory(),
        ];
    }
}
