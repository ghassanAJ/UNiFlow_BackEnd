<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\College;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_create_show_update_and_delete_a_student(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $college = College::factory()->create(['name' => 'كلية الهندسة المعلوماتية']);
        $token = $this->tokenFor($admin, 'admin123');

        $studentId = $this->withToken($token)->postJson('/api/students', [
            'name' => 'أحمد الخطيب',
            'university_id' => '3099',
            'email' => 'ahmad.new@uniflow.test',
            'college_id' => $college->id,
            'password' => 'student2090',
            'password_confirmation' => 'student2090',
        ])
            ->assertCreated()
            ->assertJsonPath('student.name', 'أحمد الخطيب')
            ->assertJsonPath('student.university_id', '3099')
            ->assertJsonPath('student.email', 'ahmad.new@uniflow.test')
            ->assertJsonPath('student.role', 'student')
            ->assertJsonPath('student.college.name', 'كلية الهندسة المعلوماتية')
            ->assertJsonPath('student.enrollments_count', 0)
            ->assertJsonMissingPath('student.password')
            ->json('student.id');

        $this->postJson('/api/login', [
            'university_id' => '3099',
            'password' => 'student2090',
        ])->assertOk()->assertJsonPath('user.role', 'student');

        $this->withToken($token)->getJson("/api/students/{$studentId}")
            ->assertOk()
            ->assertJsonPath('student.email', 'ahmad.new@uniflow.test')
            ->assertJsonPath('student.enrollments', []);

        $this->withToken($token)->putJson("/api/students/{$studentId}", [
            'name' => 'أحمد الجديد',
            'university_id' => '3099',
            'email' => 'ahmad.new@uniflow.test',
            'password' => 'student8888',
            'password_confirmation' => 'student8888',
        ])
            ->assertOk()
            ->assertJsonPath('student.name', 'أحمد الجديد')
            ->assertJsonPath('student.college.name', 'كلية الهندسة المعلوماتية')
            ->assertJsonMissingPath('student.password');

        $this->withToken($token)->putJson("/api/students/{$studentId}", [
            'name' => 'أحمد الجديد',
            'university_id' => '3099',
            'email' => 'ahmad.new@uniflow.test',
            'college_id' => $college->id,
        ])->assertUnprocessable()->assertJsonValidationErrors('college_id');

        $this->postJson('/api/login', [
            'university_id' => '3099',
            'password' => 'student8888',
        ])->assertOk();

        $this->withToken($token)->deleteJson("/api/students/{$studentId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف الطالب.');

        $this->assertDatabaseMissing('students', ['id' => $studentId]);
        $this->assertDatabaseMissing('users', ['university_id' => '3099']);
    }

    public function test_an_admin_cannot_delete_a_student_who_has_enrollments(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $student = User::factory()->student()->create(['password' => 'student123']);
        Enrollment::factory()->for($student, 'student')->create();
        $token = $this->tokenFor($admin, 'admin123');

        $this->withToken($token)->deleteJson("/api/students/{$student->studentProfile->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يمكن حذف طالب لديه تسجيلات أو برنامج فصلي.');
    }

    public function test_an_admin_enrolls_a_student_and_records_the_result(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $college = College::factory()->create();
        $specialization = Specialization::factory()->for($college)->create();
        $course = Course::factory()->available()->for($specialization)->create(['title' => 'قواعد البيانات']);
        $student = User::factory()->student()->create([
            'password' => 'student123',
            'college_id' => $college->id,
        ]);
        $student->studentProfile->update(['college_id' => $college->id]);
        $token = $this->tokenFor($admin, 'admin123');

        $enrollmentId = $this->withToken($token)->postJson("/api/students/{$student->id}/program", [
            'semester' => 1,
            'course_id' => $course->id,
        ])
            ->assertCreated()
            ->assertJsonPath('message', 'تمت إضافة المادة إلى البرنامج وتسجيل الطالب فيها.')
            ->json('program_course.program_course_id');

        $this->assertNotNull($enrollmentId);

        $savedEnrollmentId = \App\Models\Enrollment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->value('id');

        $this->withToken($token)->putJson("/api/students/{$student->studentProfile->id}/enrollments/{$savedEnrollmentId}", [
            'status' => 'passed',
        ])
            ->assertOk()
            ->assertJsonPath('enrollment.status', 'passed');

        $this->assertDatabaseHas('enrollments', [
            'id' => $savedEnrollmentId,
            'status' => EnrollmentStatus::Passed->value,
        ]);
    }

    public function test_a_student_can_view_enrollments_but_cannot_change_them(): void
    {
        $college = College::factory()->create();
        $specialization = Specialization::factory()->for($college)->create();
        $course = Course::factory()->available()->for($specialization)->create();
        $student = User::factory()->student()->create([
            'password' => 'student123',
            'college_id' => $college->id,
        ]);
        $enrollment = Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();
        $token = $this->tokenFor($student, 'student123');

        $this->withToken($token)->getJson('/api/my-enrollments')
            ->assertOk()
            ->assertJsonCount(1, 'enrollments')
            ->assertJsonPath('enrollments.0.status', 'studying');

        $this->withToken($token)->postJson("/api/my-enrollments/{$enrollment->id}/withdraw")
            ->assertNotFound();

        $this->withToken($token)->postJson("/api/courses/{$course->id}/enroll")
            ->assertNotFound();

        $this->assertDatabaseHas('enrollments', [
            'id' => $enrollment->id,
            'status' => EnrollmentStatus::Studying->value,
        ]);
    }

    public function test_an_admin_withdraws_an_enrollment_without_removing_it_from_the_program(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $college = College::factory()->create();
        $specialization = Specialization::factory()->for($college)->create();
        $course = Course::factory()->available()->for($specialization)->create();
        $student = User::factory()->student()->create([
            'password' => 'student123',
            'college_id' => $college->id,
        ]);
        $student->studentProfile->update(['college_id' => $college->id]);
        $adminToken = $this->tokenFor($admin, 'admin123');

        $this->withToken($adminToken)->postJson("/api/students/{$student->id}/program", [
            'semester' => 1,
            'course_id' => $course->id,
        ])->assertCreated();

        $enrollmentId = Enrollment::query()
            ->where('user_id', $student->id)
            ->where('course_id', $course->id)
            ->value('id');

        $this->withToken($adminToken)->putJson("/api/students/{$student->studentProfile->id}/enrollments/{$enrollmentId}", [
            'status' => 'withdrawn',
        ])->assertOk()->assertJsonPath('enrollment.status', 'withdrawn');

        $this->assertDatabaseHas('semester_program_courses', [
            'student_id' => $student->id,
            'course_id' => $course->id,
        ]);
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
