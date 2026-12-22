<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\College;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAndVideoAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_sees_updated_phone_and_photo_on_his_profile(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin12345']);
        $teacher = User::factory()->teacher()->create([
            'university_id' => '2091',
            'password' => 'teacher12345',
        ]);
        $teacher->teacherProfile->update([
            'phone' => '0944000001',
            'photo' => 'https://placehold.co/200x200?text=Old',
        ]);

        $adminToken = $this->tokenFor($admin, 'admin12345');

        $this->withToken($adminToken)->putJson('/api/teachers/'.$teacher->teacherProfile->id, [
            'name' => $teacher->name,
            'university_id' => '2091',
            'email' => $teacher->email,
            'phone' => '0944999888',
            'photo_url' => 'https://placehold.co/200x200?text=New',
        ])->assertOk();

        $this->app['auth']->forgetGuards();
        $teacherToken = $this->tokenFor($teacher, 'teacher12345');

        $this->withToken($teacherToken)->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.phone', '0944999888')
            ->assertJsonPath('user.photo', 'https://placehold.co/200x200?text=New');

        $this->withToken($teacherToken)->getJson('/api/my-profile')
            ->assertOk()
            ->assertJsonPath('teacher.phone', '0944999888')
            ->assertJsonPath('teacher.photo', 'https://placehold.co/200x200?text=New');
    }

    public function test_student_profile_includes_college_enrollments_and_program(): void
    {
        $college = College::factory()->create(['name' => 'كلية الهندسة المعلوماتية']);
        $student = User::factory()->student()->create([
            'password' => 'student12345',
            'college_id' => $college->id,
        ]);
        $student->studentProfile->update(['college_id' => $college->id]);
        $course = Course::factory()->available()->create(['title' => 'قواعد البيانات']);
        Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();
        $student->semesterProgramCourses()->create([
            'course_id' => $course->id,
            'semester' => 1,
        ]);

        $token = $this->tokenFor($student, 'student12345');

        $this->withToken($token)->getJson('/api/my-profile')
            ->assertOk()
            ->assertJsonPath('student.university_id', $student->university_id)
            ->assertJsonPath('student.college.name', 'كلية الهندسة المعلوماتية')
            ->assertJsonPath('enrollments.0.course.title', 'قواعد البيانات')
            ->assertJsonPath('enrollments.0.status', 'studying')
            ->assertJsonPath('program.0.semester', 1)
            ->assertJsonPath('program.0.courses.0.course.title', 'قواعد البيانات');
    }

    public function test_teacher_photo_is_public_and_course_members_can_open_chapter_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('teachers/hani.png', 'photo-bytes');

        $teacher = User::factory()->teacher()->create(['password' => 'teacher12345']);
        $teacher->teacherProfile->update(['photo' => 'teachers/hani.png']);
        $student = User::factory()->student()->create(['password' => 'student12345']);
        $outsider = User::factory()->student()->create(['password' => 'student54321']);
        $course = Course::factory()->available()->for($teacher->teacherProfile, 'teacher')->create();
        $chapter = Chapter::factory()->for($course)->create();
        Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();

        $this->get('/api/teachers/'.$teacher->teacherProfile->id.'/photo')->assertOk();

        $teacherToken = $this->tokenFor($teacher, 'teacher12345');
        $fileId = $this->withToken($teacherToken)->post("/api/chapters/{$chapter->id}/files", [
            'title' => 'ملخص',
            'type' => 'pdf',
            'file' => UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf'),
        ])->assertCreated()->json('file.id');

        $url = $this->withToken($teacherToken)->getJson("/api/chapters/{$chapter->id}/files")
            ->assertOk()
            ->json('files.0.url');

        $this->get($url)->assertOk();

        $this->app['auth']->forgetGuards();
        $studentToken = $this->tokenFor($student, 'student12345');
        $this->withToken($studentToken)->getJson("/api/chapters/{$chapter->id}/files")
            ->assertOk()
            ->assertJsonPath('files.0.id', $fileId);
        $this->withToken($studentToken)->get("/api/chapter-files/{$fileId}/download")->assertOk();

        $this->app['auth']->forgetGuards();
        $outsiderToken = $this->tokenFor($outsider, 'student54321');
        $this->withToken($outsiderToken)->getJson("/api/chapters/{$chapter->id}/files")->assertForbidden();
        $this->withToken($outsiderToken)->get("/api/chapter-files/{$fileId}/download")->assertForbidden();
    }

    public function test_enrolled_student_teacher_and_admin_can_watch_a_video(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create(['password' => 'teacher12345']);
        $admin = User::factory()->admin()->create(['password' => 'admin12345']);
        $student = User::factory()->student()->create(['password' => 'student12345']);
        $outsider = User::factory()->student()->create(['password' => 'student54321']);
        $course = Course::factory()->unavailable()->for($teacher->teacherProfile, 'teacher')->create();
        $chapter = Chapter::factory()->for($course)->create();
        Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();

        $teacherToken = $this->tokenFor($teacher, 'teacher12345');
        $videoId = $this->withToken($teacherToken)->post("/api/chapters/{$chapter->id}/videos", [
            'title' => 'شرح المحاضرة',
            'sort_order' => 1,
            'file' => UploadedFile::fake()->create('lecture.mp4', 200, 'video/mp4'),
        ])->assertCreated()->json('video.id');

        $url = $this->withToken($teacherToken)->getJson("/api/videos/{$videoId}")
            ->assertOk()
            ->json('video.url');

        $this->get($url)->assertOk();

        $this->app['auth']->forgetGuards();
        $studentToken = $this->tokenFor($student, 'student12345');
        $this->withToken($studentToken)->getJson("/api/chapters/{$chapter->id}/videos")
            ->assertOk()
            ->assertJsonPath('videos.0.id', $videoId);
        $this->withToken($studentToken)->get("/api/videos/{$videoId}/stream")->assertOk();

        $this->app['auth']->forgetGuards();
        $adminToken = $this->tokenFor($admin, 'admin12345');
        $this->withToken($adminToken)->get("/api/videos/{$videoId}/stream")->assertOk();

        $this->app['auth']->forgetGuards();
        $outsiderToken = $this->tokenFor($outsider, 'student54321');
        $this->withToken($outsiderToken)->getJson("/api/chapters/{$chapter->id}/videos")->assertForbidden();
        $this->withToken($outsiderToken)->get("/api/videos/{$videoId}/stream")->assertForbidden();
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
