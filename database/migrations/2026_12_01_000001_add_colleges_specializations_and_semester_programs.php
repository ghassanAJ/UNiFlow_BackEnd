<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colleges', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('specializations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->timestamps();

            $table->unique(['college_id', 'name']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('college_id')->nullable()->after('role')->constrained()->restrictOnDelete();
        });

        $coursesExist = Schema::hasTable('courses') && DB::table('courses')->exists();

        Schema::table('courses', function (Blueprint $table) use ($coursesExist) {
            $column = $table->foreignId('specialization_id')->after('teacher_id');

            if ($coursesExist) {
                $column->nullable();
            }

            $column->constrained()->restrictOnDelete();
        });

        $this->backfillExistingRows();

        if ($coursesExist && DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE courses MODIFY specialization_id BIGINT UNSIGNED NOT NULL');
        }

        Schema::create('semester_program_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('semester');
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semester_program_courses');

        Schema::table('courses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('specialization_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('college_id');
        });

        Schema::dropIfExists('specializations');
        Schema::dropIfExists('colleges');
    }

    private function backfillExistingRows(): void
    {
        $studentsMissingCollege = DB::table('users')
            ->where('role', 'student')
            ->whereNull('college_id')
            ->exists();
        $coursesMissingSpecialization = DB::table('courses')
            ->whereNull('specialization_id')
            ->exists();

        if (! $studentsMissingCollege && ! $coursesMissingSpecialization) {
            return;
        }

        $now = now();
        $collegeId = DB::table('colleges')->where('name', 'كلية الهندسة المعلوماتية')->value('id');

        if ($collegeId === null) {
            $collegeId = DB::table('colleges')->insertGetId([
                'name' => 'كلية الهندسة المعلوماتية',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $specializationId = DB::table('specializations')
            ->where('college_id', $collegeId)
            ->where('name', 'هندسة البرمجيات')
            ->value('id');

        if ($specializationId === null) {
            $specializationId = DB::table('specializations')->insertGetId([
                'college_id' => $collegeId,
                'name' => 'هندسة البرمجيات',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($studentsMissingCollege) {
            DB::table('users')
                ->where('role', 'student')
                ->whereNull('college_id')
                ->update([
                    'college_id' => $collegeId,
                    'updated_at' => $now,
                ]);
        }

        if ($coursesMissingSpecialization) {
            DB::table('courses')
                ->whereNull('specialization_id')
                ->update([
                    'specialization_id' => $specializationId,
                    'updated_at' => $now,
                ]);
        }
    }
};
