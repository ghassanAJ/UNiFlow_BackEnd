<?php

namespace Database\Factories;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Teacher>
 */
class TeacherFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->teacherAccount(),
            'name' => fake()->name(),
            'photo' => null,
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('0944######'),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Teacher $teacher) {
            $teacher->update([
                'name' => $teacher->user->name,
                'email' => $teacher->user->email,
            ]);
        });
    }
}
