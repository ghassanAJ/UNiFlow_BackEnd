<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_and_the_teacher_can_exchange_messages(): void
    {
        $teacher = User::factory()->teacher()->create(['name' => 'هاني منصور', 'password' => 'teacher123']);
        $student = User::factory()->student()->create(['name' => 'أحمد الخطيب', 'password' => 'student123']);
        $course = Course::factory()->available()->for($teacher->teacherProfile, 'teacher')->create();
        Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();

        $studentToken = $this->tokenFor($student, 'student123');
        $firstId = $this->withToken($studentToken)->postJson("/api/courses/{$course->id}/messages", [
            'body' => 'متى موعد الكويز؟',
        ])->assertCreated()
            ->assertJsonPath('message.body', 'متى موعد الكويز؟')
            ->assertJsonPath('message.mine', true)
            ->assertJsonPath('message.sender.name', 'أحمد الخطيب')
            ->assertJsonPath('message.sender.role', 'student')
            ->json('message.id');

        $this->assertNotNull(
            $this->withToken($studentToken)->getJson("/api/courses/{$course->id}/messages")->json('messages.0.sent_at')
        );

        $this->app['auth']->forgetGuards();
        $teacherToken = $this->tokenFor($teacher, 'teacher123');
        $this->withToken($teacherToken)->postJson("/api/courses/{$course->id}/messages", [
            'body' => 'الكويز يوم الأحد.',
        ])->assertCreated()
            ->assertJsonPath('message.sender.name', 'هاني منصور')
            ->assertJsonPath('message.sender.role', 'teacher');

        $this->withToken($teacherToken)->getJson("/api/courses/{$course->id}/messages?after_id={$firstId}")
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.body', 'الكويز يوم الأحد.')
            ->assertJsonPath('meta.has_older', true);

        $this->app['auth']->forgetGuards();
        $this->withToken($studentToken)->deleteJson("/api/courses/{$course->id}/messages/{$firstId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف الرسالة.');
    }

    public function test_an_outsider_cannot_open_the_course_chat(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $student = User::factory()->student()->create(['password' => 'student123']);
        $outsider = User::factory()->student()->create(['password' => 'student456']);
        $course = Course::factory()->available()->for($teacher->teacherProfile, 'teacher')->create();
        Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();
        $token = $this->tokenFor($outsider, 'student456');

        $this->withToken($token)->getJson("/api/courses/{$course->id}/messages")
            ->assertForbidden()
            ->assertJsonPath('message', 'شات هذه المادة متاح فقط للطالب المسجّل فيها ولمدرّسها وللأدمن.');
        $this->withToken($token)->postJson("/api/courses/{$course->id}/messages", [
            'body' => 'مرحبا',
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
