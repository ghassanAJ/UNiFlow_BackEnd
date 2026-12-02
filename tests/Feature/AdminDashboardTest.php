<?php

namespace Tests\Feature;

use App\Models\College;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_signs_in_with_email_and_opens_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'سامي خوري',
            'email' => 'admin@uniflow.test',
            'password' => 'admin12345',
        ]);

        $this->get('/dashboard')->assertRedirect('/dashboard/login');

        $this->post('/dashboard/login', [
            'email' => $admin->email,
            'password' => 'admin12345',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('لوحة الأدمن')
            ->assertSee('سامي خوري');
    }

    public function test_a_student_cannot_open_the_admin_dashboard(): void
    {
        $student = User::factory()->student()->create([
            'email' => 'student@uniflow.test',
            'password' => 'student12345',
        ]);

        $this->post('/dashboard/login', [
            'email' => $student->email,
            'password' => 'student12345',
        ])->assertSessionHasErrors('email');

        $this->actingAs($student)->get('/dashboard')->assertRedirect('/dashboard/login');
    }

    public function test_admin_can_create_a_college_from_the_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'admin12345']);

        $this->actingAs($admin)->post('/dashboard/colleges', [
            'name' => 'كلية التجربة',
        ])->assertRedirect(route('dashboard.colleges.index'));

        $this->assertDatabaseHas('colleges', ['name' => 'كلية التجربة']);
        $this->assertSame(1, College::query()->count());
    }

    public function test_the_dashboard_can_switch_between_arabic_and_english(): void
    {
        $this->get('/dashboard/login')
            ->assertOk()
            ->assertSee('لوحة تحكم الجامعة')
            ->assertSee('dir="rtl"', false);

        $this->from('/dashboard/login')
            ->post('/dashboard/locale', ['locale' => 'en'])
            ->assertRedirect('/dashboard/login');

        $this->get('/dashboard/login')
            ->assertOk()
            ->assertSee('University dashboard')
            ->assertSee('dir="ltr"', false);

        $admin = User::factory()->admin()->create([
            'email' => 'locale-admin@uniflow.test',
            'password' => 'locale12345',
        ]);

        $this->post('/dashboard/login', [
            'email' => $admin->email,
            'password' => 'locale12345',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Home')
            ->assertSee('dir="ltr"', false);

        $this->post('/dashboard/logout')->assertRedirect('/dashboard/login');

        $this->get('/dashboard/login')
            ->assertOk()
            ->assertSee('University dashboard')
            ->assertSee('dir="ltr"', false);
    }
}
