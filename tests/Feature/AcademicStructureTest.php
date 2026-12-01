<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\Course;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_manages_colleges_and_specializations(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $token = $this->tokenFor($admin, 'admin123');

        $collegeId = $this->withToken($token)->postJson('/api/colleges', [
            'name' => 'كلية الهندسة المعلوماتية',
        ])
            ->assertCreated()
            ->assertJsonPath('college.name', 'كلية الهندسة المعلوماتية')
            ->json('college.id');

        $this->withToken($token)->postJson('/api/colleges', [
            'name' => 'كلية الهندسة المعلوماتية',
        ])->assertUnprocessable()->assertJsonValidationErrors('name');

        $specializationId = $this->withToken($token)->postJson('/api/specializations', [
            'college_id' => $collegeId,
            'name' => 'هندسة البرمجيات',
        ])
            ->assertCreated()
            ->assertJsonPath('specialization.name', 'هندسة البرمجيات')
            ->assertJsonPath('specialization.college.id', $collegeId)
            ->json('specialization.id');

        $this->withToken($token)->getJson('/api/specializations?college_id='.$collegeId)
            ->assertOk()
            ->assertJsonCount(1, 'specializations')
            ->assertJsonPath('specializations.0.id', $specializationId);

        $this->withToken($token)->deleteJson("/api/colleges/{$collegeId}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يمكن حذف كلية مرتبطة بطلاب أو اختصاصات.');

        $this->withToken($token)->deleteJson("/api/specializations/{$specializationId}")
            ->assertOk();

        $this->withToken($token)->deleteJson("/api/colleges/{$collegeId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف الكلية.');
    }

    public function test_an_admin_builds_a_student_semester_program_inside_the_student_college(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $college = College::factory()->create(['name' => 'كلية الهندسة المعلوماتية']);
        $otherCollege = College::factory()->create(['name' => 'كلية الهندسة المدنية']);
        $student = User::factory()->student()->create([
            'password' => 'student123',
            'college_id' => $college->id,
        ]);
        $matchingCourse = Course::factory()->available()->create([
            'title' => 'قواعد البيانات',
            'specialization_id' => Specialization::factory()->create([
                'college_id' => $college->id,
                'name' => 'هندسة البرمجيات',
            ])->id,
        ]);
        $otherCourse = Course::factory()->available()->create([
            'specialization_id' => Specialization::factory()->create([
                'college_id' => $otherCollege->id,
                'name' => 'الهندسة الإنشائية',
            ])->id,
        ]);
        $adminToken = $this->tokenFor($admin, 'admin123');

        $this->withToken($adminToken)->postJson("/api/students/{$student->id}/program", [
            'semester' => 1,
            'course_id' => $otherCourse->id,
        ])->assertUnprocessable()
            ->assertJsonPath('message', 'المادة لا تتبع اختصاصاً ضمن كلية الطالب.');

        $programCourseId = $this->withToken($adminToken)->postJson("/api/students/{$student->id}/program", [
            'semester' => 1,
            'course_id' => $matchingCourse->id,
        ])
            ->assertCreated()
            ->assertJsonPath('program_course.semester', 1)
            ->assertJsonPath('program_course.course.id', $matchingCourse->id)
            ->json('program_course.program_course_id');

        $this->app['auth']->forgetGuards();
        $studentToken = $this->tokenFor($student, 'student123');

        $this->withToken($studentToken)->getJson('/api/my-program')
            ->assertOk()
            ->assertJsonPath('program.0.semester', 1)
            ->assertJsonPath('program.0.courses.0.course.id', $matchingCourse->id);

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $student->id,
            'course_id' => $matchingCourse->id,
            'status' => 'studying',
        ]);

        $this->withToken($studentToken)->postJson("/api/courses/{$matchingCourse->id}/enroll")
            ->assertNotFound();

        $this->app['auth']->forgetGuards();

        $this->withToken($adminToken)->putJson("/api/students/{$student->id}/college", [
            'college_id' => $otherCollege->id,
        ])->assertNotFound();

        $this->withToken($adminToken)->deleteJson("/api/students/{$student->id}/program/{$programCourseId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف المادة وتسجيلها.');

        $this->assertDatabaseMissing('semester_program_courses', ['id' => $programCourseId]);
        $this->assertDatabaseMissing('enrollments', [
            'user_id' => $student->id,
            'course_id' => $matchingCourse->id,
        ]);
    }

    public function test_a_teacher_cannot_manage_colleges(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $token = $this->tokenFor($teacher, 'teacher123');

        $this->withToken($token)->getJson('/api/colleges')->assertForbidden();
        $this->withToken($token)->postJson('/api/colleges', ['name' => 'كلية'])->assertForbidden();
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
