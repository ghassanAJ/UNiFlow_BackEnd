<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('photo')->nullable();
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        $teacherIdsByUser = [];

        foreach (DB::table('users')->where('role', 'teacher')->orderBy('id')->get() as $user) {
            $teacherIdsByUser[$user->id] = DB::table('teachers')->insertGetId([
                'user_id' => $user->id,
                'name' => $user->name,
                'photo' => null,
                'email' => $user->email,
                'phone' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->string('image_url')->nullable()->after('description');
            $table->string('type')->default('theoretical')->after('status');
            $table->unsignedBigInteger('teacher_profile_id')->nullable()->after('teacher_id');
        });

        foreach (DB::table('courses')->select('id', 'teacher_id', 'status')->get() as $course) {
            $teacherId = $teacherIdsByUser[$course->teacher_id] ?? null;

            if ($teacherId === null) {
                $user = DB::table('users')->where('id', $course->teacher_id)->first();

                if ($user === null) {
                    throw new RuntimeException("Course {$course->id} has no teacher user.");
                }

                $teacherId = DB::table('teachers')->insertGetId([
                    'user_id' => $user->id,
                    'name' => $user->name,
                    'photo' => null,
                    'email' => $user->email,
                    'phone' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $teacherIdsByUser[$user->id] = $teacherId;
            }

            DB::table('courses')->where('id', $course->id)->update([
                'teacher_profile_id' => $teacherId,
            ]);
        }

        DB::table('courses')->where('status', 'published')->update(['status' => 'available']);
        DB::table('courses')->whereIn('status', ['draft', 'suspended'])->update(['status' => 'unavailable']);

        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
            $table->dropColumn('teacher_id');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->renameColumn('teacher_profile_id', 'teacher_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE courses MODIFY teacher_id BIGINT UNSIGNED NOT NULL');
            DB::statement("ALTER TABLE courses MODIFY status VARCHAR(255) NOT NULL DEFAULT 'unavailable'");
        }

        Schema::table('courses', function (Blueprint $table) {
            $table->foreign('teacher_id')->references('id')->on('teachers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropForeign(['teacher_id']);
        });

        Schema::dropIfExists('teachers');
    }
};
