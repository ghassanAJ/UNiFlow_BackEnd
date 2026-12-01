<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->studentAccount(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'college_id' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Student $student) {
            $student->update([
                'name' => $student->user->name,
                'email' => $student->user->email,
                'college_id' => $student->user->college_id,
            ]);
        });
    }
}
