<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\College;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollegeTeachersAndProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_and_teacher_see_college_teachers_with_their_courses(): void
    {
        $college = College::factory()->create();
        $otherCollege = College::factory()->create();
        $specialization = Specialization::factory()->create(['college_id' => $college->id]);
        $otherSpecialization = Specialization::factory()->create(['college_id' => $otherCollege->id]);

        $teacher = User::factory()->teacher()->create(['password' => 'teacher12345']);
        $otherTeacher = User::factory()->teacher()->create(['password' => 'teacher54321']);
        Course::factory()->available()->for($teacher->teacherProfile, 'teacher')->create([
            'specialization_id' => $specialization->id,
            'title' => 'قواعد البيانات',
        ]);
        Course::factory()->available()->for($otherTeacher->teacherProfile, 'teacher')->create([
            'specialization_id' => $otherSpecialization->id,
            'title' => 'مادة كلية أخرى',
        ]);

        $student = User::factory()->student()->create([
            'password' => 'student12345',
            'college_id' => $college->id,
        ]);

        $studentToken = $this->tokenFor($student, 'student12345');
        $this->withToken($studentToken)->getJson('/api/college/teachers')
            ->assertOk()
            ->assertJsonCount(1, 'teachers')
            ->assertJsonPath('teachers.0.name', $teacher->name)
            ->assertJsonPath('teachers.0.courses.0.title', 'قواعد البيانات');

        $this->app['auth']->forgetGuards();
        $teacherToken = $this->tokenFor($teacher, 'teacher12345');
        $this->withToken($teacherToken)->getJson('/api/college/teachers')
            ->assertOk()
            ->assertJsonPath('teachers.0.courses.0.title', 'قواعد البيانات');
    }

    public function test_passing_a_chapter_quiz_raises_course_progress(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher12345']);
        $student = User::factory()->student()->create(['password' => 'student12345']);
        $course = Course::factory()->available()->for($teacher->teacherProfile, 'teacher')->create();
        Enrollment::factory()->studying()->for($student, 'student')->for($course)->create();

        $first = Chapter::factory()->for($course)->create(['sort_order' => 1]);
        $second = Chapter::factory()->for($course)->create(['sort_order' => 2]);
        $firstQuiz = Quiz::factory()->for($first)->create();
        Quiz::factory()->for($second)->create();

        $token = $this->tokenFor($student, 'student12345');

        $this->withToken($token)->getJson("/api/courses/{$course->id}/progress")
            ->assertOk()
            ->assertJsonPath('progress.percent', 0)
            ->assertJsonPath('progress.total_quizzes', 2);

        $this->withToken($token)->postJson("/api/quizzes/{$firstQuiz->id}/result", [
            'result' => 'failed',
        ])->assertOk()->assertJsonPath('progress.percent', 0);

        $this->withToken($token)->postJson("/api/quizzes/{$firstQuiz->id}/result", [
            'result' => 'passed',
        ])
            ->assertOk()
            ->assertJsonPath('result', 'passed')
            ->assertJsonPath('progress.passed_quizzes', 1)
            ->assertJsonPath('progress.percent', 50);

        $this->withToken($token)->getJson('/api/my-courses')
            ->assertOk()
            ->assertJsonPath('courses.0.progress.percent', 50);

        $this->app['auth']->forgetGuards();
        $teacherToken = $this->tokenFor($teacher, 'teacher12345');
        $this->withToken($teacherToken)->getJson("/api/courses/{$course->id}/progress")
            ->assertOk()
            ->assertJsonPath('students.0.progress.percent', 50);
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
