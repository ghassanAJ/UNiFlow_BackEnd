<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\College;
use App\Models\Course;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_registration_creates_a_studying_enrollment(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $college = College::factory()->create();
        $course = Course::factory()->available()->create([
            'title' => 'برمجة 1',
            'specialization_id' => Specialization::factory()->create([
                'college_id' => $college->id,
            ])->id,
        ]);
        $student = User::factory()->student()->create([
            'password' => 'student123',
            'college_id' => $college->id,
        ]);
        $adminToken = $this->tokenFor($admin, 'admin123');

        $this->withToken($adminToken)->postJson("/api/students/{$student->id}/program", [
            'semester' => 1,
            'course_id' => $course->id,
        ])->assertCreated();

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Studying->value,
        ]);

        $this->app['auth']->forgetGuards();
        $studentToken = $this->tokenFor($student, 'student123');

        $this->withToken($studentToken)->getJson('/api/my-courses')
            ->assertOk()
            ->assertJsonCount(1, 'courses')
            ->assertJsonPath('courses.0.id', $course->id)
            ->assertJsonPath('courses.0.enrolled', true);

        $this->withToken($studentToken)->postJson("/api/courses/{$course->id}/enroll")
            ->assertNotFound();
    }

    public function test_a_student_cannot_register_outside_the_admin_program(): void
    {
        $student = User::factory()->student()->create(['password' => 'student123']);
        $course = Course::factory()->available()->create();
        $token = $this->tokenFor($student, 'student123');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/enroll")->assertNotFound();
        $this->withToken($token)->getJson('/api/my-courses')
            ->assertOk()
            ->assertJsonCount(0, 'courses');
    }

    public function test_removing_the_program_course_deletes_the_enrollment(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $college = College::factory()->create();
        $course = Course::factory()->create([
            'specialization_id' => Specialization::factory()->create([
                'college_id' => $college->id,
            ])->id,
        ]);
        $student = User::factory()->student()->create([
            'college_id' => $college->id,
            'password' => 'student123',
        ]);
        $token = $this->tokenFor($admin, 'admin123');

        $programCourseId = $this->withToken($token)->postJson("/api/students/{$student->id}/program", [
            'semester' => 2,
            'course_id' => $course->id,
        ])->assertCreated()->json('program_course.program_course_id');

        $this->withToken($token)->deleteJson("/api/students/{$student->id}/program/{$programCourseId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف المادة وتسجيلها.');

        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    public function test_a_teacher_cannot_open_student_registration(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $course = Course::factory()->available()->for($teacher->teacherProfile, 'teacher')->create();
        $token = $this->tokenFor($teacher, 'teacher123');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/enroll")->assertNotFound();
        $this->withToken($token)->getJson('/api/my-courses')->assertForbidden();
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
