<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_can_create_show_update_and_delete_a_teacher(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $token = $this->tokenFor($admin, 'admin123');

        $teacherId = $this->withToken($token)->postJson('/api/teachers', [
            'name' => 'هاني منصور',
            'university_id' => '2099',
            'email' => 'hani.new@uniflow.test',
            'phone' => '0944111222',
            'photo_url' => 'https://placehold.co/200x200?text=Teacher',
            'password' => 'teacher999',
            'password_confirmation' => 'teacher999',
        ])
            ->assertCreated()
            ->assertJsonPath('teacher.name', 'هاني منصور')
            ->assertJsonPath('teacher.university_id', '2099')
            ->assertJsonPath('teacher.phone', '0944111222')
            ->assertJsonPath('teacher.role', 'teacher')
            ->assertJsonPath('teacher.courses_count', 0)
            ->assertJsonMissingPath('teacher.password')
            ->json('teacher.id');

        $this->postJson('/api/login', [
            'university_id' => '2099',
            'password' => 'teacher999',
        ])->assertOk()->assertJsonPath('user.role', 'teacher');

        $this->withToken($token)->getJson("/api/teachers/{$teacherId}")
            ->assertOk()
            ->assertJsonPath('teacher.email', 'hani.new@uniflow.test')
            ->assertJsonPath('teacher.courses', []);

        $this->withToken($token)->putJson("/api/teachers/{$teacherId}", [
            'name' => 'هاني الجديد',
            'university_id' => '2099',
            'email' => 'hani.new@uniflow.test',
            'phone' => '0944000000',
            'password' => 'teacher888',
            'password_confirmation' => 'teacher888',
        ])
            ->assertOk()
            ->assertJsonPath('teacher.name', 'هاني الجديد')
            ->assertJsonPath('teacher.phone', '0944000000')
            ->assertJsonMissingPath('teacher.password');

        $this->postJson('/api/login', [
            'university_id' => '2099',
            'password' => 'teacher888',
        ])->assertOk();

        $this->withToken($token)->deleteJson("/api/teachers/{$teacherId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف المدرّس.');

        $this->assertDatabaseMissing('teachers', ['id' => $teacherId]);
        $this->assertDatabaseMissing('users', ['university_id' => '2099']);
    }

    public function test_an_admin_cannot_delete_a_teacher_who_has_courses(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        Course::factory()->for($teacher->teacherProfile, 'teacher')->create();
        $token = $this->tokenFor($admin, 'admin123');

        $this->withToken($token)->deleteJson("/api/teachers/{$teacher->teacherProfile->id}")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'لا يمكن حذف مدرّس مرتبط بمواد.');

        $this->assertDatabaseHas('teachers', ['id' => $teacher->teacherProfile->id]);
    }

    public function test_a_teacher_cannot_manage_teacher_accounts(): void
    {
        $teacher = User::factory()->teacher()->create(['password' => 'teacher123']);
        $token = $this->tokenFor($teacher, 'teacher123');

        $this->withToken($token)->postJson('/api/teachers', [
            'name' => 'مدرّس آخر',
            'university_id' => '2088',
            'email' => 'other.teacher@uniflow.test',
            'password' => 'teacher888',
            'password_confirmation' => 'teacher888',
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
