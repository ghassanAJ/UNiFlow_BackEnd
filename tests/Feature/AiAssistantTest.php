<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.uniflow_ai.enabled' => true,
            'services.uniflow_ai.url' => 'http://127.0.0.1:8001',
        ]);
    }

    public function test_student_chat_uses_the_authenticated_user_id(): void
    {
        Http::fake([
            'http://127.0.0.1:8001/*' => Http::response([
                'answer' => 'التطبيع يقلل التكرار.',
                'sources' => [],
                'allowed_courses' => [],
            ], 200),
        ]);

        $student = User::factory()->student()->create(['password' => 'student123']);
        $course = Course::factory()->create();
        Enrollment::factory()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => EnrollmentStatus::Studying,
        ]);

        $token = $this->tokenFor($student, 'student123');

        $this->withToken($token)->postJson('/api/chat', [
            'student_id' => 's1',
            'session_id' => 'course-'.$course->id,
            'question' => 'ما هو التطبيع؟',
            'course_id' => $course->id,
        ])->assertOk()->assertJsonPath('answer', 'التطبيع يقلل التكرار.');

        Http::assertSent(function ($request) use ($student, $course) {
            return $request->url() === 'http://127.0.0.1:8001/api/chat'
                && $request['student_id'] === (string) $student->id
                && $request['course_id'] === (string) $course->id
                && $request['student_id'] !== 's1';
        });
    }

    public function test_teacher_cannot_use_student_ai_routes(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $token = $this->tokenFor($teacher, 'teacher123');

        $this->withToken($token)->postJson('/api/chat', [
            'session_id' => 's1',
            'question' => 'مرحبا',
        ])->assertForbidden();
    }

    public function test_ai_routes_require_authentication(): void
    {
        $this->postJson('/api/chat', [
            'session_id' => 's1',
            'question' => 'مرحبا',
        ])->assertUnauthorized();
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
