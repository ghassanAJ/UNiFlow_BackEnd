<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Models\Course;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_cannot_manage_courses(): void
    {
        $course = Course::factory()->create();

        $this->getJson('/api/courses')->assertUnauthorized();
        $this->getJson("/api/courses/{$course->id}")->assertUnauthorized();
        $this->postJson('/api/courses', [])->assertUnauthorized();
        $this->putJson("/api/courses/{$course->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/courses/{$course->id}")->assertUnauthorized();
    }

    public function test_an_admin_can_create_a_course_for_one_teacher(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $specialization = Specialization::factory()->create();
        $token = $this->tokenFor($admin, 'admin123');

        $this->withToken($token)->postJson('/api/courses', [
            'title' => 'قواعد البيانات',
            'description' => 'مادة أساسية',
            'teacher_id' => $teacher->teacherProfile->id,
            'specialization_id' => $specialization->id,
            'status' => CourseStatus::Available->value,
            'type' => CourseType::Theoretical->value,
            'image_url' => 'https://placehold.co/800x450?text=Databases',
        ])
            ->assertCreated()
            ->assertJsonPath('course.title', 'قواعد البيانات')
            ->assertJsonPath('course.status', 'available')
            ->assertJsonPath('course.type', 'theoretical')
            ->assertJsonPath('course.image_url', 'https://placehold.co/800x450?text=Databases')
            ->assertJsonPath('course.teacher.id', $teacher->teacherProfile->id)
            ->assertJsonPath('course.teacher.email', $teacher->email)
            ->assertJsonPath('course.teacher.role', 'teacher')
            ->assertJsonPath('course.specialization.id', $specialization->id)
            ->assertJsonMissingPath('course.teacher.password');

        $this->assertDatabaseHas('courses', [
            'title' => 'قواعد البيانات',
            'teacher_id' => $teacher->teacherProfile->id,
            'status' => 'available',
            'type' => 'theoretical',
        ]);
    }

    public function test_a_course_cannot_be_assigned_to_a_student_or_admin(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $student = User::factory()->student()->create(['password' => 'student123']);
        $token = $this->tokenFor($admin, 'admin123');

        $this->withToken($token)->postJson('/api/courses', [
            'title' => 'مادة خاطئة',
            'teacher_id' => $student->id,
            'status' => CourseStatus::Unavailable->value,
            'type' => CourseType::Theoretical->value,
        ])->assertUnprocessable()->assertJsonValidationErrors('teacher_id');

        $this->withToken($token)->postJson('/api/courses', [
            'title' => 'مادة خاطئة',
            'teacher_id' => $admin->id,
            'status' => CourseStatus::Unavailable->value,
            'type' => CourseType::Theoretical->value,
        ])->assertUnprocessable()->assertJsonValidationErrors('teacher_id');
    }

    public function test_an_admin_can_update_and_delete_a_course(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $otherTeacher = User::factory()->teacher()->create(['password' => 'teacher2002']);
        $course = Course::factory()->for($teacher->teacherProfile, 'teacher')->create([
            'title' => 'شبكات',
            'status' => CourseStatus::Unavailable,
        ]);
        $specialization = Specialization::factory()->create();
        $token = $this->tokenFor($admin, 'admin123');

        $this->withToken($token)->putJson("/api/courses/{$course->id}", [
            'title' => 'شبكات الحاسوب',
            'description' => 'محدثة',
            'teacher_id' => $otherTeacher->teacherProfile->id,
            'specialization_id' => $specialization->id,
            'status' => CourseStatus::Available->value,
            'type' => CourseType::Practical->value,
        ])
            ->assertOk()
            ->assertJsonPath('course.title', 'شبكات الحاسوب')
            ->assertJsonPath('course.teacher.id', $otherTeacher->teacherProfile->id)
            ->assertJsonPath('course.specialization.id', $specialization->id)
            ->assertJsonPath('course.status', 'available')
            ->assertJsonPath('course.type', 'practical');

        $this->withToken($token)->deleteJson("/api/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف المادة.');

        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_a_teacher_sees_only_their_courses_and_cannot_mutate(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $otherTeacher = User::factory()->teacher()->create(['password' => 'teacher2002']);
        $mine = Course::factory()->for($teacher->teacherProfile, 'teacher')->create(['title' => 'خوارزميات']);
        $theirs = Course::factory()->for($otherTeacher->teacherProfile, 'teacher')->create(['title' => 'ذكاء صنعي']);
        $token = $this->tokenFor($teacher, 'teacher123');

        $this->withToken($token)->getJson('/api/courses')
            ->assertOk()
            ->assertJsonCount(1, 'courses')
            ->assertJsonPath('courses.0.id', $mine->id);

        $this->withToken($token)->getJson("/api/courses/{$mine->id}")
            ->assertOk()
            ->assertJsonPath('course.id', $mine->id);

        $this->withToken($token)->getJson("/api/courses/{$theirs->id}")
            ->assertForbidden()
            ->assertJsonPath('message', 'ليس لديك صلاحية للوصول إلى هذا الطلب.');

        $this->withToken($token)->postJson('/api/courses', [
            'title' => 'مادة جديدة',
            'teacher_id' => $teacher->id,
            'status' => CourseStatus::Unavailable->value,
            'type' => CourseType::Theoretical->value,
        ])->assertForbidden();

        $this->withToken($token)->putJson("/api/courses/{$mine->id}", [
            'description' => 'وصف يضيفه المدرّس',
        ])
            ->assertOk()
            ->assertJsonPath('course.title', 'خوارزميات')
            ->assertJsonPath('course.description', 'وصف يضيفه المدرّس');

        $this->withToken($token)->putJson("/api/courses/{$mine->id}", [
            'title' => 'تعديل الاسم',
            'description' => 'وصف',
        ])->assertUnprocessable()->assertJsonValidationErrors('title');

        $this->withToken($token)->putJson("/api/courses/{$theirs->id}", [
            'description' => 'مادة ليست له',
        ])->assertForbidden();

        $this->withToken($token)->deleteJson("/api/courses/{$mine->id}")->assertForbidden();
        $this->assertDatabaseHas('courses', ['id' => $mine->id, 'title' => 'خوارزميات']);
    }

    public function test_a_student_sees_only_published_courses(): void
    {
        $student = User::factory()->student()->create(['password' => 'student123']);
        $published = Course::factory()->available()->create(['title' => 'برمجة 1']);
        $draft = Course::factory()->create(['title' => 'مسودة']);
        $suspended = Course::factory()->unavailable()->create(['title' => 'معلقة']);
        $token = $this->tokenFor($student, 'student123');

        $this->withToken($token)->getJson('/api/courses')
            ->assertOk()
            ->assertJsonCount(1, 'courses')
            ->assertJsonPath('courses.0.id', $published->id);

        $this->withToken($token)->getJson("/api/courses/{$published->id}")
            ->assertOk()
            ->assertJsonPath('course.status', 'available');

        $this->withToken($token)->getJson("/api/courses/{$draft->id}")->assertForbidden();
        $this->withToken($token)->getJson("/api/courses/{$suspended->id}")->assertForbidden();

        $this->withToken($token)->postJson('/api/courses', [
            'title' => 'مادة طالب',
            'teacher_id' => $published->teacher_id,
            'status' => CourseStatus::Available->value,
            'type' => CourseType::Theoretical->value,
        ])->assertForbidden();
    }

    public function test_an_admin_lists_every_course(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        Course::factory()->create(['title' => 'مسودة']);
        Course::factory()->available()->create(['title' => 'منشورة']);
        $token = $this->tokenFor($admin, 'admin123');

        $this->withToken($token)->getJson('/api/courses')
            ->assertOk()
            ->assertJsonCount(2, 'courses');
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
