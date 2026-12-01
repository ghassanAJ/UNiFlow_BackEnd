<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $programs = DB::table('semester_program_courses')->orderBy('id')->get();

        foreach ($programs as $program) {
            $exists = DB::table('enrollments')
                ->where('user_id', $program->student_id)
                ->where('course_id', $program->course_id)
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('enrollments')->insert([
                'user_id' => $program->student_id,
                'course_id' => $program->course_id,
                'status' => 'studying',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Enrollment rows are academic history and stay in place.
    }
};
