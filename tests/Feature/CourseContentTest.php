<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\College;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CourseContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_assigned_teacher_can_manage_chapters_and_files_but_not_the_title(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $course = Course::factory()->for($teacher->teacherProfile, 'teacher')->create(['title' => 'قواعد البيانات']);
        $token = $this->tokenFor($teacher, 'teacher123');

        $chapterId = $this->withToken($token)->postJson("/api/courses/{$course->id}/chapters", [
            'title' => 'الفصل الأول',
            'description' => 'مقدمة في قواعد البيانات',
            'sort_order' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('chapter.title', 'الفصل الأول')
            ->assertJsonPath('chapter.description', 'مقدمة في قواعد البيانات')
            ->json('chapter.id');

        $this->withToken($token)->postJson("/api/chapters/{$chapterId}/videos", [
            'title' => 'محاضرة 1',
            'url' => 'https://example.com/lectures/1',
            'sort_order' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('video.title', 'محاضرة 1')
            ->assertJsonPath('video.url', 'https://example.com/lectures/1');

        $this->withToken($token)->post("/api/chapters/{$chapterId}/files", [
            'title' => 'ملخص',
            'type' => 'pdf',
            'file' => UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf'),
        ])
            ->assertCreated()
            ->assertJsonPath('file.title', 'ملخص')
            ->assertJsonPath('file.type', 'pdf');

        $this->withToken($token)->getJson("/api/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('course.title', 'قواعد البيانات')
            ->assertJsonPath('course.chapters.0.title', 'الفصل الأول')
            ->assertJsonCount(1, 'course.chapters.0.videos')
            ->assertJsonCount(1, 'course.chapters.0.files');
    }

    public function test_another_teacher_cannot_upload_to_a_course(): void
    {
        Storage::fake('public');

        $owner = User::factory()->teacher()->create(['password' => 'teacher123']);
        $other = User::factory()->teacher()->create(['password' => 'teacher2002']);
        $course = Course::factory()->for($owner, 'teacher')->create();
        $chapter = Chapter::factory()->for($course)->create();
        $token = $this->tokenFor($other, 'teacher2002');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/chapters", [
            'title' => 'فصل دخيل',
        ])->assertForbidden();

        $this->withToken($token)->post("/api/chapters/{$chapter->id}/files", [
            'title' => 'ملف',
            'type' => 'pdf',
            'file' => UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_a_student_sees_files_only_after_joining(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $college = College::factory()->create();
        $student = User::factory()->student()->create([
            'password' => 'student123',
            'college_id' => $college->id,
        ]);
        $course = Course::factory()->available()->for($teacher->teacherProfile, 'teacher')->create([
            'specialization_id' => Specialization::factory()->create([
                'college_id' => $college->id,
            ])->id,
        ]);
        $chapter = Chapter::factory()->for($course)->create(['title' => 'مقدمة']);
        $teacherToken = $this->tokenFor($teacher, 'teacher123');

        $this->withToken($teacherToken)->post("/api/chapters/{$chapter->id}/files", [
            'title' => 'مرجع',
            'type' => 'pdf',
            'file' => UploadedFile::fake()->create('ref.pdf', 20, 'application/pdf'),
        ])->assertCreated();

        $studentToken = $this->tokenFor($student, 'student123');

        $this->app['auth']->forgetGuards();
        $this->withToken($studentToken)->getJson("/api/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('course.enrolled', false)
            ->assertJsonMissingPath('course.chapters');

        $this->withToken($studentToken)->postJson("/api/courses/{$course->id}/enroll")->assertNotFound();

        $this->app['auth']->forgetGuards();
        $adminToken = $this->tokenFor($admin, 'admin123');
        $this->withToken($adminToken)->postJson("/api/students/{$student->id}/program", [
            'semester' => 1,
            'course_id' => $course->id,
        ])->assertCreated();

        $this->app['auth']->forgetGuards();

        $this->withToken($studentToken)->getJson("/api/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('course.enrolled', true)
            ->assertJsonPath('course.chapters.0.title', 'مقدمة')
            ->assertJsonCount(1, 'course.chapters.0.files');
    }

    public function test_a_student_cannot_upload_files(): void
    {
        $student = User::factory()->student()->create(['password' => 'student123']);
        $course = Course::factory()->available()->create();
        Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();
        $chapter = Chapter::factory()->for($course)->create();
        $token = $this->tokenFor($student, 'student123');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/chapters", [
            'title' => 'فصل طالب',
        ])->assertForbidden();
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
