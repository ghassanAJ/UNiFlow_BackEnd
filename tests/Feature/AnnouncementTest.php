<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_admin_creates_lists_shows_updates_and_deletes_an_announcement(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create(['password' => 'admin123']);
        $token = $this->tokenFor($admin, 'admin123');

        $announcementId = $this->withToken($token)->post('/api/announcements', [
            'title' => 'بدء التسجيل',
            'description' => 'يفتح التسجيل يوم الاثنين.',
            'image' => UploadedFile::fake()->create('cover.jpg', 20, 'image/jpeg'),
            'published_at' => '2026-12-01 09:00:00',
        ])->assertCreated()
            ->assertJsonPath('announcement.title', 'بدء التسجيل')
            ->json('announcement.id');

        $this->withToken($token)->getJson('/api/announcements')
            ->assertOk()
            ->assertJsonCount(1, 'announcements')
            ->assertJsonPath('announcements.0.id', $announcementId);

        $this->withToken($token)->getJson("/api/announcements/{$announcementId}")
            ->assertOk()
            ->assertJsonPath('announcement.description', 'يفتح التسجيل يوم الاثنين.');

        $this->withToken($token)->put("/api/announcements/{$announcementId}", [
            'title' => 'تأجيل التسجيل',
            'description' => 'تم تأجيل التسجيل يوماً واحداً.',
            'image' => UploadedFile::fake()->create('updated.jpg', 20, 'image/jpeg'),
            'published_at' => '2026-12-02 09:00:00',
        ])->assertOk()
            ->assertJsonPath('announcement.title', 'تأجيل التسجيل');

        $this->withToken($token)->deleteJson("/api/announcements/{$announcementId}")
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف الإعلان.');

        $this->assertDatabaseMissing('announcements', ['id' => $announcementId]);
    }

    public function test_students_see_published_announcements_only(): void
    {
        $student = User::factory()->student()->create(['password' => 'student123']);
        $visible = Announcement::factory()->create([
            'title' => 'إعلان ظاهر',
            'published_at' => now()->subHour(),
        ]);
        $scheduled = Announcement::factory()->create([
            'title' => 'إعلان لاحق',
            'published_at' => now()->addDay(),
        ]);
        $token = $this->tokenFor($student, 'student123');

        $this->withToken($token)->getJson('/api/announcements')
            ->assertOk()
            ->assertJsonCount(1, 'announcements')
            ->assertJsonPath('announcements.0.id', $visible->id);

        $this->withToken($token)->getJson("/api/announcements/{$visible->id}")->assertOk();
        $this->withToken($token)->getJson("/api/announcements/{$scheduled->id}")->assertNotFound();
        $this->withToken($token)->postJson('/api/announcements', [
            'title' => 'محاولة',
            'description' => 'لا يُسمح',
            'image_url' => 'https://placehold.co/800x400',
            'published_at' => now()->toDateTimeString(),
        ])->assertForbidden();
    }

    public function test_a_guest_cannot_read_announcements(): void
    {
        $announcement = Announcement::factory()->create();

        $this->getJson('/api/announcements')->assertUnauthorized();
        $this->getJson("/api/announcements/{$announcement->id}")->assertUnauthorized();
    }

    private function tokenFor(User $user, string $password): string
    {
        return $this->postJson('/api/login', [
            'university_id' => $user->university_id,
            'password' => $password,
        ])->assertOk()->json('token');
    }
}
