<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourseReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_enrolled_students_rate_a_course_and_the_average_is_saved(): void
    {
        $course = Course::factory()->available()->create();
        $first = User::factory()->student()->create(['name' => 'أحمد', 'password' => 'student123']);
        $second = User::factory()->student()->create(['name' => 'سارة', 'password' => 'student456']);
        Enrollment::factory()->studying()->for($first, 'student')->for($course)->create();
        Enrollment::factory()->for($second, 'student')->for($course)->create([
            'status' => EnrollmentStatus::Passed,
        ]);

        $firstToken = $this->tokenFor($first, 'student123');
        $created = $this->withToken($firstToken)->postJson("/api/courses/{$course->id}/reviews", [
            'rating' => 4,
            'message' => 'شرح واضح',
        ])->assertCreated()
            ->assertJsonPath('message', 'تم نشر تقييمك.')
            ->assertJsonPath('average_rating', 4)
            ->assertJsonPath('review.rating', 4)
            ->assertJsonPath('review.message', 'شرح واضح')
            ->assertJsonPath('review.student.name', 'أحمد');

        $this->assertNotNull($created->json('review.published_at'));

        $this->app['auth']->forgetGuards();
        $secondToken = $this->tokenFor($second, 'student456');
        $this->withToken($secondToken)->postJson("/api/courses/{$course->id}/reviews", [
            'rating' => 5,
            'message' => 'مفيدة جداً',
        ])->assertCreated()->assertJsonPath('average_rating', 4.5);

        $this->assertDatabaseHas('courses', [
            'id' => $course->id,
            'average_rating' => 4.5,
        ]);

        $this->withToken($secondToken)->getJson("/api/courses/{$course->id}/reviews")
            ->assertOk()
            ->assertJsonPath('average_rating', 4.5)
            ->assertJsonPath('reviews_count', 2)
            ->assertJsonPath('reviews.0.message', 'مفيدة جداً')
            ->assertJsonPath('reviews.1.message', 'شرح واضح');

        $this->withToken($secondToken)->getJson("/api/courses/{$course->id}")
            ->assertOk()
            ->assertJsonPath('course.average_rating', 4.5);
    }

    public function test_a_student_updates_a_review_without_changing_its_publication_date(): void
    {
        $course = Course::factory()->available()->create();
        $student = User::factory()->student()->create(['password' => 'student123']);
        Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();
        $token = $this->tokenFor($student, 'student123');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/reviews", [
            'rating' => 2,
            'message' => 'صعبة',
        ])->assertCreated();

        $publishedAt = CourseReview::query()->first()->created_at->toIso8601String();

        $this->withToken($token)->postJson("/api/courses/{$course->id}/reviews", [
            'rating' => 3,
            'message' => 'محاولة ثانية',
        ])->assertUnprocessable()->assertJsonPath('message', 'لقد قيّمت هذه المادة مسبقاً.');

        $this->withToken($token)->putJson("/api/courses/{$course->id}/reviews", [
            'rating' => 5,
            'message' => 'أصبحت أوضح',
        ])->assertOk()
            ->assertJsonPath('average_rating', 5)
            ->assertJsonPath('review.message', 'أصبحت أوضح')
            ->assertJsonPath('review.published_at', $publishedAt);
    }

    public function test_a_student_cannot_rate_a_course_they_are_not_registered_in(): void
    {
        $course = Course::factory()->available()->create();
        $student = User::factory()->student()->create(['password' => 'student123']);
        $withdrawn = User::factory()->student()->create(['password' => 'student456']);
        Enrollment::factory()->for($withdrawn, 'student')->for($course)->create([
            'status' => EnrollmentStatus::Withdrawn,
        ]);
        $token = $this->tokenFor($student, 'student123');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/reviews", [
            'rating' => 5,
            'message' => 'رأي',
        ])->assertForbidden()->assertJsonPath('message', 'يمكنك تقييم المواد المسجّل فيها فقط.');

        $this->app['auth']->forgetGuards();
        $withdrawnToken = $this->tokenFor($withdrawn, 'student456');
        $this->withToken($withdrawnToken)->postJson("/api/courses/{$course->id}/reviews", [
            'rating' => 1,
            'message' => 'انسحبت',
        ])->assertForbidden();
    }

    public function test_a_teacher_cannot_rate_and_guests_cannot_read_reviews(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $course = Course::factory()->available()->for($teacher->teacherProfile, 'teacher')->create();
        $token = $this->tokenFor($teacher, 'teacher123');

        $this->withToken($token)->postJson("/api/courses/{$course->id}/reviews", [
            'rating' => 5,
            'message' => 'رأي المدرّس',
        ])->assertForbidden();

        $this->withToken($token)->getJson("/api/courses/{$course->id}/reviews")
            ->assertOk()
            ->assertJsonPath('average_rating', null)
            ->assertJsonPath('reviews', []);

        $this->withoutToken();
        $this->app['auth']->forgetGuards();
        $this->getJson("/api/courses/{$course->id}/reviews")->assertUnauthorized();
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
