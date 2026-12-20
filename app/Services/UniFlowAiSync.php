<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\PdfFile;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class UniFlowAiSync
{
    public function __construct(private UniFlowAiClient $client) {}

    public function syncCourse(Course $course): void
    {
        $this->client->upsertCourse((string) $course->id, $course->title);
    }

    public function syncStudent(User $user): void
    {
        if (! $user->isStudent()) {
            return;
        }

        $courseIds = $user->enrollments()
            ->whereIn('status', [EnrollmentStatus::Studying, EnrollmentStatus::Passed])
            ->pluck('course_id')
            ->map(fn ($id) => (string) $id)
            ->values()
            ->all();

        foreach ($courseIds as $courseId) {
            $course = Course::query()->find($courseId);
            if ($course !== null) {
                $this->syncCourse($course);
            }
        }

        $this->client->upsertStudent((string) $user->id, $user->name, $courseIds);
    }

    public function deleteStudent(User $user): void
    {
        if (! $user->isStudent()) {
            return;
        }

        $this->client->deleteStudent((string) $user->id);
    }

    public function ingestFile(PdfFile $file): void
    {
        $file->loadMissing('chapter');

        if ($file->chapter === null || ! $file->path) {
            return;
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($file->path)) {
            return;
        }

        $extension = pathinfo($file->path, PATHINFO_EXTENSION) ?: 'pdf';

        $this->client->ingest(
            (string) $file->chapter->course_id,
            (string) $file->chapter_id,
            $disk->path($file->path),
            'file-'.$file->id.'.'.$extension,
        );
    }

    public function removeFile(PdfFile $file): void
    {
        $file->loadMissing('chapter');

        if ($file->chapter === null) {
            return;
        }

        $courseId = (string) $file->chapter->course_id;
        $lectureId = (string) $file->chapter_id;

        $this->client->deleteLecture($courseId, $lectureId);

        PdfFile::query()
            ->where('chapter_id', $file->chapter_id)
            ->whereKeyNot($file->id)
            ->get()
            ->each(fn (PdfFile $remaining) => $this->ingestFile($remaining));
    }

    public function syncAll(): void
    {
        Course::query()->orderBy('id')->each(fn (Course $course) => $this->syncCourse($course));

        User::query()
            ->where('role', 'student')
            ->orderBy('id')
            ->each(fn (User $user) => $this->syncStudent($user));

        PdfFile::query()
            ->with('chapter')
            ->orderBy('id')
            ->each(fn (PdfFile $file) => $this->ingestFile($file));
    }
}
