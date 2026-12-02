<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LectureContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_course_lists_its_lectures_in_order_and_rejects_a_repeated_number(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $course = Course::factory()->for($teacher->teacherProfile, 'teacher')->create();
        $token = $this->tokenFor($teacher, 'teacher123');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/chapters", [
            'title' => 'المحاضرة الثانية',
            'description' => 'الاستعلامات',
            'sort_order' => 2,
        ])->assertCreated();

        $firstId = $this->withToken($token)->postJson("/api/courses/{$course->id}/chapters", [
            'title' => 'المحاضرة الأولى',
            'description' => 'المقدمة',
            'sort_order' => 1,
        ])->assertCreated()->json('chapter.id');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/chapters", [
            'title' => 'تكرار',
            'description' => 'رقم مكرر',
            'sort_order' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('sort_order');

        $this->withToken($token)->getJson("/api/courses/{$course->id}/chapters")
            ->assertOk()
            ->assertJsonPath('chapters.0.id', $firstId)
            ->assertJsonPath('chapters.0.sort_order', 1)
            ->assertJsonPath('chapters.1.sort_order', 2);

        $this->withToken($token)->putJson("/api/chapters/{$firstId}", [
            'title' => 'مقدمة المادة',
            'description' => 'المقدمة المعدلة',
            'sort_order' => 1,
        ])->assertOk()->assertJsonPath('chapter.title', 'مقدمة المادة');

        $this->withToken($token)->deleteJson("/api/chapters/{$firstId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف المحاضرة.');
    }

    public function test_a_lecture_has_many_videos_and_files_and_one_quiz(): void
    {
        Storage::fake('public');

        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $course = Course::factory()->for($teacher->teacherProfile, 'teacher')->create();
        $chapter = Chapter::factory()->for($course)->create(['sort_order' => 1]);
        $token = $this->tokenFor($teacher, 'teacher123');

        $videoId = $this->withToken($token)->post("/api/chapters/{$chapter->id}/videos", [
            'title' => 'شرح المقدمة',
            'sort_order' => 1,
            'file' => UploadedFile::fake()->create('intro.mp4', 200, 'video/mp4'),
        ])->assertCreated()->json('video.id');

        $this->withToken($token)->put("/api/videos/{$videoId}", [
            'title' => 'شرح المقدمة المحدث',
            'sort_order' => 1,
            'file' => UploadedFile::fake()->create('intro-2.mp4', 200, 'video/mp4'),
        ])->assertOk()->assertJsonPath('video.title', 'شرح المقدمة المحدث');

        $this->withToken($token)->post("/api/chapters/{$chapter->id}/files", [
            'title' => 'شرائح المحاضرة',
            'type' => 'powerpoint',
            'file' => UploadedFile::fake()->create('slides.pptx', 100, 'application/vnd.openxmlformats-officedocument.presentationml.presentation'),
        ])->assertCreated()->assertJsonPath('file.type', 'powerpoint');

        $quizId = $this->withToken($token)->postJson("/api/chapters/{$chapter->id}/quiz", [
            'title' => 'كويز المقدمة',
            'duration_minutes' => 15,
            'full_mark' => 20,
            'questions_count' => 10,
        ])->assertCreated()
            ->assertJsonPath('quiz.duration_minutes', 15)
            ->assertJsonPath('quiz.full_mark', 20)
            ->assertJsonPath('quiz.questions_count', 10)
            ->json('quiz.id');

        $this->withToken($token)->postJson("/api/chapters/{$chapter->id}/quiz", [
            'title' => 'كويز آخر',
            'duration_minutes' => 10,
            'full_mark' => 10,
            'questions_count' => 5,
        ])->assertUnprocessable()->assertJsonPath('message', 'هذه المحاضرة لديها كويز بالفعل.');

        $this->withToken($token)->getJson("/api/chapters/{$chapter->id}/videos")
            ->assertOk()
            ->assertJsonCount(1, 'videos')
            ->assertJsonPath('videos.0.id', $videoId);

        $this->withToken($token)->getJson("/api/chapters/{$chapter->id}/files")
            ->assertOk()
            ->assertJsonCount(1, 'files')
            ->assertJsonPath('files.0.type', 'powerpoint');

        $this->withToken($token)->getJson("/api/chapters/{$chapter->id}")
            ->assertOk()
            ->assertJsonCount(1, 'chapter.videos')
            ->assertJsonCount(1, 'chapter.files')
            ->assertJsonPath('chapter.quiz.id', $quizId);

        $this->withToken($token)->putJson("/api/quizzes/{$quizId}", [
            'title' => 'كويز المقدمة',
            'duration_minutes' => 20,
            'full_mark' => 25,
            'questions_count' => 12,
        ])->assertOk()->assertJsonPath('quiz.duration_minutes', 20);

        $this->withToken($token)->deleteJson("/api/videos/{$videoId}")
            ->assertOk();
        $this->withToken($token)->deleteJson("/api/quizzes/{$quizId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف الكويز.');
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
